<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id('id_rol');
            $table->string('rol_name', 50)->unique('roles_rol_name_uk');
            $table->string('descripcion', 150)->nullable();
            $table->timestampsTz();
        });

        // Opciones de menu (RolOpciones en el modelo de referencia).
        Schema::create('rol_opciones', function (Blueprint $table) {
            $table->id('id_opcion');
            $table->string('nombre_opcion', 50);
            $table->string('ruta', 100)->unique('rol_opciones_ruta_uk');
            $table->string('icono', 50)->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestampsTz();
        });

        Schema::create('rol_rol_opciones', function (Blueprint $table) {
            $table->foreignId('id_rol')->constrained('roles', 'id_rol')->cascadeOnDelete();
            $table->foreignId('id_opcion')->constrained('rol_opciones', 'id_opcion')->cascadeOnDelete();
            $table->primary(['id_rol', 'id_opcion']);
            $table->index('id_opcion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_rol_opciones');
        Schema::dropIfExists('rol_opciones');
        Schema::dropIfExists('roles');
    }
};
