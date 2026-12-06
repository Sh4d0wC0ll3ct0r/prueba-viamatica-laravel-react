# Evidencias de planes de ejecucion (PostgreSQL)

> Generado con `php artisan db:evidencias` el 2026-12-06 17:07:14 UTC.
> Volumen: personas=59616, usuarios=59616, auditoria_accesos=600107 (`php artisan db:volumen`).
> Version: 17.6

## 1. Intentos fallidos de un usuario en los ultimos 30 dias (vista Bienvenida)

Indice: `auditoria_accesos_usuario_evento_fecha_idx` — `btree (id_usuario, evento, created_at)`

```sql
SELECT COUNT(*), MAX(created_at) FROM auditoria_accesos WHERE id_usuario = 34 AND evento IN ('LOGIN_FALLIDO','LOGIN_CUENTA_BLOQUEADA','LOGIN_CUENTA_INACTIVA') AND created_at >= now() - interval '30 days'
```

**Con indice** — tiempo de ejecucion: **0.019 ms**

```
Aggregate  (cost=21.35..21.36 rows=1 width=16) (actual time=0.010..0.010 rows=1 loops=1)
  Buffers: shared hit=6
  ->  Index Only Scan using auditoria_accesos_usuario_evento_fecha_idx on auditoria_accesos  (cost=0.43..21.34 rows=2 width=8) (actual time=0.007..0.008 rows=4 loops=1)
        Index Cond: ((id_usuario = 34) AND (evento = ANY ('{LOGIN_FALLIDO,LOGIN_CUENTA_BLOQUEADA,LOGIN_CUENTA_INACTIVA}'::text[])) AND (created_at >= (now() - '30 days'::interval)))
        Heap Fetches: 4
        Buffers: shared hit=6
Planning:
  Buffers: shared hit=4
Planning Time: 0.060 ms
Execution Time: 0.019 ms
```

**Sin indice** (DROP INDEX dentro de transaccion revertida) — tiempo: **35.834 ms**

```
Aggregate  (cost=14213.77..14213.78 rows=1 width=16) (actual time=31.644..35.821 rows=1 loops=1)
  Buffers: shared hit=7281
  ->  Gather  (cost=1000.00..14213.76 rows=2 width=8) (actual time=0.182..35.815 rows=4 loops=1)
        Workers Planned: 2
        Workers Launched: 2
        Buffers: shared hit=7281
        ->  Parallel Seq Scan on auditoria_accesos  (cost=0.00..13213.56 rows=1 width=8) (actual time=6.664..17.356 rows=1 loops=3)
              Filter: ((id_usuario = 34) AND ((evento)::text = ANY ('{LOGIN_FALLIDO,LOGIN_CUENTA_BLOQUEADA,LOGIN_CUENTA_INACTIVA}'::text[])) AND (created_at >= (now() - '30 days'::interval)))
              Rows Removed by Filter: 200034
              Buffers: shared hit=7281
Planning Time: 0.073 ms
Execution Time: 35.834 ms
```

## 2. Busqueda parcial por nombre completo (listado de usuarios, ILIKE %texto%)

Indice: `personas_nombre_completo_trgm_idx` — `gin ((nombres || ' ' || apellidos) gin_trgm_ops)`

```sql
SELECT u.id_usuario, u.user_name, p.nombres, p.apellidos FROM usuarios u JOIN personas p ON p.id_persona = u.id_persona WHERE (p.nombres || ' ' || p.apellidos) ILIKE '%piguave%' ORDER BY u.created_at DESC LIMIT 15
```

**Con indice** — tiempo de ejecucion: **0.888 ms**

```
Limit  (cost=810.87..810.88 rows=3 width=54) (actual time=0.874..0.875 rows=2 loops=1)
  Buffers: shared hit=185
  ->  Sort  (cost=810.87..810.88 rows=3 width=54) (actual time=0.874..0.874 rows=2 loops=1)
        Sort Key: u.created_at DESC
        Sort Method: quicksort  Memory: 25kB
        Buffers: shared hit=185
        ->  Nested Loop  (cost=774.74..810.85 rows=3 width=54) (actual time=0.869..0.871 rows=2 loops=1)
              Buffers: shared hit=185
              ->  Bitmap Heap Scan on personas p  (cost=774.45..785.92 rows=3 width=34) (actual time=0.865..0.866 rows=2 loops=1)
                    Recheck Cond: ((((nombres)::text || ' '::text) || (apellidos)::text) ~~* '%piguave%'::text)
                    Heap Blocks: exact=1
                    Buffers: shared hit=179
                    ->  Bitmap Index Scan on personas_nombre_completo_trgm_idx  (cost=0.00..774.45 rows=3 width=0) (actual time=0.858..0.858 rows=2 loops=1)
                          Index Cond: ((((nombres)::text || ' '::text) || (apellidos)::text) ~~* '%piguave%'::text)
                          Buffers: shared hit=178
              ->  Index Scan using usuarios_id_persona_uk on usuarios u  (cost=0.29..8.31 rows=1 width=36) (actual time=0.002..0.002 rows=1 loops=2)
                    Index Cond: (id_persona = p.id_persona)
                    Buffers: shared hit=6
Planning:
  Buffers: shared hit=13
Planning Time: 0.196 ms
Execution Time: 0.888 ms
```

**Sin indice** (DROP INDEX dentro de transaccion revertida) — tiempo: **17.472 ms**

```
Limit  (cost=1812.20..1812.22 rows=6 width=54) (actual time=17.457..17.457 rows=2 loops=1)
  Buffers: shared hit=725
  ->  Sort  (cost=1812.20..1812.22 rows=6 width=54) (actual time=17.456..17.457 rows=2 loops=1)
        Sort Key: u.created_at DESC
        Sort Method: quicksort  Memory: 25kB
        Buffers: shared hit=725
        ->  Nested Loop  (cost=0.29..1812.13 rows=6 width=54) (actual time=0.011..17.453 rows=2 loops=1)
              Buffers: shared hit=725
              ->  Seq Scan on personas p  (cost=0.00..1762.28 rows=6 width=34) (actual time=0.008..17.448 rows=2 loops=1)
                    Filter: ((((nombres)::text || ' '::text) || (apellidos)::text) ~~* '%piguave%'::text)
                    Rows Removed by Filter: 59614
                    Buffers: shared hit=719
              ->  Index Scan using usuarios_id_persona_uk on usuarios u  (cost=0.29..8.31 rows=1 width=36) (actual time=0.002..0.002 rows=1 loops=2)
                    Index Cond: (id_persona = p.id_persona)
                    Buffers: shared hit=6
Planning:
  Buffers: shared hit=12
Planning Time: 0.125 ms
Execution Time: 17.472 ms
```

## 3. Login por nombre de usuario (case-insensitive)

Indice: `usuarios_user_name_uk` — `unique btree (lower(user_name))`

```sql
SELECT * FROM usuarios WHERE lower(user_name) = 'perf0000123x' AND deleted_at IS NULL
```

**Con indice** — tiempo de ejecucion: **0.012 ms**

```
Index Scan using usuarios_user_name_uk on usuarios  (cost=0.29..8.31 rows=1 width=165) (actual time=0.006..0.006 rows=1 loops=1)
  Index Cond: (lower((user_name)::text) = 'perf0000123x'::text)
  Filter: (deleted_at IS NULL)
  Buffers: shared hit=3
Planning Time: 0.043 ms
Execution Time: 0.012 ms
```

**Sin indice** (DROP INDEX dentro de transaccion revertida) — tiempo: **10.975 ms**

```
Seq Scan on usuarios  (cost=0.00..2219.24 rows=298 width=165) (actual time=0.027..10.970 rows=1 loops=1)
  Filter: ((deleted_at IS NULL) AND (lower((user_name)::text) = 'perf0000123x'::text))
  Rows Removed by Filter: 59615
  Buffers: shared hit=1325
Planning Time: 0.036 ms
Execution Time: 10.975 ms
```

