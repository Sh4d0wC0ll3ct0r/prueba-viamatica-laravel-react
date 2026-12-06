<?php

namespace Tests\Unit;

use App\Services\GeneradorCorreo;
use App\Support\NormalizadorTexto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GeneradorCorreoTest extends TestCase
{
    public static function casos(): array
    {
        return [
            'ejemplo del enunciado' => ['Juan Alberto', 'Piguave Loor', 'jpiguavel'],
            'tildes y enie' => ['Ángel', 'Núñez Óbando', 'anunezo'],
            'un solo apellido' => ['Ana', 'Pérez', 'aperez'],
            'apellido compuesto' => ['Luis', 'De la Torre Mora', 'ldelatorrem'],
            'espacios extra y mayusculas' => ['  MARÍA   josé ', '  ZAMBRANO   vera ', 'mzambranov'],
        ];
    }

    #[DataProvider('casos')]
    public function test_construye_la_base_del_correo(string $nombres, string $apellidos, string $esperado): void
    {
        $this->assertSame($esperado, (new GeneradorCorreo)->base($nombres, $apellidos));
    }

    public function test_rechaza_nombres_sin_letras(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new GeneradorCorreo)->base('123', '456');
    }

    public function test_separa_apellidos_con_particulas(): void
    {
        $this->assertSame(['Del Río', 'De la Cruz'], NormalizadorTexto::separarApellidos('Del Río De la Cruz'));
    }
}
