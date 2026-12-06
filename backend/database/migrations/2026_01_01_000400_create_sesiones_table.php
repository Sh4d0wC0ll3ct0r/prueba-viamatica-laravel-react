<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones', function (Blueprint $table) {
            $table->id('id_sesion');
            $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario')->cascadeOnDelete();
            // SHA-256 del token opaco; el token en claro nunca se persiste.
            $table->char('token_hash', 64)->unique('sesiones_token_hash_uk');
            $table->timestampTz('fecha_ingreso');
            $table->timestampTz('ultima_actividad');
            $table->timestampTz('expira_en');
            $table->timestampTz('fecha_cierre')->nullable();
            $table->string('motivo_cierre', 20)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedSmallInteger('intentos_fallidos_previos')->default(0);

            $table->index(['id_usuario', 'fecha_ingreso'], 'sesiones_usuario_ingreso_idx');
        });

        DB::statement("ALTER TABLE sesiones ADD CONSTRAINT sesiones_motivo_cierre_ck CHECK (motivo_cierre IS NULL OR motivo_cierre IN ('LOGOUT','EXPIRADA','REVOCADA'))");

        // Garantia de sesion unica a nivel de motor: como maximo UNA sesion abierta por usuario.
        // Aunque dos logins simultaneos superaran el bloqueo de fila, el segundo INSERT falla.
        DB::statement('CREATE UNIQUE INDEX sesiones_una_abierta_uk ON sesiones (id_usuario) WHERE fecha_cierre IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones');
    }
};
