<?php

return [
    'pagination' => [
        'default' => 10,
        'max' => 100,
        'min' => 1,
    ],
    'email' => [
        'logo' => env('EMAIL_LOGO', ''),
        'url' => env('EMAIL_URL', ''),
        'provider' => env('EMAIL_PROVIDER', 'amazon_ses'),
    ],
    'chamados' => [
        // Em KB. Validado no backend (fonte da verdade) e refletido no
        // frontend só para feedback imediato ao usuário.
        'anexo_tamanho_maximo_kb' => env('CHAMADO_ANEXO_TAMANHO_MAXIMO_KB', 10240), // 10MB
        'anexo_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
        'anexos_maximo_por_mensagem' => env('CHAMADO_ANEXOS_MAXIMO_POR_MENSAGEM', 5),
        // Validade (em minutos) das URLs assinadas de download de anexos. Os anexos ficam em
        // disco privado e só são entregues por link assinado e temporário.
        'anexo_url_expira_minutos' => env('CHAMADO_ANEXO_URL_EXPIRA_MINUTOS', 30),
    ],
    /*
     | Armazenamento de arquivos (avatar, imagens de banner, anexos de chamado).
     |
     | O código de negócio usa apenas App\Contracts\Storage\FileStorageInterface; aqui se
     | escolhe QUEM atende o contrato (FILE_STORAGE_DRIVER) e, para os providers baseados no
     | filesystem do Laravel, qual disco de config/filesystems.php guarda cada visibilidade:
     |   - publico: servido por URL direta (avatar, banners);
     |   - privado: só pela aplicação (anexos de chamado, por link assinado).
     |
     | Para um novo provider: crie uma classe que implemente FileStorageInterface, adicione uma
     | entrada em 'drivers' com 'adapter' (e 'discos', se usar o filesystem do Laravel) e
     | aponte FILE_STORAGE_DRIVER para ela. Ver docs/armazenamento-de-arquivos.md.
     */
    'storage' => [
        'driver' => env('FILE_STORAGE_DRIVER', 'local'),

        'drivers' => [
            // Padrão: disco do próprio servidor, sem custo adicional.
            'local' => [
                'adapter' => \App\Services\Storage\LaravelFileStorage::class,
                'discos' => ['publico' => 'public', 'privado' => 'local'],
            ],
            // Requer: composer require league/flysystem-aws-s3-v3 "^3.0" --with-all-dependencies
            's3' => [
                'adapter' => \App\Services\Storage\LaravelFileStorage::class,
                'discos' => ['publico' => 's3_public', 'privado' => 's3_private'],
            ],
        ],
    ],
    /*
     | Login social (Google e futuros provedores).
     |
     | Só autentica usuários JÁ cadastrados e ativos; nunca cria conta. Cada provedor é uma classe
     | que implementa App\Contracts\AutenticacaoSocial\ProvedorSocialInterface.
     |
     | Para um novo provedor: crie a classe, adicione uma entrada abaixo (+ credenciais em
     | config/services.php) e ligue-o por env. O frontend lê a lista da API: não muda.
     | Ver docs/login-social.md.
     */
    'autenticacao_social' => [
        'provedores' => [
            'google' => [
                'adapter' => \App\Services\External\AutenticacaoSocial\GoogleService::class,
                'nome' => 'Google',
                'ativo' => env('AUTENTICACAO_SOCIAL_GOOGLE_ATIVO', false),
            ],
            'microsoft' => [
                'adapter' => \App\Services\External\AutenticacaoSocial\MicrosoftService::class,
                'nome' => 'Microsoft',
                'ativo' => env('AUTENTICACAO_SOCIAL_MICROSOFT_ATIVO', false),
            ],
            'github' => [
                'adapter' => \App\Services\External\AutenticacaoSocial\GitHubService::class,
                'nome' => 'GitHub',
                'ativo' => env('AUTENTICACAO_SOCIAL_GITHUB_ATIVO', false),
            ],
        ],
    ],
];
