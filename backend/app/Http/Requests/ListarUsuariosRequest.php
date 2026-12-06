<?php

namespace App\Http\Requests;

use App\Enums\EstadoUsuario;
use App\Enums\Rol;
use App\Services\ServicioUsuarios;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarUsuariosRequest extends FormRequest
{
    public function rules(): array
    {
        $orden = collect(array_keys(ServicioUsuarios::ORDENABLES))->flatMap(fn ($c) => [$c, "-{$c}"])->all();

        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(EstadoUsuario::class)],
            'rol' => ['nullable', Rule::enum(Rol::class)],
            'orden' => ['nullable', Rule::in($orden)],
            'por_pagina' => ['nullable', 'integer', 'min:5', 'max:100'],
            'eliminados' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
