<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * fn_generar_mail: devuelve un correo unico a partir de una base ya normalizada
         * (p. ej. "jpiguavel") y un dominio. Si la base esta libre la devuelve tal cual;
         * en caso contrario agrega el siguiente sufijo numerico (jpiguavel1, jpiguavel2...).
         *
         * Concurrencia: pg_advisory_xact_lock serializa a quienes generan la MISMA base
         * hasta que su transaccion termina (commit/rollback). Como el INSERT del usuario
         * ocurre en la misma transaccion, el segundo llamador ve el correo ya confirmado.
         * El indice unico usuarios_mail_uk es la ultima linea de defensa.
         */
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_generar_mail(p_base VARCHAR, p_dominio VARCHAR)
            RETURNS VARCHAR
            LANGUAGE plpgsql
            VOLATILE
            AS $$
            DECLARE
                v_dominio VARCHAR := lower(p_dominio);
                v_max     INTEGER;
            BEGIN
                IF p_base IS NULL OR p_base !~ '^[a-z]{1,100}$' THEN
                    RAISE EXCEPTION 'Base de correo invalida: %', p_base USING ERRCODE = '22023';
                END IF;

                PERFORM pg_advisory_xact_lock(hashtext('fn_generar_mail:' || p_base));

                IF NOT EXISTS (SELECT 1 FROM usuarios WHERE lower(mail) = p_base || '@' || v_dominio) THEN
                    RETURN p_base || '@' || v_dominio;
                END IF;

                SELECT COALESCE(MAX(NULLIF(substr(split_part(lower(mail), '@', 1), length(p_base) + 1), '')::INTEGER), 0)
                  INTO v_max
                  FROM usuarios
                 WHERE lower(mail) LIKE p_base || '%'
                   AND split_part(lower(mail), '@', 2) = v_dominio
                   AND split_part(lower(mail), '@', 1) ~ ('^' || p_base || '[0-9]*$');

                RETURN p_base || (v_max + 1)::TEXT || '@' || v_dominio;
            END;
            $$;
        SQL);

        // Busqueda parcial (ILIKE '%texto%') sobre nombres, correo y usuario.
        // Un B-tree no sirve para comodines al inicio; GIN + trigramas si.
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement("CREATE INDEX personas_nombre_completo_trgm_idx ON personas USING gin ((nombres || ' ' || apellidos) gin_trgm_ops)");
        DB::statement('CREATE INDEX usuarios_mail_trgm_idx ON usuarios USING gin (mail gin_trgm_ops)');
        DB::statement('CREATE INDEX usuarios_user_name_trgm_idx ON usuarios USING gin (user_name gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS usuarios_user_name_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS usuarios_mail_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS personas_nombre_completo_trgm_idx');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_generar_mail(VARCHAR, VARCHAR)');
    }
};
