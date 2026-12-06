<?php

namespace App\Services;

use App\Enums\EstadoUsuario;
use App\Enums\Rol as RolEnum;
use App\Exceptions\BusinessRuleException;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Auth\GestorSesiones;
use App\Support\NormalizadorTexto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Logica de negocio de usuarios. Los controladores solo traducen HTTP <-> servicio;
 * la autorizacion (quien puede) vive en UsuarioPolicy y la validacion en los FormRequest.
 */
class ServicioUsuarios
{
    /** Columnas ordenables expuestas al cliente => columna SQL real (lista blanca). */
    public const ORDENABLES = [
        'id' => 'usuarios.id_usuario',
        'user_name' => 'usuarios.user_name',
        'mail' => 'usuarios.mail',
        'status' => 'usuarios.status',
        'created_at' => 'usuarios.created_at',
        'last_login_at' => 'usuarios.last_login_at',
        'nombres' => 'personas.nombres',
        'apellidos' => 'personas.apellidos',
        'identificacion' => 'personas.identificacion',
    ];

    public function __construct(
        private readonly GeneradorCorreo $correos,
        private readonly GestorSesiones $sesiones,
        private readonly Auditor $auditor,
    ) {}

    /**
     * Listado paginado con filtros y orden en el servidor. Sin N+1: persona y roles se
     * cargan con eager loading (2 consultas extra en total, no por fila).
     *
     * @param  array<string, mixed>  $filtros
     */
    public function listar(Usuario $actor, array $filtros): LengthAwarePaginator
    {
        $query = Usuario::query()
            ->select('usuarios.*')
            ->join('personas', 'personas.id_persona', '=', 'usuarios.id_persona')
            ->with(['persona', 'roles']);

        // Propietario del recurso: un usuario comun solo se ve a si mismo.
        if (! $actor->isAdmin()) {
            $query->where('usuarios.id_usuario', $actor->id_usuario);
        }

        if (($filtros['eliminados'] ?? false) && $actor->isAdmin()) {
            $query->onlyTrashed();
        }

        if ($buscar = trim((string) ($filtros['buscar'] ?? ''))) {
            $like = '%'.addcslashes($buscar, '%_\\').'%';
            $query->where(function (Builder $q) use ($like, $buscar) {
                $q->whereRaw("(personas.nombres || ' ' || personas.apellidos) ILIKE ?", [$like])
                    ->orWhere('usuarios.mail', 'ILIKE', $like)
                    ->orWhere('usuarios.user_name', 'ILIKE', $like);
                if (ctype_digit($buscar)) {
                    $q->orWhere('personas.identificacion', 'LIKE', $buscar.'%');
                }
            });
        }

        if ($status = $filtros['status'] ?? null) {
            $query->where('usuarios.status', $status);
        }

        if ($rol = $filtros['rol'] ?? null) {
            $query->whereExists(fn ($q) => $q->selectRaw('1')
                ->from('rol_usuarios')
                ->join('roles', 'roles.id_rol', '=', 'rol_usuarios.id_rol')
                ->whereColumn('rol_usuarios.id_usuario', 'usuarios.id_usuario')
                ->where('roles.rol_name', $rol));
        }

        $orden = $filtros['orden'] ?? '-created_at';
        $direccion = str_starts_with($orden, '-') ? 'desc' : 'asc';
        $columna = self::ORDENABLES[ltrim($orden, '-')] ?? 'usuarios.created_at';

        return $query
            ->orderBy($columna, $direccion)
            ->orderBy('usuarios.id_usuario', $direccion) // desempate estable para la paginacion
            ->paginate(perPage: (int) ($filtros['por_pagina'] ?? 15))
            ->withQueryString();
    }

    /**
     * Crea persona (o usa una existente sin cuenta) + usuario + rol en una sola transaccion.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos, ?Usuario $actor = null, bool $auditar = true): Usuario
    {
        $rolNombre = $datos['rol'] ?? RolEnum::Usuario->value;

        $usuario = $this->conReintento(function () use ($datos, $rolNombre) {
            return DB::transaction(function () use ($datos, $rolNombre) {
                $persona = isset($datos['id_persona'])
                    ? Persona::whereKey($datos['id_persona'])->lockForUpdate()->firstOrFail()
                    : Persona::create($this->normalizarPersona($datos['persona']));

                if (Usuario::withTrashed()->where('id_persona', $persona->id_persona)->exists()) {
                    throw new BusinessRuleException('La persona ya tiene una cuenta asociada.');
                }

                $usuario = new Usuario([
                    'user_name' => $datos['user_name'],
                    'password' => $datos['password'],
                    // Se genera dentro de la transaccion: el advisory lock de la funcion
                    // almacenada se mantiene hasta el commit del INSERT.
                    'mail' => $this->correos->generar($persona->nombres, $persona->apellidos),
                    'id_persona' => $persona->id_persona,
                ]);
                $usuario->status = EstadoUsuario::Activo;
                $usuario->password_changed_at = now();
                $usuario->save();

                $usuario->roles()->attach(Rol::where('rol_name', $rolNombre)->value('id_rol'));

                return $usuario;
            });
        });

        if ($auditar) {
            $this->auditor->accion('USUARIO_CREADO', 'usuarios', $usuario->id_usuario, [
                'user_name' => $usuario->user_name,
                'mail' => $usuario->mail,
                'rol' => $rolNombre,
            ], $actor);
        }

        return $usuario->load(['persona', 'roles']);
    }

    /**
     * Actualiza los campos ya filtrados por el FormRequest segun lo que el actor puede editar.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Usuario $usuario, array $datos, Usuario $actor): Usuario
    {
        $cambios = DB::transaction(function () use ($usuario, $datos) {
            $usuario = Usuario::whereKey($usuario->id_usuario)->lockForUpdate()->firstOrFail();
            $persona = $usuario->persona;
            $cambios = [];

            if (isset($datos['persona'])) {
                $persona->fill($this->normalizarPersona($datos['persona'], parcial: true));
                $persona->save();
                $cambios += $this->auditor->diff($persona);
            }

            if (isset($datos['user_name'])) {
                $usuario->user_name = $datos['user_name'];
            }

            $passwordCambiada = false;
            if (! empty($datos['password'])) {
                $usuario->password = $datos['password'];
                $usuario->password_changed_at = now();
                $passwordCambiada = true;
            }

            $estadoAnterior = $usuario->status;
            if (isset($datos['status'])) {
                $usuario->status = EstadoUsuario::from($datos['status']);
                if ($usuario->status === EstadoUsuario::Activo && $estadoAnterior === EstadoUsuario::Bloqueado) {
                    $usuario->failed_attempts = 0;
                    $usuario->blocked_at = null;
                }
            }

            $usuario->save();
            $cambios += $this->auditor->diff($usuario);
            if ($passwordCambiada) {
                $cambios['password'] = '[REDACTADO]';
            }

            return ['cambios' => $cambios, 'usuario' => $usuario, 'cerrar' => $passwordCambiada || $usuario->status !== EstadoUsuario::Activo];
        });

        // Un cambio de clave o desactivacion invalida sesiones (excepto la del propio actor
        // cuando cambia su clave: se mantiene su sesion actual por usabilidad).
        if ($cambios['cerrar'] && $usuario->id_usuario !== $actor->id_usuario) {
            $this->sesiones->revocarTodas($cambios['usuario']);
        }

        if ($cambios['cambios'] !== []) {
            $this->auditor->accion('USUARIO_ACTUALIZADO', 'usuarios', $usuario->id_usuario, $cambios['cambios'], $actor);
        }

        return $cambios['usuario']->load(['persona', 'roles']);
    }

    public function eliminar(Usuario $usuario, Usuario $actor): void
    {
        $this->sesiones->revocarTodas($usuario);

        DB::transaction(function () use ($usuario) {
            $usuario->status = EstadoUsuario::Inactivo;
            $usuario->save();
            $usuario->delete(); // eliminacion logica (deleted_at)
        });

        $this->auditor->accion('USUARIO_ELIMINADO', 'usuarios', $usuario->id_usuario, [], $actor);
    }

    public function restaurar(Usuario $usuario, Usuario $actor): Usuario
    {
        DB::transaction(function () use ($usuario) {
            $usuario->restore();
            $usuario->status = EstadoUsuario::Activo;
            $usuario->failed_attempts = 0;
            $usuario->save();
        });

        $this->auditor->accion('USUARIO_RESTAURADO', 'usuarios', $usuario->id_usuario, [], $actor);

        return $usuario->load(['persona', 'roles']);
    }

    public function desbloquear(Usuario $usuario, Usuario $actor): Usuario
    {
        DB::transaction(function () use ($usuario) {
            $u = Usuario::whereKey($usuario->id_usuario)->lockForUpdate()->firstOrFail();
            if ($u->status !== EstadoUsuario::Bloqueado) {
                throw new BusinessRuleException('La cuenta no está bloqueada.');
            }
            $u->status = EstadoUsuario::Activo;
            $u->failed_attempts = 0;
            $u->blocked_at = null;
            $u->save();
        });

        $this->auditor->accion('USUARIO_DESBLOQUEADO', 'usuarios', $usuario->id_usuario, [
            'status' => ['antes' => 'BLOQUEADO', 'despues' => 'ACTIVO'],
        ], $actor);

        return $usuario->refresh()->load(['persona', 'roles']);
    }

    public function revocarSesiones(Usuario $usuario, Usuario $actor): int
    {
        $n = $this->sesiones->revocarTodas($usuario);
        $this->auditor->accion('SESIONES_REVOCADAS', 'usuarios', $usuario->id_usuario, ['sesiones' => $n], $actor);

        return $n;
    }

    /** @return array<string, mixed> */
    private function normalizarPersona(array $p, bool $parcial = false): array
    {
        $out = [];
        foreach (['nombres', 'apellidos'] as $campo) {
            if (array_key_exists($campo, $p)) {
                $out[$campo] = NormalizadorTexto::nombrePropio($p[$campo]);
            }
        }
        foreach (['identificacion', 'fecha_nacimiento'] as $campo) {
            if (array_key_exists($campo, $p)) {
                $out[$campo] = $p[$campo];
            }
        }

        return $out;
    }

    /**
     * Si dos transacciones generaran el mismo correo pese al advisory lock (p. ej. otra
     * aplicacion inserto sin la funcion), el indice unico lo rechaza y se reintenta.
     */
    private function conReintento(callable $operacion, int $intentos = 3): Usuario
    {
        while (true) {
            try {
                return $operacion();
            } catch (UniqueConstraintViolationException $e) {
                if (--$intentos > 0 && str_contains($e->getMessage(), 'usuarios_mail_uk')) {
                    continue;
                }
                throw $e;
            }
        }
    }
}
