<?php

namespace Tests;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Recusa rodar com a configuração em cache (`config:cache` ou `optimize`).
     *
     * Com o cache, o Laravel ignora os valores do `phpunit.xml` (fila `sync`, cache e sessão
     * `array`) e passa a usar os do `.env` real: os testes que dependem de jobs falham de forma
     * enigmática e o `RefreshDatabase` pode rodar contra o banco de desenvolvimento. É checado
     * aqui, antes de qualquer migration.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached()) {
            throw new RuntimeException(
                'A configuração está em cache e os testes não podem usá-la. Rode `php artisan config:clear` '
                . '(ou `./vendor/bin/sail artisan config:clear`) e execute os testes de novo.'
            );
        }

        return $app;
    }
}
