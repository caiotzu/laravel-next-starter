<?php

use App\Enums\LimiteAutenticacao;

/**
 * Os limites de tentativas de autenticação têm uma fonte única (o enum). Estes testes travam os
 * números (mudar um é uma decisão de segurança, não um efeito colateral) e a coerência entre as
 * duas formas de lê-los (`limite()` e as constantes usadas nos atributos OpenAPI).
 */
it('mantém os limites definidos para cada fluxo', function (LimiteAutenticacao $caso, int $esperado) {
    expect($caso->limite())->toBe($esperado);
})->with([
    'login por IP e e-mail' => [LimiteAutenticacao::LOGIN_FALHAS_POR_IP_E_EMAIL, 5],
    'login por IP' => [LimiteAutenticacao::LOGIN_FALHAS_POR_IP, 60],
    '2FA por usuário' => [LimiteAutenticacao::DOIS_FATORES_POR_USUARIO, 9],
    '2FA por IP' => [LimiteAutenticacao::DOIS_FATORES_POR_IP, 60],
    '2FA por token' => [LimiteAutenticacao::DOIS_FATORES_POR_TOKEN, 5],
    'login social por IP' => [LimiteAutenticacao::LOGIN_SOCIAL_FALHAS_POR_IP, 30],
    'vínculo social (senha)' => [LimiteAutenticacao::VINCULO_SOCIAL_FALHAS_SENHA, 5],
]);

it('todo case tem um limite positivo (um case novo sem limite() quebra aqui)', function () {
    foreach (LimiteAutenticacao::cases() as $caso) {
        expect($caso->limite())->toBeInt()->toBeGreaterThan(0);
    }
});

it('as constantes dos atributos OpenAPI coincidem com limite()', function () {
    expect(LimiteAutenticacao::DOIS_FATORES_POR_USUARIO_LIMITE)->toBe(LimiteAutenticacao::DOIS_FATORES_POR_USUARIO->limite());
    expect(LimiteAutenticacao::DOIS_FATORES_POR_IP_LIMITE)->toBe(LimiteAutenticacao::DOIS_FATORES_POR_IP->limite());
});

it('a janela em minutos é a janela em segundos dividida por 60', function () {
    expect(LimiteAutenticacao::JANELA_SEGUNDOS)->toBe(300);
    expect(LimiteAutenticacao::JANELA_MINUTOS * 60)->toBe(LimiteAutenticacao::JANELA_SEGUNDOS);
});

it('não sobrou nenhum uso de ->value em LimiteAutenticacao no código da aplicação', function () {
    $achados = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/app')) as $arquivo) {
        if ($arquivo->getExtension() === 'php' && preg_match('/LimiteAutenticacao::[A-Z0-9_]+->value/', file_get_contents($arquivo->getPathname()))) {
            $achados[] = $arquivo->getPathname();
        }
    }

    expect($achados)->toBe([]);
});
