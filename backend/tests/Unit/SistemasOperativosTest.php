<?php

namespace Tests\Unit;

use App\Support\SistemasOperativos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Cómo pasa lo que se escribía en «Versión de Windows» al «Sistema operativo» de la lista. */
class SistemasOperativosTest extends TestCase
{
    public static function versiones(): array
    {
        return [
            ['Windows 11 Pro', 'Windows 11'],
            ['Windows 11 Enterprise', 'Windows 11'],
            ['windows 11 education', 'Windows 11'],
            ['Windows 10 Pro', 'Windows 10'],
            ['Windows 10 Enterprise LTSC', 'Windows 10'],
            ['Windows10', 'Windows 10'],
            ['Windows 7 Professional', 'Windows 7'],
            ['Windows 8.1 Pro', 'Windows 7'],
            ['Windows XP', 'Windows 7'],
            ['Ubuntu 22.04', 'Linux'],
            ['Linux Mint', 'Linux'],
            ['khkh', 'Windows 11'],
            ['', 'Windows 11'],
            [null, 'Windows 11'],
        ];
    }

    #[DataProvider('versiones')]
    public function test_convierte_la_version_vieja(?string $version, string $esperado): void
    {
        $this->assertSame($esperado, SistemasOperativos::desde($version));
        $this->assertContains($esperado, SistemasOperativos::OPCIONES);
    }
}
