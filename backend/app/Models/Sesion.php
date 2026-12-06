<?php

namespace App\Models;

use App\Enums\MotivoCierre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sesion extends Model
{
    protected $table = 'sesiones';

    protected $primaryKey = 'id_sesion';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario', 'token_hash', 'fecha_ingreso', 'ultima_actividad', 'expira_en',
        'ip', 'user_agent', 'intentos_fallidos_previos',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'datetime',
            'ultima_actividad' => 'datetime',
            'expira_en' => 'datetime',
            'fecha_cierre' => 'datetime',
            'motivo_cierre' => MotivoCierre::class,
            'intentos_fallidos_previos' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->whereNull('fecha_cierre');
    }

    /** Sesiones abiertas cuyo plazo absoluto o de inactividad ya vencio. */
    public function scopeVencidas(Builder $query): Builder
    {
        $idle = now()->subMinutes(config('gestion.session.idle_minutes'));

        return $query->whereNull('fecha_cierre')
            ->where(fn (Builder $q) => $q->where('expira_en', '<=', now())->orWhere('ultima_actividad', '<=', $idle));
    }

    public function estaVencida(): bool
    {
        $idleLimit = $this->ultima_actividad->copy()->addMinutes(config('gestion.session.idle_minutes'));

        return now()->greaterThanOrEqualTo($this->expira_en) || now()->greaterThanOrEqualTo($idleLimit);
    }
}
