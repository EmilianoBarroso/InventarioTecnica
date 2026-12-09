<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Traba: las pruebas solo corren contra SQLite en memoria. Va antes de los traits porque `RefreshDatabase` borra
     * todas las tablas, y `phpunit.xml` no pisa las variables de entorno que ya tenga la terminal (`APP_ENV`, `DB_*`)
     * ni una configuración cacheada: en esos casos las pruebas apuntarían a la base real.
     */
    protected function setUpTraits()
    {
        $base = $this->app['db']->connection();

        if ($base->getDriverName() !== 'sqlite' || $base->getDatabaseName() !== ':memory:') {
            throw new RuntimeException(
                "Se frenaron las pruebas: iban a usar la base «{$base->getDatabaseName()}» ({$base->getDriverName()}) y la ".
                'hubieran vaciado. Revisá las variables APP_ENV y DB_* de la terminal o corré «php artisan config:clear».',
            );
        }

        return parent::setUpTraits();
    }
}
