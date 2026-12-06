<?php

namespace App\Console\Commands;

use App\Enums\EventoAcceso;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Genera docs/evidencias/explain.md con EXPLAIN (ANALYZE, BUFFERS) de las consultas
 * relevantes, CON y SIN el indice que las justifica. El "sin indice" se obtiene con
 * DROP INDEX dentro de una transaccion que luego se revierte (el DDL es transaccional
 * en PostgreSQL), por lo que el esquema no cambia.
 */
class EvidenciasExplain extends Command
{
    protected $signature = 'db:evidencias {--salida= : Ruta del markdown de salida}';

    protected $description = 'Ejecuta EXPLAIN ANALYZE de consultas clave con y sin sus indices';

    public function handle(): int
    {
        $idUsuario = (int) DB::table('auditoria_accesos')->whereNotNull('id_usuario')
            ->groupBy('id_usuario')->orderByRaw('count(*) desc')->limit(1)->value('id_usuario');
        $fallidos = "'".implode("','", EventoAcceso::fallidos())."'";

        $casos = [
            [
                'titulo' => 'Intentos fallidos de un usuario en los ultimos 30 dias (vista Bienvenida)',
                'indice' => 'auditoria_accesos_usuario_evento_fecha_idx',
                'definicion' => 'btree (id_usuario, evento, created_at)',
                'sql' => "SELECT COUNT(*), MAX(created_at) FROM auditoria_accesos WHERE id_usuario = {$idUsuario} AND evento IN ({$fallidos}) AND created_at >= now() - interval '30 days'",
                'drop' => ['auditoria_accesos_usuario_evento_fecha_idx', 'auditoria_accesos_fecha_evento_idx'],
            ],
            [
                'titulo' => 'Busqueda parcial por nombre completo (listado de usuarios, ILIKE %texto%)',
                'indice' => 'personas_nombre_completo_trgm_idx',
                'definicion' => "gin ((nombres || ' ' || apellidos) gin_trgm_ops)",
                'sql' => "SELECT u.id_usuario, u.user_name, p.nombres, p.apellidos FROM usuarios u JOIN personas p ON p.id_persona = u.id_persona WHERE (p.nombres || ' ' || p.apellidos) ILIKE '%piguave%' ORDER BY u.created_at DESC LIMIT 15",
                'drop' => ['personas_nombre_completo_trgm_idx'],
            ],
            [
                'titulo' => 'Login por nombre de usuario (case-insensitive)',
                'indice' => 'usuarios_user_name_uk',
                'definicion' => 'unique btree (lower(user_name))',
                'sql' => "SELECT * FROM usuarios WHERE lower(user_name) = 'perf0000123x' AND deleted_at IS NULL",
                'drop' => ['usuarios_user_name_uk'],
            ],
        ];

        $conteos = sprintf('personas=%d, usuarios=%d, auditoria_accesos=%d',
            DB::table('personas')->count(), DB::table('usuarios')->count(), DB::table('auditoria_accesos')->count());

        $md = "# Evidencias de planes de ejecucion (PostgreSQL)\n\n";
        $md .= '> Generado con `php artisan db:evidencias` el '.now()->toDateTimeString()." UTC.\n";
        $md .= "> Volumen: {$conteos} (`php artisan db:volumen`).\n";
        $md .= '> Version: '.DB::selectOne('SHOW server_version')->server_version."\n\n";

        foreach ($casos as $i => $c) {
            $con = $this->explain($c['sql']);
            $sin = $this->explainSinIndices($c['sql'], $c['drop']);
            $md .= sprintf("## %d. %s\n\nIndice: `%s` — `%s`\n\n```sql\n%s\n```\n\n", $i + 1, $c['titulo'], $c['indice'], $c['definicion'], $c['sql']);
            $md .= "**Con indice** — tiempo de ejecucion: **{$this->tiempo($con)}**\n\n```\n{$con}\n```\n\n";
            $md .= "**Sin indice** (DROP INDEX dentro de transaccion revertida) — tiempo: **{$this->tiempo($sin)}**\n\n```\n{$sin}\n```\n\n";
            $this->line(sprintf('%-75s con=%s sin=%s', $c['titulo'], $this->tiempo($con), $this->tiempo($sin)));
        }

        $salida = $this->option('salida') ?: base_path('../docs/evidencias/explain.md');
        @mkdir(dirname($salida), 0775, true);
        file_put_contents($salida, $md);
        $this->info("Evidencias escritas en {$salida}");

        return self::SUCCESS;
    }

    private function explain(string $sql): string
    {
        // Se ejecuta dos veces y se reporta la segunda (cache caliente, medicion estable).
        DB::select('EXPLAIN (ANALYZE) '.$sql);

        return collect(DB::select('EXPLAIN (ANALYZE, BUFFERS) '.$sql))->pluck('QUERY PLAN')->implode("\n");
    }

    private function explainSinIndices(string $sql, array $indices): string
    {
        DB::beginTransaction();
        try {
            foreach ($indices as $indice) {
                DB::statement("DROP INDEX {$indice}");
            }

            return $this->explain($sql);
        } finally {
            DB::rollBack();
        }
    }

    private function tiempo(string $plan): string
    {
        return preg_match('/Execution Time: ([\d.]+ ms)/', $plan, $m) ? $m[1] : 'n/d';
    }
}
