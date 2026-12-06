<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CargaMasiva extends Model
{
    protected $table = 'cargas_masivas';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_usuario', 'nombre_archivo', 'hash_archivo', 'total_filas',
        'creados', 'duplicados', 'errores', 'detalle',
    ];

    protected function casts(): array
    {
        return ['detalle' => 'array'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario')->withTrashed();
    }
}
