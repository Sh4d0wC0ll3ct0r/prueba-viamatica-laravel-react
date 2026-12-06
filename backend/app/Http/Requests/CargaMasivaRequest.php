<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CargaMasivaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'extensions:csv,xlsx', 'mimes:csv,txt,xlsx',
                'max:'.config('gestion.bulk_import.max_kilobytes')],
        ];
    }

    public function attributes(): array
    {
        return ['archivo' => 'archivo'];
    }
}
