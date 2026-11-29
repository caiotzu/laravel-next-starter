<?php

namespace App\Services\External\AutenticacaoSocial;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

use App\Contracts\AutenticacaoSocial\ProvedorSocialInterface;

use App\DTO\AutenticacaoSocial\IdentidadeSocialDTO;

use App\Exceptions\BusinessException;

/**
 * Login com Microsoft (contas Outlook/Hotmail/Live e Microsoft 365), via OpenID Connect com
 * authorization code + PKCE na plataforma de identidade v2.0.
 *
 * Identidade: `tid` + `oid` (tenant + usuário), nunca o e-mail — o e-mail de contas corporativas é
 * mutável e pode não ser verificado. O e-mail só conta como verificado para conta pessoal da
 * Microsoft ou quando o token traz `xms_edov` (ver `emailVerificado`).
 *
 * O id_token é recebido direto do endpoint de token, por TLS, em troca do `code` + PKCE + segredo
 * do cliente (OIDC Core 3.1.3.7): a assinatura não precisa ser validada, mas emissor, audiência e
 * validade são conferidos.
 */
class MicrosoftService implements ProvedorSocialInterface
{
    private const BASE = 'https://login.microsoftonline.com';

    /** Tenant das contas pessoais da Microsoft (MSA), fixo e público. */
    private const TENANT_CONTAS_PESSOAIS = '9188040d-6c67-4c5b-b112-36a3b9e6e1b8';

    /** Valores de tenant que aceitam mais de um tenant real (o `tid` do token diz qual). */
    private const TENANTS_ABERTOS = ['common', 'organizations', 'consumers'];

    public function configurado(): bool
    {
        return filled(config('services.microsoft.client_id')) && filled(config('services.microsoft.client_secret'));
    }

    public function usaPkce(): bool
    {
        return true;
    }

    public function urlAutorizacao(string $redirectUri, string $state, ?string $codeChallenge): string
    {
        $parametros = [
            'client_id' => config('services.microsoft.client_id'),
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'response_mode' => 'query',
            'scope' => 'openid profile email',
            'state' => $state,
            'prompt' => 'select_account',
        ];

        if ($codeChallenge !== null) {
            $parametros['code_challenge'] = $codeChallenge;
            $parametros['code_challenge_method'] = 'S256';
        }

        return $this->base() . '/authorize?' . http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
    }

    public function obterIdentidade(string $codigo, string $redirectUri, ?string $codeVerifier): IdentidadeSocialDTO
    {
        try {
            $corpo = array_filter([
                'client_id' => config('services.microsoft.client_id'),
                'client_secret' => config('services.microsoft.client_secret'),
                'code' => $codigo,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
                'scope' => 'openid profile email',
                'code_verifier' => $codeVerifier,
            ], fn ($valor) => $valor !== null);

            $resposta = Http::timeout(5)->asForm()->post($this->base() . '/token', $corpo);
        } catch (Throwable $e) {
            Log::warning('login_social.microsoft.indisponivel', ['erro' => $e::class]);

            throw new BusinessException('Login com a Microsoft indisponível no momento.', 0, 503);
        }

        $idToken = $resposta->json('id_token');

        if (! $resposta->successful() || ! is_string($idToken)) {
            // Nunca registrar o corpo: pode conter o code/secret ecoados pelo provedor.
            Log::warning('login_social.microsoft.token_recusado', ['status' => $resposta->status()]);

            throw new BusinessException('Não foi possível validar o login com a Microsoft.', 0, 422);
        }

        $claims = $this->claimsValidos($idToken);

        $tid = (string) $claims['tid'];
        $email = $this->primeiroTexto($claims['email'] ?? null, $claims['preferred_username'] ?? null);

        if ($email === null) {
            Log::warning('login_social.microsoft.sem_email');

            throw new BusinessException('Não foi possível validar o login com a Microsoft.', 0, 422);
        }

        return new IdentidadeSocialDTO(
            provedor: 'microsoft',
            id: $tid . '.' . $claims['oid'],
            email: $email,
            emailVerificado: $this->emailVerificado($tid, $claims),
            nome: $this->primeiroTexto($claims['name'] ?? null),
        );
    }

    /**
     * Conta pessoal da Microsoft: o e-mail é o próprio identificador da conta. Corporativa: só se o
     * token trouxer `xms_edov` verdadeiro (claim opcional, a ativar em "Token configuration" do
     * app); sem ele o e-mail é tratado como não verificado e o login automático por e-mail é
     * recusado (o vínculo pelo perfil continua funcionando, pois não depende do e-mail).
     */
    private function emailVerificado(string $tid, array $claims): bool
    {
        if (strcasecmp($tid, self::TENANT_CONTAS_PESSOAIS) === 0) {
            return true;
        }

        return filter_var($claims['xms_edov'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Confere emissor, audiência, validade e a presença de `tid` e `oid`.
     *
     * @return array<string, mixed>
     *
     * @throws BusinessException
     */
    private function claimsValidos(string $idToken): array
    {
        $partes = explode('.', $idToken);
        $claims = count($partes) === 3
            ? json_decode((string) base64_decode(strtr($partes[1], '-_', '+/')), true)
            : null;

        $tid = is_array($claims) ? ($claims['tid'] ?? null) : null;
        $oid = is_array($claims) ? ($claims['oid'] ?? null) : null;

        $valido = is_array($claims)
            && is_string($tid) && $tid !== ''
            && is_string($oid) && $oid !== ''
            && ($claims['aud'] ?? null) === config('services.microsoft.client_id')
            && ($claims['iss'] ?? null) === self::BASE . "/{$tid}/v2.0"
            && is_numeric($claims['exp'] ?? null) && (int) $claims['exp'] > time()
            && $this->tenantPermitido($tid);

        if (! $valido) {
            Log::warning('login_social.microsoft.id_token_invalido');

            throw new BusinessException('Não foi possível validar o login com a Microsoft.', 0, 422);
        }

        return $claims;
    }

    /** Com um tenant específico configurado, só ele é aceito; nos demais, o `tid` do token vale. */
    private function tenantPermitido(string $tid): bool
    {
        $tenant = $this->tenant();

        return in_array($tenant, self::TENANTS_ABERTOS, true) || strcasecmp($tenant, $tid) === 0;
    }

    private function tenant(): string
    {
        return (string) (config('services.microsoft.tenant') ?: 'common');
    }

    private function base(): string
    {
        return self::BASE . '/' . rawurlencode($this->tenant()) . '/oauth2/v2.0';
    }

    private function primeiroTexto(mixed ...$candidatos): ?string
    {
        foreach ($candidatos as $candidato) {
            if (is_string($candidato) && $candidato !== '') {
                return $candidato;
            }
        }

        return null;
    }
}
