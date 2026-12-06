<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rol extends Model
{
    protected $table = 'roles';

    protected $primaryKey = 'id_rol';

    protected $fillable = ['rol_name', 'descripcion'];

    public function opciones(): BelongsToMany
    {
        return $this->belongsToMany(RolOpcion::class, 'rol_rol_opciones', 'id_rol', 'id_opcion');
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'rol_usuarios', 'id_rol', 'id_usuario');
    }
}
