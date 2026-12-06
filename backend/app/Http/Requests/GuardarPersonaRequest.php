<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarPersonaRequest extends FormRequest
{
    public function rules(): array
    {
        $persona = $this->route('persona');

        return ReglasPersona::reglas(parcial: $persona !== null, ignorarPersonaId: $persona?->id_persona);
    }

    public function attributes(): array
    {
        return ReglasPersona::atributos();
    }
}
