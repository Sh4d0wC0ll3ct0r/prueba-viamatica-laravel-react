<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->string('user_name', 20);
            $table->string('password', 255); // solo hash (bcrypt)
            $table->string('mail', 120);
            $table->boolean('session_active')->default(false);
            $table->foreignId('id_persona')->constrained('personas', 'id_persona')->restrictOnDelete();
            $table->string('status', 20)->default('ACTIVO');
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestampTz('blocked_at')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('password_changed_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            // Una persona solo puede tener una cuenta (incluso si fue eliminada logicamente).
            $table->unique('id_persona', 'usuarios_id_persona_uk');
            $table->index(['status', 'created_at'], 'usuarios_status_created_idx');
        });

        // Unicidad case-insensitive: "JPerez123" y "jperez123" son el mismo usuario.
        DB::statement('CREATE UNIQUE INDEX usuarios_user_name_uk ON usuarios (lower(user_name))');
        DB::statement('CREATE UNIQUE INDEX usuarios_mail_uk ON usuarios (lower(mail))');

        DB::statement("ALTER TABLE usuarios ADD CONSTRAINT usuarios_status_ck CHECK (status IN ('ACTIVO','BLOQUEADO','INACTIVO'))");
        DB::statement("ALTER TABLE usuarios ADD CONSTRAINT usuarios_user_name_ck CHECK (user_name ~ '^[A-Za-z0-9]{8,20}$')");

        Schema::create('rol_usuarios', function (Blueprint $table) {
            $table->foreignId('id_rol')->constrained('roles', 'id_rol')->restrictOnDelete();
            $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario')->cascadeOnDelete();
            $table->primary(['id_usuario', 'id_rol']);
            $table->index('id_rol');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_usuarios');
        Schema::dropIfExists('usuarios');
    }
};
