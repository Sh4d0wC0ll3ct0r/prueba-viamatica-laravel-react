<?php

namespace App\Models;

use App\Enums\EstadoUsuario;
use App\Enums\Rol as RolEnum;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    /*
     * Solo atributos que la capa de servicios asigna explicitamente.
     * status, failed_attempts, session_active, etc. se cambian por metodos de dominio.
     */
    protected $fillable = ['user_name', 'password', 'mail', 'id_persona'];

    protected $hidden = ['password', 'remember_token'];

    // Sin columna remember_token: la autenticacion es por token de sesion propio.
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => EstadoUsuario::class,
            'session_active' => 'boolean',
            'failed_attempts' => 'integer',
            'blocked_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'id_persona', 'id_persona')->withTrashed();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_usuarios', 'id_usuario', 'id_rol');
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(Sesion::class, 'id_usuario', 'id_usuario');
    }

    public function hasRole(RolEnum $rol): bool
    {
        // Reutiliza la relacion si ya fue cargada (eager loading en listados): sin N+1.
        return $this->loadMissing('roles')->roles->contains(fn (Rol $r) => $r->rol_name === $rol->value);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RolEnum::Administrador);
    }

    public function isActive(): bool
    {
        return $this->status === EstadoUsuario::Activo;
    }
}
