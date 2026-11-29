<?php

namespace App\Services\External\AutenticacaoSocial;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

use App\Contracts\AutenticacaoSocial\ProvedorSocialInterface;

use App\DTO\AutenticacaoSocial\IdentidadeSocialDTO;

use App\Exceptions\BusinessException;

/**
 * Login com GitHub (OAuth 2.0, authorization code + PKCE). O GitHub não é OpenID Connect: a
 * identidade vem da API (`/user` e `/user/emails`) chamada com o access_token.
 *
 * Identidade: o `id` numérico da conta (o `login` pode ser trocado e reaproveitado por outra
 * pessoa). O e-mail só conta como verificado quando é um e-mail verificado da conta (de
 * preferência o primário); sem ele, o login automático por e-mail é recusado e só o vínculo pelo
 * perfil funciona.
 */
class GitHubService implements ProvedorSocialInterface
{
    private const URL_AUTORIZACAO = 'https://github.com/login/oauth/authorize';
    private const URL_TOKEN = 'https://github.com/login/oauth/access_token';
    private const URL_USUARIO = 'https://api.github.com/user';
    private const URL_EMAILS = 'https://api.github.com/user/emails';

    public function configurado(): bool
    {
        return filled(config('services.github.client_id')) && filled(config('services.github.client_secret'));
    }

    public function usaPkce(): bool
    {
        return true;
    }

    public function urlAutorizacao(string $redirectUri, string $state, ?string $codeChallenge): string
    {
        $parametros = [
            'client_id' => config('services.github.client_id'),
            'redirect_uri' => $redirectUri,
            'scope' => 'read:user user:email',
            'state' => $state,
            'allow_signup' => 'false',
        ];

        if ($codeChallenge !== null) {
            $parametros['code_challenge'] = $codeChallenge;
            $parametros['code_challenge_method'] = 'S256';
        }

        return self::URL_AUTORIZACAO . '?' . http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
    }

    public function obterIdentidade(string $codigo, string $redirectUri, ?string $codeVerifier): IdentidadeSocialDTO
    {
        try {
            $corpo = array_filter([
                'client_id' => config('services.github.client_id'),
                'client_secret' => config('services.github.client_secret'),
                'code' => $codigo,
                'redirect_uri' => $redirectUri,
                'code_verifier' => $codeVerifier,
            ], fn ($valor) => $valor !== null);

            $token = Http::timeout(5)->asForm()->acceptJson()->post(self::URL_TOKEN, $corpo);

            // O GitHub responde 200 mesmo quando recusa o code: o erro vem no corpo.
            if (! $token->successful() || ! is_string($token->json('access_token'))) {
                // Nunca registrar o corpo: pode conter o code/secret ecoados pelo provedor.
                Log::warning('login_social.github.token_recusado', ['status' => $token->status(), 'erro' => $token->json('error')]);

                throw new BusinessException('Não foi possível validar o login com o GitHub.', 0, 422);
            }

            $api = Http::timeout(5)->withToken($token->json('access_token'))->withHeaders([
                'Accept' => 'application/vnd.github+json',
                'X-GitHub-Api-Version' => '2022-11-28',
                'User-Agent' => (string) config('app.name', 'app'),
            ]);

            $usuario = $api->get(self::URL_USUARIO);
            $emails = $api->get(self::URL_EMAILS);
        } catch (BusinessException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('login_social.github.indisponivel', ['erro' => $e::class]);

            throw new BusinessException('Login com o GitHub indisponível no momento.', 0, 503);
        }

        $id = $usuario->json('id');
        $login = $usuario->json('login');

        if (! $usuario->successful() || ! is_int($id) || ! is_string($login) || $login === '') {
            Log::warning('login_social.github.perfil_invalido', ['status' => $usuario->status()]);

            throw new BusinessException('Não foi possível validar o login com o GitHub.', 0, 422);
        }

        $emailVerificado = $emails->successful() ? $this->emailVerificado($emails->json()) : null;

        return new IdentidadeSocialDTO(
            provedor: 'github',
            id: (string) $id,
            // Sem e-mail verificado, usa o endereço "noreply" do próprio GitHub só como rótulo.
            email: $emailVerificado ?? "{$id}+{$login}@users.noreply.github.com",
            emailVerificado: $emailVerificado !== null,
            nome: is_string($usuario->json('name')) && $usuario->json('name') !== '' ? $usuario->json('name') : $login,
        );
    }

    /** O e-mail primário verificado; na falta dele, qualquer e-mail verificado; senão, `null`. */
    private function emailVerificado(mixed $emails): ?string
    {
        if (! is_array($emails)) {
            return null;
        }

        $verificados = array_values(array_filter(
            $emails,
            fn ($e) => is_array($e) && ($e['verified'] ?? false) === true && is_string($e['email'] ?? null) && $e['email'] !== ''
        ));

        foreach ($verificados as $e) {
            if (($e['primary'] ?? false) === true) {
                return $e['email'];
            }
        }

        return $verificados[0]['email'] ?? null;
    }
}
