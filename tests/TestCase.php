<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Las pruebas borran y recrean la base. Se niegan a correr si no es una base `*_testing` en un servidor local,
     * para no tocar nunca la base compartida del equipo.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $conexion = config('database.default');
        $base = (string) config("database.connections.{$conexion}.database");
        $host = (string) config("database.connections.{$conexion}.host");

        if (! str_ends_with($base, '_testing') || ! in_array($host, ['postgres', '127.0.0.1', 'localhost'], true)) {
            throw new RuntimeException("Pruebas detenidas: la base [{$base}] en [{$host}] no es una base local de pruebas (*_testing).");
        }

        return $app;
    }
}
