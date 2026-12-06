<?php

namespace App\Policies;

use App\Models\Persona;
use App\Models\Usuario;

class PersonaPolicy
{
    public function viewAny(Usuario $actor): bool
    {
        return $actor->isAdmin();
    }

    public function view(Usuario $actor, Persona $persona): bool
    {
        return $actor->isAdmin() || $persona->id_persona === $actor->id_persona;
    }

    public function create(Usuario $actor): bool
    {
        return $actor->isAdmin();
    }

    /** Un administrador no puede modificar los datos personales de otro administrador. */
    public function update(Usuario $actor, Persona $persona): bool
    {
        if ($persona->id_persona === $actor->id_persona) {
            return true;
        }
        $cuenta = $persona->loadMissing('usuario.roles')->usuario;

        return $actor->isAdmin() && (! $cuenta || ! $cuenta->isAdmin());
    }

    public function delete(Usuario $actor, Persona $persona): bool
    {
        return $actor->isAdmin() && $persona->id_persona !== $actor->id_persona;
    }
}
