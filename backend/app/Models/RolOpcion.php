<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Opcion del menu de navegacion (RolOpciones). */
class RolOpcion extends Model
{
    protected $table = 'rol_opciones';

    protected $primaryKey = 'id_opcion';

    protected $fillable = ['nombre_opcion', 'ruta', 'icono', 'orden'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_rol_opciones', 'id_opcion', 'id_rol');
    }
}
