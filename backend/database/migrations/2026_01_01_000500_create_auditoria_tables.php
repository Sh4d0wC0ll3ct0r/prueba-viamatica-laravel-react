<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bitacora de accesos: logins, cierres, intentos fallidos, bloqueos, expiraciones.
        Schema::create('auditoria_accesos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->string('identificador', 120)->nullable(); // lo que se escribio en el login
            $table->string('evento', 40);
            $table->string('resultado', 10);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('detalle', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            // Indice compuesto justificado con EXPLAIN (ver docs/evidencias/explain.md):
            // "intentos fallidos / ultimo acceso de un usuario en un rango de fechas".
            $table->index(['id_usuario', 'evento', 'created_at'], 'auditoria_accesos_usuario_evento_fecha_idx');
            // Indicadores del dashboard por rango de fechas.
            $table->index(['created_at', 'evento'], 'auditoria_accesos_fecha_evento_idx');
        });

        DB::statement("ALTER TABLE auditoria_accesos ADD CONSTRAINT auditoria_accesos_resultado_ck CHECK (resultado IN ('EXITO','FALLO'))");

        // Bitacora de acciones administrativas y cambios de estado (sin secretos).
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_actor')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->string('accion', 60);
            $table->string('entidad', 60);
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->jsonb('cambios')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['entidad', 'entidad_id'], 'auditoria_entidad_idx');
            $table->index(['id_actor', 'created_at'], 'auditoria_actor_fecha_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
        Schema::dropIfExists('auditoria_accesos');
    }
};
