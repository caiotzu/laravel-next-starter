<?php

use Dotenv\Dotenv;

/**
 * O CI (e quem instala o projeto) faz `cp .env.example .env`. Um valor com espaço ou `<…>` fora de
 * aspas, ou um comentário depois do valor, faz o Laravel recusar o arquivo inteiro ("The environment
 * file is invalid") antes de qualquer teste rodar. Este teste pega isso localmente, antes do push.
 */
function envExampleConteudo(): string
{
    return file_get_contents(dirname(__DIR__, 2) . '/.env.example');
}

it('o .env.example é um arquivo .env válido', function () {
    expect(fn () => Dotenv::parse(envExampleConteudo()))->not->toThrow(Throwable::class);
});

it('traz as variáveis dos provedores de login social, todos desligados por padrão', function () {
    $variaveis = Dotenv::parse(envExampleConteudo());

    foreach (['GOOGLE', 'MICROSOFT', 'GITHUB'] as $provedor) {
        expect($variaveis)->toHaveKeys([
            "AUTENTICACAO_SOCIAL_{$provedor}_ATIVO",
            "{$provedor}_CLIENT_ID",
            "{$provedor}_CLIENT_SECRET",
        ]);

        expect($variaveis["AUTENTICACAO_SOCIAL_{$provedor}_ATIVO"])->toBe('false');
        expect($variaveis["{$provedor}_CLIENT_ID"])->toBe('');
        expect($variaveis["{$provedor}_CLIENT_SECRET"])->toBe('');
    }
});
