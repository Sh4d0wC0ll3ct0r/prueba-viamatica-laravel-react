<?php

namespace App\Support;

use Illuminate\Support\Str;

final class NormalizadorTexto
{
    /** Particulas que forman parte de apellidos compuestos ("De la Torre"). */
    private const PARTICULAS = ['de', 'del', 'la', 'las', 'los', 'y', 'san', 'van', 'von', 'da', 'di'];

    /** Minusculas sin tildes ni caracteres no alfabeticos (ñ -> n). */
    public static function slug(string $texto): string
    {
        return preg_replace('/[^a-z]/', '', Str::lower(Str::ascii($texto))) ?? '';
    }

    /** Colapsa espacios y aplica formato titulo: "  juan   ALBERTO" -> "Juan Alberto". */
    public static function nombrePropio(string $texto): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto) ?? '');

        return mb_convert_case(mb_strtolower($texto), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Separa la cadena de apellidos en [primero, segundo] respetando particulas:
     * "De la Torre Mora" -> ["De la Torre", "Mora"].
     *
     * @return array{0: string, 1: ?string}
     */
    public static function separarApellidos(string $apellidos): array
    {
        $tokens = preg_split('/\s+/u', trim($apellidos), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $grupos = [];
        $actual = [];

        foreach ($tokens as $token) {
            $actual[] = $token;
            if (! in_array(Str::lower(Str::ascii($token)), self::PARTICULAS, true)) {
                $grupos[] = implode(' ', $actual);
                $actual = [];
            }
        }
        if ($actual !== []) {
            $grupos[] = implode(' ', $actual);
        }

        return [$grupos[0] ?? '', $grupos[1] ?? null];
    }
}
