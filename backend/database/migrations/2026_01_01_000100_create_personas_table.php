<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $table) {
            $table->id('id_persona');
            $table->string('nombres', 60);
            $table->string('apellidos', 60);
            $table->string('identificacion', 10);
            $table->date('fecha_nacimiento');
            $table->timestampsTz();
            $table->softDeletesTz();

            // Unicidad global (incluye registros eliminados logicamente): una identificacion
            // pertenece a una sola persona; si se elimino, se restaura en lugar de duplicarse.
            $table->unique('identificacion', 'personas_identificacion_uk');
        });

        // Defensa en profundidad: la regla de negocio tambien vive en la BD.
        DB::statement(<<<'SQL'
            ALTER TABLE personas ADD CONSTRAINT personas_identificacion_ck
            CHECK (identificacion ~ '^[0-9]{10}$' AND identificacion !~ '([0-9])\1{3}')
        SQL);
        DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_fecha_nacimiento_ck CHECK (fecha_nacimiento > DATE '1900-01-01')");
    }

    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};
