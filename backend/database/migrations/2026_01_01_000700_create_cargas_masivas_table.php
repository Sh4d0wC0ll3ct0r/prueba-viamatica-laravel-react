<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargas_masivas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->string('nombre_archivo', 255);
            $table->char('hash_archivo', 64);
            $table->unsignedInteger('total_filas')->default(0);
            $table->unsignedInteger('creados')->default(0);
            $table->unsignedInteger('duplicados')->default(0);
            $table->unsignedInteger('errores')->default(0);
            $table->jsonb('detalle')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('hash_archivo', 'cargas_masivas_hash_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargas_masivas');
    }
};
