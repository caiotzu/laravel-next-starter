<?php

namespace App\Enums;

/**
 * Limites de tentativas dos fluxos de autenticação (login, 2FA, login social e vínculo).
 *
 * Fonte única dos números: os controllers e services consultam este enum (nunca um literal).
 * Todos contam FALHAS dentro da mesma janela (`JANELA_SEGUNDOS`).
 */
enum LimiteAutenticacao
{
    /**
     * Falhas de login por IP e por e-mail. Barra a adivinhação de senha de UMA conta.
     */
    case LOGIN_FALHAS_POR_IP_E_EMAIL;

    /**
     * Falhas de login por IP, qualquer e-mail. Barra o "password spraying" (uma senha comum em
     * muitas contas a partir do mesmo IP), que o limite por IP + e-mail não pega. Conta só falhas
     * e nunca é zerado por um acerto: um escritório inteiro entrando não gasta esta cota.
     */
    case LOGIN_FALHAS_POR_IP;

    /**
     * Falhas de 2FA por usuário. Protege a conta de adivinhação de códigos, de qualquer IP
     * (inclusive de quem distribui as tentativas por vários IPs). Só é zerado quando o PRÓPRIO
     * usuário acerta o código.
     */
    case DOIS_FATORES_POR_USUARIO;

    /**
     * Falhas de 2FA por IP: apenas um teto generoso contra inundação (o IP não prova quem é o
     * usuário; num escritório, todos saem pelo mesmo IP público). Nunca é zerado por um sucesso,
     * só expira.
     */
    case DOIS_FATORES_POR_IP;

    /**
     * Códigos 2FA errados por `temp_token`. Ao atingir o limite o token é descartado e é preciso
     * autenticar de novo com e-mail e senha.
     */
    case DOIS_FATORES_POR_TOKEN;

    /** Falhas ao concluir um login social, por IP. */
    case LOGIN_SOCIAL_FALHAS_POR_IP;

    /** Senhas erradas ao confirmar o vínculo de uma conta social, por usuário. */
    case VINCULO_SOCIAL_FALHAS_SENHA;

    /** Janela de contagem das falhas, em segundos. */
    public const JANELA_SEGUNDOS = 300;

    /** Janela de contagem das falhas, em minutos (para textos como a descrição OpenAPI). */
    public const JANELA_MINUTOS = self::JANELA_SEGUNDOS / 60;

    /**
     * Estas duas existem como constantes porque a descrição OpenAPI do /2fa/verificar é um
     * atributo, e atributos só aceitam expressões constantes (não chamam métodos).
     */
    public const DOIS_FATORES_POR_USUARIO_LIMITE = 9;
    public const DOIS_FATORES_POR_IP_LIMITE = 60;

    /** Quantas falhas são toleradas dentro da janela. */
    public function limite(): int
    {
        return match ($this) {
            self::LOGIN_FALHAS_POR_IP_E_EMAIL => 5,
            self::LOGIN_FALHAS_POR_IP => 60,
            self::DOIS_FATORES_POR_USUARIO => self::DOIS_FATORES_POR_USUARIO_LIMITE,
            self::DOIS_FATORES_POR_IP => self::DOIS_FATORES_POR_IP_LIMITE,
            self::DOIS_FATORES_POR_TOKEN => 5,
            self::LOGIN_SOCIAL_FALHAS_POR_IP => 30,
            self::VINCULO_SOCIAL_FALHAS_SENHA => 5,
        };
    }
}
