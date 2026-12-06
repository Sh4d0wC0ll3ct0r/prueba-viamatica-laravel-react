# Evidencia de pruebas automatizadas

Ejecutado el 2026-12-06 17:27 UTC contra PostgreSQL 17 (base `gestion_usuarios_test`).

## Backend — `php artisan test` (PHPUnit, formato testdox)

```
PHPUnit 12.5.47 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.4.28
Configuration: backend/phpunit.xml

Time: 00:14, Memory: 74.00 MB

Bloqueo (Tests\Feature\Bloqueo)
 ✔ Bloquea al tercer intento fallido consecutivo
 ✔ Un login exitoso reinicia el contador
 ✔ Administrador desbloquea y el usuario vuelve a ingresar
 ✔ Usuario comun no puede desbloquear
 ✔ Cuenta inactiva no puede ingresar

Carga Masiva (Tests\Feature\CargaMasiva)
 ✔ Importa filas validas y reporta errores individuales
 ✔ Reprocesar el mismo archivo no duplica
 ✔ Importa xlsx con identificacion numerica y fecha serial
 ✔ Rechaza archivo sin columnas obligatorias o de otro tipo
 ✔ Solo administrador puede cargar

Concurrencia (Tests\Feature\Concurrencia)
 ✔ Correo unico ante altas simultaneas con el mismo nombre
 ✔ Una sola sesion ante logins simultaneos

Dashboard (Tests\Feature\Dashboard)
 ✔ Indicadores calculados en el servidor

Generador Correo (Tests\Unit\GeneradorCorreo)
 ✔ Construye la base del correo with data set "ejemplo del enunciado"
 ✔ Construye la base del correo with data set "tildes y enie"
 ✔ Construye la base del correo with data set "un solo apellido"
 ✔ Construye la base del correo with data set "apellido compuesto"
 ✔ Construye la base del correo with data set "espacios extra y mayusculas"
 ✔ Rechaza nombres sin letras
 ✔ Separa apellidos con particulas

Login (Tests\Feature\Login)
 ✔ Login por nombre de usuario y por correo sin distinguir mayusculas
 ✔ El token se guarda solo como hash
 ✔ Usuario inexistente y clave incorrecta responden igual
 ✔ Solo se permite una sesion activa
 ✔ La base de datos impide dos sesiones abiertas
 ✔ Sesion expirada por inactividad devuelve 401 y libera el login
 ✔ Sesion vencida no bloquea un nuevo login
 ✔ Actividad renueva la ventana de inactividad
 ✔ Token invalido o ausente
 ✔ Validacion del formulario de login
 ✔ Login no escalar responde 422 sin traza
 ✔ Rate limit de login

Permisos (Tests\Feature\Permisos)
 ✔ Usuario comun solo se ve a si mismo en el listado
 ✔ Usuario comun no ve ni edita a otro usuario
 ✔ Usuario comun edita solo sus campos permitidos
 ✔ Cambio de clave propia exige la clave actual
 ✔ Usuario comun no accede a funciones de administrador
 ✔ Admin gestiona usuarios comunes
 ✔ Admin no puede modificar a otro admin
 ✔ Admin no puede eliminarse a si mismo ni cambiar su estado
 ✔ Admin revoca la sesion de un usuario
 ✔ Menu dinamico segun rol

Recuperacion (Tests\Feature\Recuperacion)
 ✔ Respuesta identica para correo existente e inexistente
 ✔ Token de un solo uso restablece y revoca sesiones
 ✔ Token expirado es rechazado
 ✔ Una nueva solicitud invalida el token anterior

Reglas Validacion (Tests\Unit\ReglasValidacion)
 ✔ User name with data set #0
 ✔ User name with data set #1
 ✔ User name with data set #2
 ✔ User name with data set #3
 ✔ User name with data set #4
 ✔ User name with data set #5
 ✔ User name with data set #6
 ✔ User name with data set #7
 ✔ User name with data set #8
 ✔ Password with data set #0
 ✔ Password with data set #1
 ✔ Password with data set #2
 ✔ Password with data set #3
 ✔ Password with data set #4
 ✔ Password with data set #5
 ✔ Password with data set #6
 ✔ Password with data set #7
 ✔ Identificacion with data set #0
 ✔ Identificacion with data set #1
 ✔ Identificacion with data set #2
 ✔ Identificacion with data set #3
 ✔ Identificacion with data set #4
 ✔ Identificacion with data set #5
 ✔ Identificacion with data set #6
 ✔ Identificacion with data set #7

Usuarios (Tests\Feature\Usuarios)
 ✔ Crea usuario con correo generado y sufijo incremental ante colision
 ✔ La password se guarda solo como hash
 ✔ Rechaza identificacion y usuario duplicados
 ✔ Una persona solo puede tener una cuenta
 ✔ Crea cuenta para persona existente sin usuario
 ✔ Validaciones de negocio en el alta
 ✔ Restricciones de la base de datos como defensa en profundidad
 ✔ Funcion almacenada genera sufijos sin confundir bases similares
 ✔ Listado con filtros orden y paginacion en servidor
 ✔ Listado sin consultas n mas 1

OK (81 tests, 311 assertions)
```

## Frontend — `npm test` (Vitest)

```
 ✓ src/test/validators.test.js > reglas de validación (espejo del backend) > userName 1ms
 ✓ src/test/validators.test.js > reglas de validación (espejo del backend) > password 0ms
 ✓ src/test/validators.test.js > reglas de validación (espejo del backend) > identificación 0ms
 ✓ src/test/validators.test.js > reglas de validación (espejo del backend) > validar y mapear errores de la API 1ms
 ✓ src/test/LoginPage.test.jsx > LoginPage > valida campos obligatorios sin llamar a la API 106ms
 Test Files  2 passed (2)
      Tests  5 passed (5)
```
