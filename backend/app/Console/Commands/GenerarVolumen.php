<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Carga datos sinteticos de volumen (database/sql/volumen.sql) para medir planes. */
class GenerarVolumen extends Command
{
    protected $signature = 'db:volumen {--force : Ejecutar sin confirmacion}';

    protected $description = 'Inserta ~60k usuarios y ~600k eventos de auditoria sinteticos (solo entornos de prueba)';

    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('No permitido en produccion.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('Se insertaran datos masivos en '.DB::getDatabaseName().'. ¿Continuar?')) {
            return self::SUCCESS;
        }

        $sql = file_get_contents(database_path('sql/volumen.sql'));
        // Unico valor externo: se inyecta como literal escapado por PDO (quote), no concatenado crudo.
        $sql = str_replace(':hash', DB::getPdo()->quote(Hash::make('Demo#2026')), $sql);

        $inicio = microtime(true);
        DB::unprepared($sql);
        $this->info(sprintf('Volumen generado en %.1f s. usuarios=%d auditoria_accesos=%d',
            microtime(true) - $inicio, DB::table('usuarios')->count(), DB::table('auditoria_accesos')->count()));

        return self::SUCCESS;
    }
}
