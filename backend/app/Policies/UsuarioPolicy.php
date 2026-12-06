<?php

namespace App\Policies;

use App\Models\Usuario;

/**
 * Permisos por rol y por propietario del recurso:
 *  - El administrador gestiona usuarios comunes, nunca a otros administradores.
 *  - Cualquier usuario puede ver y editar (campos permitidos) su propia cuenta.
 */
class UsuarioPolicy
{
    public function viewAny(Usuario $actor): bool
    {
        return true; // el servicio limita el listado a la propia cuenta si no es admin
    }

    public function view(Usuario $actor, Usuario $objetivo): bool
    {
        return $actor->isAdmin() || $this->esPropio($actor, $objetivo);
    }

    public function create(Usuario $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(Usuario $actor, Usuario $objetivo): bool
    {
        return $this->esPropio($actor, $objetivo) || $this->gestionaComun($actor, $objetivo);
    }

    /** Campos administrativos (estado, identificacion) de OTRO usuario comun. */
    public function updateAdministrativo(Usuario $actor, Usuario $objetivo): bool
    {
        return ! $this->esPropio($actor, $objetivo) && $this->gestionaComun($actor, $objetivo);
    }

    public function delete(Usuario $actor, Usuario $objetivo): bool
    {
        return ! $this->esPropio($actor, $objetivo) && $this->gestionaComun($actor, $objetivo);
    }

    public function restore(Usuario $actor, Usuario $objetivo): bool
    {
        return $this->gestionaComun($actor, $objetivo);
    }

    public function unlock(Usuario $actor, Usuario $objetivo): bool
    {
        return $this->gestionaComun($actor, $objetivo);
    }

    public function revokeSessions(Usuario $actor, Usuario $objetivo): bool
    {
        return ! $this->esPropio($actor, $objetivo) && $this->gestionaComun($actor, $objetivo);
    }

    private function esPropio(Usuario $actor, Usuario $objetivo): bool
    {
        return $actor->id_usuario === $objetivo->id_usuario;
    }

    private function gestionaComun(Usuario $actor, Usuario $objetivo): bool
    {
        return $actor->isAdmin() && ! $objetivo->isAdmin();
    }
}
