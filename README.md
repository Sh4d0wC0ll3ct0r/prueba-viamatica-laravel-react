# Sistema de Gestión de Usuarios — Laravel 13 + React 19 + PostgreSQL 17

API REST y aplicación web para autenticación, autorización, auditoría y administración de usuarios:
sesión única por usuario, bloqueo por intentos fallidos, recuperación de contraseña con token de un
solo uso, permisos por rol y propietario, menú dinámico desde la base de datos, carga masiva CSV/XLSX
y dashboard con indicadores calculados en el servidor.

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.3+ (probado con 8.4), Laravel 13, PhpSpreadsheet |
| Base de datos | PostgreSQL 15+ (probado con 17.6), extensión `pg_trgm` |
| Frontend | React 19, Vite 8, React Router 7, TanStack Query 5, Axios, CSS propio |
| Pruebas | PHPUnit 12 (integración con PostgreSQL real + procesos concurrentes), Vitest + Testing Library |

---

## Contenido

1. [Inicio rápido (Linux)](#1-inicio-rápido-linux)
2. [Credenciales de prueba](#2-credenciales-de-prueba)
3. [Pruebas automatizadas y evidencias](#3-pruebas-automatizadas-y-evidencias)
4. [Arquitectura](#4-arquitectura)
5. [API REST](#5-api-rest)
6. [Decisiones técnicas](#6-decisiones-técnicas)
7. [Base de datos: modelo, índices y portabilidad](#7-base-de-datos-modelo-índices-y-portabilidad)
8. [Carga masiva: estrategia de persistencia](#8-carga-masiva-estrategia-de-persistencia)
9. [Operación en Linux: permisos, cron y logs](#9-operación-en-linux-permisos-cron-y-logs)
10. [Riesgos, limitaciones y pendientes](#10-riesgos-limitaciones-y-pendientes)

---

## 1. Inicio rápido (Linux)

Probado en Ubuntu 24.04 / Debian 12. Ajuste los nombres de paquete a su distribución.

### 1.1 Dependencias del sistema

```bash
sudo apt update
sudo apt install -y php8.3-cli php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-zip \
                    php8.3-gd php8.3-intl php8.3-curl php8.3-bcmath unzip git curl \
                    postgresql postgresql-contrib
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node.js 20+ (via nvm o el repositorio de NodeSource)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
```

### 1.2 Base de datos

```bash
sudo -u postgres psql <<'SQL'
CREATE USER gestion WITH PASSWORD 'cambie-esta-clave';
CREATE DATABASE gestion_usuarios      OWNER gestion;
CREATE DATABASE gestion_usuarios_test OWNER gestion;   -- solo para las pruebas
SQL
```

`pg_trgm` es una extensión "trusted" desde PostgreSQL 13: el dueño de la base puede crearla desde la
migración. Si su instalación no la incluye, instale `postgresql-contrib`.

### 1.3 Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Edite .env: DB_USERNAME=gestion, DB_PASSWORD=..., FRONTEND_URL=http://localhost:5173
php artisan migrate --seed          # esquema + función almacenada + roles/menú + datos demo
php artisan serve --port=8000       # http://localhost:8000/api/v1
```

### 1.4 Frontend

```bash
cd frontend
npm ci
cp .env.example .env                # VITE_API_URL=http://localhost:8000/api/v1
npm run dev                         # http://localhost:5173
# Producción: npm run build  -> artefactos estáticos en frontend/dist
```

### 1.5 Restaurar sin artisan (opcional)

`backend/database/sql/` contiene los scripts exportados de la base real:

| Archivo | Contenido |
|---|---|
| `schema.sql` | Esquema completo (tablas, restricciones, índices, función) — `pg_dump --schema-only` |
| `funciones.sql` | La función almacenada `fn_generar_mail` comentada |
| `datos_prueba.sql` | Roles, menú, personas y usuarios demo (`pg_dump --data-only --inserts`) |
| `volumen.sql` | Generador de ~60k usuarios y ~600k eventos para medir planes de ejecución |

```bash
psql -U gestion -d gestion_usuarios -f backend/database/sql/schema.sql
psql -U gestion -d gestion_usuarios -f backend/database/sql/datos_prueba.sql
```

---

## 2. Credenciales de prueba

Solo para entorno local (las crea `UsuariosDemoSeeder`). No son secretos reales.

| Usuario | Correo generado | Contraseña | Rol | Estado |
|---|---|---|---|---|
| `Admin2026` | `jpiguavel@mail.com` | `Admin#2026` | Administrador | Activo |
| `Soporte2026` | `mzambranov@mail.com` | `Soporte#2026` | Administrador | Activo |
| `Usuario2026` | `jpiguavel1@mail.com` | `Usuario#2026` | Usuario | Activo |
| `Bloqueado2026` | `cmendozar@mail.com` | `Bloqueado#2026` | Usuario | **Bloqueado** |
| `Demo0001X` … `Demo0040X` | generados | `Demo#2026` | Usuario | 4 inactivos |

Observe `jpiguavel@mail.com` → `jpiguavel1@mail.com`: colisión resuelta con sufijo incremental
(Juan Alberto Piguave Loor y José Andrés Piguave López).

Para crear administradores adicionales (no se exponen por la API):

```bash
php artisan usuarios:crear-admin NuevoAdmin1 --nombres="Ana" --apellidos="Vera Paz" \
    --identificacion=0923456789 --nacimiento=1990-01-01      # pide la contraseña oculta
```

**Recuperación de contraseña en local:** `MAIL_MAILER=log`, por lo que el correo con el enlace queda
en `backend/storage/logs/laravel.log` (`grep -A3 restablecer backend/storage/logs/laravel.log`).

---

## 3. Pruebas automatizadas y evidencias

```bash
cd backend  && php artisan test                 # 81 pruebas / 311 aserciones (usa gestion_usuarios_test)
cd backend  && php artisan test --group=concurrencia   # solo concurrencia real (procesos paralelos)
cd frontend && npm test && npm run lint && npm run build
```

| Suite | Qué cubre |
|---|---|
| `Unit/ReglasValidacionTest` | UserName, Password, Identificación (casos límite) |
| `Unit/GeneradorCorreoTest` | Ejemplo del enunciado, tildes/ñ, apellidos compuestos |
| `Feature/LoginTest` | Login por usuario/correo, token solo como hash, anti-enumeración, sesión única (409), índice parcial, expiración por inactividad/absoluta, rate limit |
| `Feature/BloqueoTest` | Bloqueo al 3.er intento, 423 con clave correcta, reinicio del contador, desbloqueo por admin |
| `Feature/PermisosTest` | Propietario vs admin, campos prohibidos (422), admin no modifica a otro admin, revocación, menú por rol |
| `Feature/UsuariosTest` | Duplicidad (identificación, usuario case-insensitive, persona con cuenta), sufijos de correo, CHECK en BD, función almacenada, filtros/orden/paginación, **ausencia de N+1** |
| `Feature/RecuperacionTest` | Respuesta idéntica exista o no la cuenta, token de un solo uso, expiración, invalidación del anterior |
| `Feature/CargaMasivaTest` | CSV con errores por fila, reproceso idempotente, XLSX con cero inicial perdido y fecha serial |
| `Feature/ConcurrenciaTest` | **6 procesos PHP simultáneos**: correos únicos y exactamente 1 sesión ante logins simultáneos |
| `Feature/DashboardTest` | Indicadores calculados en servidor |

Evidencias en [`docs/evidencias/`](docs/evidencias/):

- [`pruebas.md`](docs/evidencias/pruebas.md) — salida completa de PHPUnit (testdox) y Vitest.
- [`explain.md`](docs/evidencias/explain.md) — `EXPLAIN (ANALYZE, BUFFERS)` con y sin índices sobre ~60k usuarios / ~600k eventos.
- [`capturas/`](docs/evidencias/capturas/) — pantallas reales obtenidas con un recorrido E2E en Chrome headless.
- [`seguridad/`](docs/evidencias/seguridad/) — informe de pruebas de penetración automatizadas sobre el entorno local (versión redactada), con el estado de cada hallazgo; el único defecto de código encontrado está corregido y cubierto por una prueba.

Regenerar las evidencias de rendimiento (en una base aparte, tarda unos minutos):

```bash
createdb -U gestion gestion_usuarios_perf
DB_DATABASE=gestion_usuarios_perf php artisan migrate --seed --force
DB_DATABASE=gestion_usuarios_perf php artisan db:volumen --force
DB_DATABASE=gestion_usuarios_perf php artisan db:evidencias
```

---

## 4. Arquitectura

### 4.1 Estructura

```
backend/
  app/
    Http/
      Controllers/Api/   # Capa HTTP: traduce request <-> servicio, sin lógica de negocio
      Requests/          # Validación centralizada (FormRequest) + authorize() vía policies
      Resources/         # Contrato JSON de salida (nunca expone password/hashes)
      Middleware/        # ForzarJson, RequiereRol
    Policies/            # Autorización por rol + propietario (UsuarioPolicy, PersonaPolicy)
    Services/            # Lógica de negocio (casos de uso)
      Auth/              # GestorSesiones, ServicioAutenticacion, ServicioRecuperacion
      Importacion/       # LectorHojaCalculo, ImportadorUsuarios
      ServicioUsuarios, ServicioPersonas, ServicioMenu, ServicioIndicadores, GeneradorCorreo, Auditor
    Models/              # Persistencia (Eloquent): Persona, Usuario, Rol, RolOpcion, Sesion, ...
    Rules/               # Reglas de validación reutilizables (API, carga masiva, consola)
    Enums/ Exceptions/   # Estados, eventos y excepciones de dominio con código HTTP
  database/migrations    # Esquema, restricciones, índices, función almacenada
  database/sql           # Scripts SQL exportados
  tests/                 # Unit, Feature (PostgreSQL real) y Concurrencia (workers)
frontend/src/
  api/        # axios + interceptores, endpoints
  auth/       # AuthProvider, useAuth, rutas protegidas
  components/ # ui/ reutilizables (FormField, Modal, Pagination, ...) y layout/
  pages/      # Login, Recuperar, Restablecer, Bienvenida, Usuarios, Carga masiva, Dashboard
  hooks/ utils/ styles/ test/
docs/evidencias/  # EXPLAIN, salida de pruebas, capturas
```

### 4.2 Patrón: MVC + capa de servicios

Se eligió **MVC con capa de servicios** en lugar de DDD completo: el dominio es acotado (usuarios,
sesiones, auditoría) y DDD con repositorios/agregados duplicaría Eloquent sin beneficio. La separación
exigida se cumple así:

| Responsabilidad | Dónde |
|---|---|
| HTTP (rutas, status, serialización) | `routes/api.php`, Controllers, Resources, `bootstrap/app.php` |
| Validación | FormRequests + `App\Rules` |
| Autorización | Policies (+ middleware `rol:` para bloques solo-admin) |
| Lógica de negocio y transacciones | `App\Services\*` |
| Persistencia | Modelos Eloquent, migraciones, función PL/pgSQL |

### 4.3 Flujo de una petición (ej. `PATCH /api/v1/usuarios/15`)

1. `ForzarJson` → `auth:api` (guard `sesion-token`: `GestorSesiones::resolver` hashea el Bearer,
   busca la sesión, verifica inactividad/expiración/estado y renueva `ultima_actividad`) → `throttle:api`.
2. Route model binding carga `Usuario` 15 (404 JSON si no existe).
3. `ActualizarUsuarioRequest::authorize()` → `UsuarioPolicy::update` (403 si no es propio ni admin sobre común).
4. `rules()` decide los campos permitidos según el actor (`prohibited` → 422).
5. `ServicioUsuarios::actualizar` abre transacción con `SELECT … FOR UPDATE`, aplica cambios, audita
   el diff (sin secretos) y revoca sesiones si cambió la clave o el estado.
6. `UsuarioResource` serializa, incluyendo `permisos` calculados por la policy para el frontend.

### 4.4 Contrato de la API

- Éxito: `{ "data": … }` (+ `links`/`meta` en listados paginados de Laravel).
- Error (siempre): `{ "message": string, "code": string, "errors"?: { campo: [msg] } }`.

| HTTP | `code` | Caso |
|---|---|---|
| 401 | `INVALID_CREDENTIALS` | Usuario inexistente o clave incorrecta (mismo mensaje) |
| 401 | `UNAUTHENTICATED` / `SESSION_EXPIRED` / `SESSION_REVOKED` | Token ausente/inválido, sesión vencida o revocada |
| 403 | `FORBIDDEN` / `ACCOUNT_INACTIVE` | Sin permiso / cuenta inactiva |
| 404 | `NOT_FOUND` | Recurso o ruta inexistente |
| 409 | `SESSION_ALREADY_ACTIVE` / `CONFLICT` / `BUSINESS_RULE` | Sesión única, violación de unicidad en carrera, regla de negocio |
| 422 | `VALIDATION_ERROR` / `INVALID_RESET_TOKEN` | Validación / token de recuperación inválido |
| 423 | `ACCOUNT_LOCKED` | Cuenta bloqueada (solo si la clave es correcta) |
| 429 | `TOO_MANY_REQUESTS` | Rate limit |

### 4.5 Frontend

- **Estado del servidor** con TanStack Query (caché, `keepPreviousData` en la paginación, invalidación
  tras mutaciones); **estado de sesión** en `AuthProvider` (Context).
- **Rutas protegidas**: `ProtectedRoute` (sesión) + `RequireMenuOption` (la ruta debe estar en el menú
  que devuelve la BD para el rol). Es UX: el servidor vuelve a autorizar todo.
- **Sesiones expiradas**: el interceptor de axios detecta 401 con `SESSION_EXPIRED/REVOKED`, limpia el
  token y el login muestra el motivo. Además hay un temporizador de inactividad en el cliente
  alineado con `AUTH_SESSION_IDLE_MINUTES`.
- **Accesibilidad**: HTML semántico, `label`/`aria-describedby`/`aria-invalid` en campos, `role=alert`,
  `<dialog>` nativo, *skip link*, foco visible, estados con icono + texto, tabla de datos alternativa
  al gráfico, modo oscuro y diseño móvil (tablas → tarjetas).

---

## 5. API REST

Prefijo: `/api/v1`. Autenticación: `Authorization: Bearer <token>`.

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/auth/login` | público, 10/min | `{login, password}` → token (login = correo o usuario) |
| POST | `/auth/recuperar` | público, 5/min | `{email}` → 202 siempre |
| POST | `/auth/restablecer` | público, 5/min | `{email, token, password, password_confirmation}` |
| POST | `/auth/logout` | autenticado | Cierra la sesión actual |
| GET | `/auth/me` | autenticado | Usuario actual + expiración |
| GET | `/menu` | autenticado | Opciones de menú según rol (BD) |
| GET | `/bienvenida` | autenticado | Datos, última sesión, intentos fallidos |
| GET | `/usuarios` | autenticado | `buscar, status, rol, orden (±campo), por_pagina, page, eliminados` (común: solo se ve a sí mismo) |
| POST | `/usuarios` | admin | Alta (persona anidada o `id_persona`); correo autogenerado |
| GET/PATCH | `/usuarios/{id}` | propio o admin→común | Ver / editar campos permitidos |
| DELETE | `/usuarios/{id}` | admin→común | Eliminación lógica + revocación de sesiones |
| POST | `/usuarios/{id}/restaurar` | admin→común | Restaura eliminado lógico |
| POST | `/usuarios/{id}/desbloquear` | admin→común | Desbloquea y reinicia intentos |
| POST | `/usuarios/{id}/revocar-sesiones` | admin→común | Revoca sesiones abiertas |
| CRUD | `/personas` | admin | CRUD de personas (`sin_usuario=1` para personas sin cuenta) |
| GET | `/dashboard?dias=7\|14\|30` | admin | Indicadores |
| GET/POST | `/cargas-masivas` | admin | Historial / subir `archivo` (.csv/.xlsx, ≤5 MB) |
| GET | `/cargas-masivas/plantilla` | admin | Plantilla CSV |

Ejemplo:

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/v1/auth/login -H 'Content-Type: application/json' \
  -d '{"login":"Admin2026","password":"Admin#2026"}' | jq -r .data.token)
curl -s "localhost:8000/api/v1/usuarios?buscar=piguave&orden=apellidos" -H "Authorization: Bearer $TOKEN" | jq
curl -s -X POST localhost:8000/api/v1/auth/logout -H "Authorization: Bearer $TOKEN"
```

---

## 6. Decisiones técnicas

| Decisión | Motivo | Trade-off |
|---|---|---|
| **Guard propio con token opaco** (tabla `sesiones`) en vez de Sanctum/JWT | La tabla del modelo de referencia *es* la sesión: expiración, revocación, auditoría y unicidad viven en un solo lugar. Solo se guarda SHA-256 del token. | Una consulta por petición (indexada por `token_hash` único). JWT evitaría la consulta pero no permite revocar ni garantizar sesión única sin estado. |
| **Sesión única: se rechaza el segundo login (409)** | Requisito "devolver un mensaje adecuado". No se expulsa silenciosamente a quien ya estaba dentro. | Si el usuario pierde el token debe esperar la expiración por inactividad (30 min) o pedir a un admin que revoque. |
| **Doble garantía de sesión única**: `SELECT … FOR UPDATE` + índice único parcial `sesiones(id_usuario) WHERE fecha_cierre IS NULL` | El bloqueo serializa logins del mismo usuario; el índice lo garantiza aunque falle la lógica. | Logins del *mismo* usuario se serializan (deseable). |
| **Correo vía función PL/pgSQL con `pg_advisory_xact_lock`** + índice único `lower(mail)` + reintento | Serializa solo a quienes compiten por la misma base de correo, hasta el commit del INSERT. | Lógica en BD (menos portable; ver §7.3). |
| **Bloqueo sin revelar estado**: el 3.er fallo responde el mismo 401; el 423 solo se muestra con la clave correcta | Evita enumeración y no confirma a un atacante que la cuenta existe/está bloqueada. | El usuario legítimo descubre el bloqueo al ingresar la clave correcta. |
| **Hash ficticio + `Hash::check` siempre** | Igualar tiempos entre usuario inexistente y clave incorrecta. | Coste de bcrypt en todos los intentos (mitigado con rate limit). |
| **Recuperación**: token aleatorio de 64 caracteres, SHA-256 en BD, consumo con `UPDATE … WHERE usado_en IS NULL`, envío con `defer()` | Un solo uso atómico, vigencia limitada, respuesta 202 idéntica y sin diferencia de tiempos por el envío. | No desbloquea la cuenta (decisión: el desbloqueo es del administrador). |
| **Admins se crean fuera de banda** (`usuarios:crear-admin`) | La API solo crea usuarios comunes: reduce escalamiento de privilegios. | Requiere acceso a servidor para crear admins. |
| **`Model::shouldBeStrict()` fuera de producción** | Cualquier lazy loading (N+1) lanza excepción en desarrollo y pruebas. | — |
| **Token en `localStorage`** | Con sesión única, perder el token al cerrar la pestaña bloquearía al usuario 30 min. | Expuesto ante XSS; mitigado con expiración corta, revocación, React (escapado por defecto). En producción: cookie `HttpOnly; Secure; SameSite=Strict` + CSRF. |
| **PostgreSQL** | Índices parciales y funcionales, `pg_trgm`, DDL transaccional (evidencias), `FILTER`, PL/pgSQL. | Ver portabilidad. |

### Validaciones de negocio (servidor y cliente)

| Campo | Regla | Implementación |
|---|---|---|
| UserName | 8–20 alfanuméricos, ≥1 mayúscula y ≥1 número, único (case-insensitive) | `UserNameRule`, `UserNameDisponible`, índice `lower(user_name)`, CHECK |
| Password | ≥8, ≥1 mayúscula, ≥1 especial, sin espacios (máx. 64 por bcrypt); solo hash | `PasswordRule`, cast `hashed` (bcrypt) |
| Identificación | 10 dígitos, sin 4 dígitos iguales consecutivos, única | `IdentificacionRule`, CHECK `!~ '([0-9])\1{3}'`, UNIQUE |
| Una cuenta por persona | — | UNIQUE `usuarios.id_persona` (incluye eliminados) |

---

## 7. Base de datos: modelo, índices y portabilidad

### 7.1 Modelo

Se respeta el modelo de referencia (`personas`, `usuarios`, `roles`, `rol_usuarios`, `rol_opciones`,
`rol_rol_opciones`, `sesiones`) y se agrega lo necesario:

| Tabla | Propósito |
|---|---|
| `sesiones` | + `token_hash`, `ultima_actividad`, `expira_en`, `motivo_cierre`, `ip`, `intentos_fallidos_previos` |
| `usuarios` | + `failed_attempts`, `blocked_at`, `last_login_at`, `password_changed_at`, `deleted_at` |
| `auditoria_accesos` | Logins, cierres, fallos, bloqueos, expiraciones (fecha + resultado) |
| `auditoria` | Acciones administrativas y cambios de estado (diff JSONB, secretos redactados) |
| `tokens_recuperacion` | Tokens de un solo uso (hash, vigencia, uso) |
| `cargas_masivas` | Registro de cada importación (hash del archivo, totales, detalle) |

Integridad: claves foráneas, `CHECK` de estado/identificación/user_name/motivo, unicidades
funcionales, **eliminación lógica** (`deleted_at`) en personas y usuarios, transacciones en todos los
casos de uso que tocan varias filas, y **consultas parametrizadas** (Eloquent/bindings; los nombres de
columna de ordenamiento salen de una lista blanca).

### 7.2 Índices justificados (ver [`docs/evidencias/explain.md`](docs/evidencias/explain.md))

| Índice | Consulta | Sin índice → con índice |
|---|---|---|
| `auditoria_accesos (id_usuario, evento, created_at)` | Intentos fallidos de un usuario en 30 días (Bienvenida) | Parallel Seq Scan 600k filas, ~36 ms → Index Only Scan, ~0.02 ms |
| GIN `pg_trgm` sobre `nombres \|\| ' ' \|\| apellidos` | Búsqueda `ILIKE '%texto%'` del listado | ~17 ms → ~0.9 ms (Bitmap Index Scan) |
| UNIQUE `lower(user_name)` | Login por usuario (case-insensitive) | ~11 ms → ~0.01 ms |
| UNIQUE parcial `sesiones(id_usuario) WHERE fecha_cierre IS NULL` | Garantía de sesión única | (restricción) |

Los planes "sin índice" se obtienen con `DROP INDEX` dentro de una transacción que se revierte
(el DDL es transaccional en PostgreSQL), así que el esquema no cambia.

**Paginación, filtros y orden en el servidor**: `ServicioUsuarios::listar` (lista blanca de columnas,
desempate por PK para paginación estable). **Sin N+1**: `with(['persona','roles'])` y verificado por
`UsuariosTest::test_listado_sin_consultas_n_mas_1` (mismo número de consultas con 3 y con 33 filas).

### 7.3 Portabilidad a MySQL 8 / SQL Server

| Característica (PostgreSQL) | MySQL 8 | SQL Server |
|---|---|---|
| Índice único parcial `WHERE fecha_cierre IS NULL` | No existe: columna generada `abierta = IF(fecha_cierre IS NULL, id_usuario, NULL)` con UNIQUE (los NULL no colisionan) | Índice filtrado: `CREATE UNIQUE INDEX … WHERE fecha_cierre IS NULL` |
| Índice funcional `lower(user_name)` | Índice funcional `((lower(user_name)))` (8.0.13+) o collation `_ci` | Columna calculada persistida + índice, o collation `CI_AS` (por defecto) |
| `pg_advisory_xact_lock` | `GET_LOCK(name, timeout)` / `RELEASE_LOCK` (sesión, no transacción: liberar explícitamente) | `sp_getapplock @LockOwner='Transaction'` |
| Función PL/pgSQL `fn_generar_mail` | `CREATE FUNCTION … DETERMINISTIC`/procedimiento con `DECLARE`, `REGEXP_LIKE` | T-SQL `CREATE FUNCTION`/`PROCEDURE` (las funciones no pueden tomar locks → usar procedimiento) |
| `CHECK (x ~ 'regex')` | `CHECK (REGEXP_LIKE(x, '…'))` (8.0.16+; sin backreferences → validar 4 iguales en trigger/app) | Sin regex nativo: `LIKE '[0-9]…'` + función CLR o validación en app/trigger |
| `ILIKE` + `pg_trgm` | `LIKE` con collation `_ci`; FULLTEXT `ngram` para búsqueda parcial | `LIKE` (CI por collation); Full-Text Search |
| `COUNT(*) FILTER (WHERE …)` | `SUM(CASE WHEN … THEN 1 ELSE 0 END)` | Igual que MySQL |
| `generate_series` (serie diaria) | CTE recursiva | CTE recursiva o tabla calendario |
| `jsonb` | `JSON` | `NVARCHAR(MAX)` + `ISJSON` |
| `timestamptz` | `TIMESTAMP` (UTC por convención) | `DATETIMEOFFSET` |
| `boolean` | `TINYINT(1)` | `BIT` |
| `bigserial`/identity | `AUTO_INCREMENT` | `IDENTITY(1,1)` |
| DDL transaccional | No (commit implícito) | Sí |

Laravel abstrae la mayor parte (Schema Builder, Eloquent, bindings). Las sentencias específicas están
aisladas en migraciones (`DB::statement`) y en `ServicioIndicadores`; migrar implica reescribir esas
piezas y la función según la tabla anterior.

---

## 8. Carga masiva: estrategia de persistencia

`ImportadorUsuarios` (solo administradores, solo crea usuarios comunes):

1. **Lectura** (`LectorHojaCalculo`, PhpSpreadsheet): CSV (`,` o `;`, detección de codificación/BOM) o
   XLSX. Encabezados normalizados con alias (`cédula`, `usuario`, `contraseña`…). Corrige el cero
   inicial que Excel elimina en identificaciones numéricas y convierte fechas seriales de Excel.
   Límites: 5 MB y 5 000 filas.
2. **Pre-carga sin N+1**: 2 consultas en bloque (de 1 000 parámetros) para identificaciones y
   usuarios existentes.
3. **Validación por fila** con las mismas reglas de la API + duplicados dentro del archivo.
4. **Persistencia fila a fila**, cada una en su propia transacción vía `ServicioUsuarios::crear`
   (mismo generador de correo con lock): un error no revierte las demás.
5. **Idempotencia**: la identificación es la clave natural; si ya tiene cuenta, la fila se marca
   `DUPLICADO` y se omite. Reprocesar el mismo archivo no crea registros.
6. **Trazabilidad**: `cargas_masivas` guarda SHA-256 del archivo, totales y el detalle por fila;
   se audita `CARGA_MASIVA`.
7. **Contraseñas**: la columna es opcional. Sin contraseña, la cuenta recibe un hash de un secreto
   aleatorio descartado (inutilizable) y el usuario la define con "¿Olvidó su contraseña?"; así no
   circulan claves en archivos y se evita un bcrypt por fila.

Ejemplo listo para probar: [`docs/ejemplos/usuarios_ejemplo.csv`](docs/ejemplos/usuarios_ejemplo.csv)
(incluye filas válidas, duplicadas y con errores).

---

## 9. Operación en Linux: permisos, cron y logs

### Permisos (despliegue con Nginx + PHP-FPM, usuario `www-data`)

```bash
sudo chown -R $USER:www-data backend
sudo find backend -type f -exec chmod 644 {} \;
sudo find backend -type d -exec chmod 755 {} \;
sudo chgrp -R www-data backend/storage backend/bootstrap/cache
sudo chmod -R ug+rwx backend/storage backend/bootstrap/cache
chmod 600 backend/.env            # solo el dueño lee secretos
php artisan config:cache && php artisan route:cache   # en producción
```

### Tareas programadas

`sesiones:cerrar-vencidas` cierra sesiones vencidas cada minuto (las vencidas también se cierran al
usarlas o en el siguiente login, así que el cron mejora la exactitud del dashboard):

```bash
crontab -e -u www-data
* * * * * cd /var/www/gestion/backend && php artisan schedule:run >> /dev/null 2>&1
```

### Diagnóstico

```bash
tail -f backend/storage/logs/laravel.log          # errores de la aplicación (sin secretos: dontFlash)
php artisan pail                                   # logs en vivo con filtros (dev)
php artisan route:list --path=api                  # rutas registradas
php artisan migrate:status                         # estado de migraciones
sudo journalctl -u php8.3-fpm -f                   # PHP-FPM
sudo tail -f /var/log/nginx/error.log
sudo tail -f /var/log/postgresql/postgresql-*-main.log
psql -d gestion_usuarios -c "SELECT pid, state, wait_event_type, query FROM pg_stat_activity WHERE datname = current_database();"
psql -d gestion_usuarios -c "SELECT evento, resultado, count(*) FROM auditoria_accesos WHERE created_at > now() - interval '1 day' GROUP BY 1,2;"
```

---

## 10. Riesgos, limitaciones y pendientes

**Riesgos identificados y mitigación**

| Riesgo | Mitigación actual | Pendiente para producción |
|---|---|---|
| Robo de token por XSS (localStorage) | Expiración 30 min inactividad / 8 h absoluta, revocación, sin HTML dinámico | Cookie HttpOnly + CSRF, CSP estricta |
| Fuerza bruta / DoS de bloqueo (un atacante puede bloquear cuentas ajenas con 3 fallos) | Rate limit por IP+identificador y por IP, auditoría | CAPTCHA tras N fallos, desbloqueo temporal automático, alertas |
| Usuario sin token con sesión abierta no puede reingresar | Expira por inactividad; el admin puede revocar | Opción "cerrar otras sesiones" verificada por correo |
| Carga masiva síncrona (hasta 5 000 filas) | Límites de tamaño/filas, una transacción por fila | Procesar en cola (`ShouldQueue`) con progreso |
| `defer()` de correo depende de PHP-FPM | En local `MAIL_MAILER=log` | Cola de correos con reintentos |

**Limitaciones conscientes**

- No se valida el dígito verificador de la cédula ecuatoriana: el enunciado solo exige 10 dígitos sin
  4 iguales consecutivos (el propio ejemplo `1203574901` no cumple el módulo 10).
- El correo se genera solo en el alta; cambiar nombres después no lo regenera.
- Reglas de apellidos compuestos: partículas comunes (`de`, `del`, `la`, `san`…); otros casos pueden
  requerir ajuste manual.
- Un usuario con la cuenta bloqueada puede restablecer su contraseña, pero sigue bloqueado hasta que
  un administrador lo desbloquee (decisión de diseño).
- No se implementó interfaz web para el CRUD de Personas (existe en la API); el alta/edición de la
  persona se hace desde el formulario de usuario.
- La prueba de concurrencia usa 6 procesos locales; no sustituye una prueba de carga (k6/JMeter).
- Requisitos de despliegue (HTTPS, Nginx, backups) quedan fuera del alcance ("no se exige desplegar").
