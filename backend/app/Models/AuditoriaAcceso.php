<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaAcceso extends Model
{
    protected $table = 'auditoria_accesos';

    public const UPDATED_AT = null;

    protected $fillable = ['id_usuario', 'identificador', 'evento', 'resultado', 'ip', 'user_agent', 'detalle'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario')->withTrashed();
    }
}
