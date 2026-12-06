<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenRecuperacion extends Model
{
    protected $table = 'tokens_recuperacion';

    public const UPDATED_AT = null;

    protected $fillable = ['id_usuario', 'token_hash', 'expira_en', 'ip'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expira_en' => 'datetime', 'usado_en' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
