<?php

namespace App\Http\Requests;

use App\Rules\IdentificacionRule;
use Illuminate\Validation\Rule;

/** Reglas de Persona compartidas por los FormRequest de personas y usuarios. */
final class ReglasPersona
{
    public const NOMBRE = 'regex:/^[\pL\s\'\-]+$/u';

    /** @return array<string, array<int, mixed>> */
    public static function reglas(string $prefijo = '', bool $parcial = false, ?int $ignorarPersonaId = null): array
    {
        $req = $parcial ? 'sometimes' : 'required';

        return [
            "{$prefijo}nombres" => [$req, 'string', 'min:2', 'max:60', self::NOMBRE],
            "{$prefijo}apellidos" => [$req, 'string', 'min:2', 'max:60', self::NOMBRE],
            "{$prefijo}identificacion" => [$req, 'string', new IdentificacionRule,
                Rule::unique('personas', 'identificacion')->ignore($ignorarPersonaId, 'id_persona')],
            "{$prefijo}fecha_nacimiento" => [$req, 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
        ];
    }

    /** @return array<string, string> */
    public static function atributos(string $prefijo = ''): array
    {
        return [
            "{$prefijo}nombres" => 'nombres',
            "{$prefijo}apellidos" => 'apellidos',
            "{$prefijo}identificacion" => 'identificación',
            "{$prefijo}fecha_nacimiento" => 'fecha de nacimiento',
        ];
    }
}
