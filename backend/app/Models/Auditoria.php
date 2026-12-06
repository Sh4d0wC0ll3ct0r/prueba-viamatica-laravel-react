<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    protected $table = 'auditoria';

    public const UPDATED_AT = null;

    protected $fillable = ['id_actor', 'accion', 'entidad', 'entidad_id', 'cambios', 'ip'];

    protected function casts(): array
    {
        return ['cambios' => 'array'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_actor', 'id_usuario')->withTrashed();
    }
}
