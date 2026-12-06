-- Funcion almacenada: generacion de correo unico con control de concurrencia.
-- Fuente de verdad: database/migrations/2026_01_01_000800_create_funciones_e_indices_busqueda.php
--
-- Uso (dentro de la transaccion que inserta el usuario):
--   BEGIN;
--   SELECT fn_generar_mail('jpiguavel', 'mail.com');   -- -> jpiguavel@mail.com | jpiguavel1@mail.com ...
--   INSERT INTO usuarios (...) VALUES (..., <correo>, ...);
--   COMMIT;  -- libera el advisory lock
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

    -- Serializa solo a quienes generan la MISMA base, hasta el fin de la transaccion.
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
