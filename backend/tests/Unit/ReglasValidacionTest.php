<?php

namespace Tests\Unit;

use App\Rules\IdentificacionRule;
use App\Rules\PasswordRule;
use App\Rules\UserNameRule;
use Illuminate\Contracts\Validation\ValidationRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReglasValidacionTest extends TestCase
{
    private function pasa(ValidationRule $regla, mixed $valor): bool
    {
        $ok = true;
        $regla->validate('campo', $valor, function () use (&$ok) {
            $ok = false;
        });

        return $ok;
    }

    public static function userNames(): array
    {
        return [
            ['JPerez2026', true], ['Abcdefg1', true], ['A1234567890123456789', true],
            ['jperez2026', false],   // sin mayuscula
            ['JPerezLoor', false],   // sin numero
            ['JPer1', false],        // menos de 8
            ['A12345678901234567890', false], // mas de 20
            ['JPerez_2026', false],  // no alfanumerico
            ['JPérez2026', false],   // tilde
        ];
    }

    #[DataProvider('userNames')]
    public function test_user_name(string $valor, bool $esperado): void
    {
        $this->assertSame($esperado, $this->pasa(new UserNameRule, $valor));
    }

    public static function passwords(): array
    {
        return [
            ['Clave#2026', true], ['ABCDEFG!', true], ['Contraseña.Segura', true],
            ['clave#2026', false],   // sin mayuscula
            ['Clave2026', false],    // sin caracter especial
            ['Cl#ve', false],        // menos de 8
            ['Clave #2026', false],  // con espacio
            [str_repeat('A#', 33), false], // mas de 64
        ];
    }

    #[DataProvider('passwords')]
    public function test_password(string $valor, bool $esperado): void
    {
        $this->assertSame($esperado, $this->pasa(new PasswordRule, $valor));
    }

    public static function identificaciones(): array
    {
        return [
            ['1203574901', true], ['0923456781', true], ['1112123456', true],
            ['1111234567', false],  // cuatro 1 consecutivos
            ['1234500007', false],  // cuatro 0 consecutivos
            ['123456789', false],   // 9 digitos
            ['12345678901', false], // 11 digitos
            ['12345A7890', false],  // no numerico
        ];
    }

    #[DataProvider('identificaciones')]
    public function test_identificacion(string $valor, bool $esperado): void
    {
        $this->assertSame($esperado, $this->pasa(new IdentificacionRule, $valor));
    }
}
