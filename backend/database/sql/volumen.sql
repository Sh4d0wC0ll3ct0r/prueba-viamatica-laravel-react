-- Datos sinteticos de volumen para medir planes de ejecucion (NO usar en produccion).
-- Ejecutado por: php artisan db:volumen  (el placeholder :hash lo reemplaza el comando)

-- ~60.000 personas con identificacion pseudoaleatoria valida (sin 4 digitos iguales seguidos)
INSERT INTO personas (nombres, apellidos, identificacion, fecha_nacimiento, created_at, updated_at)
SELECT (ARRAY['Juan','María','Luis','Ana','Carlos','Rosa','Pedro','Lucía','José','Carmen'])[1 + g % 10]
         || ' ' || (ARRAY['Alberto','Fernanda','Miguel','Isabel','Andrés','Elena','Pablo','Sofía','David','Paula'])[1 + (g / 10) % 10],
       (ARRAY['Vera','Mora','Zambrano','Cedeño','Macías','Loor','Alava','Moreira','Castro','Ruiz','Paz','Ríos','Mendoza','Bravo','Quiroz','Intriago','Delgado','Pincay','Solórzano','Chávez'])[1 + g % 20]
         || ' ' || (ARRAY['López','García','Vélez','Muñoz','Reyes','Ortiz','Navarrete','Toala','Ponce','Zambrano'])[1 + (g / 20) % 10],
       ident,
       DATE '1950-01-01' + (g % 18000),
       now() - make_interval(days => g % 720),
       now()
  FROM (SELECT g, '3' || lpad(((g::bigint * 7919) % 900000000 + 100000000)::text, 9, '0') AS ident
          FROM generate_series(1, 60000) AS g) s
 WHERE ident !~ '([0-9])\1{3}'
ON CONFLICT (identificacion) DO NOTHING;

-- Una cuenta por cada persona sin cuenta
INSERT INTO usuarios (user_name, password, mail, id_persona, status, created_at, updated_at)
SELECT 'Perf' || lpad(p.id_persona::text, 7, '0') || 'X',
       :hash,
       'perf' || p.id_persona || '@mail.com',
       p.id_persona,
       CASE WHEN p.id_persona % 25 = 0 THEN 'BLOQUEADO' WHEN p.id_persona % 17 = 0 THEN 'INACTIVO' ELSE 'ACTIVO' END,
       p.created_at, now()
  FROM personas p
 WHERE NOT EXISTS (SELECT 1 FROM usuarios u WHERE u.id_persona = p.id_persona);

INSERT INTO rol_usuarios (id_rol, id_usuario)
SELECT r.id_rol, u.id_usuario
  FROM usuarios u CROSS JOIN roles r
 WHERE r.rol_name = 'Usuario'
   AND NOT EXISTS (SELECT 1 FROM rol_usuarios ru WHERE ru.id_usuario = u.id_usuario);

-- 600.000 eventos de auditoria de accesos en los ultimos 90 dias
WITH ids AS (SELECT array_agg(id_usuario ORDER BY id_usuario) AS a, count(*)::int AS n FROM usuarios)
INSERT INTO auditoria_accesos (id_usuario, identificador, evento, resultado, ip, created_at)
SELECT ids.a[1 + (g * 31) % ids.n],
       'perf',
       (ARRAY['LOGIN_EXITOSO','LOGOUT','LOGIN_FALLIDO','LOGIN_EXITOSO','LOGIN_SESION_ACTIVA'])[1 + g % 5],
       CASE WHEN g % 5 IN (0, 1, 3) THEN 'EXITO' ELSE 'FALLO' END,
       '10.0.0.1',
       now() - make_interval(secs => (g % (90 * 86400)))
  FROM generate_series(1, 600000) AS g, ids;

ANALYZE;
