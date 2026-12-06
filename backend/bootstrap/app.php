<?php

use App\Http\Middleware\ForzarJson;
use App\Http\Middleware\RequiereRol;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/*
| Contrato de errores unico para toda la API:
|   { "message": string, "code": string, "errors"?: { campo: [mensajes] } }
*/
$error = fn (string $message, string $code, int $status, array $extra = []) => response()->json(
    ['message' => $message, 'code' => $code, ...$extra],
    $status,
);

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [ForzarJson::class]);
        $middleware->alias(['rol' => RequiereRol::class]);
        // API sin redireccion a pantalla de login: siempre 401 JSON.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($error): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Nunca registrar secretos en logs si una excepcion incluye el input.
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'token']);

        $exceptions->render(fn (ValidationException $e) => $error(
            'Los datos proporcionados no son válidos.', 'VALIDATION_ERROR', 422, ['errors' => $e->errors()],
        ));

        $exceptions->render(fn (AuthenticationException $e) => $error('No autenticado.', 'UNAUTHENTICATED', 401));

        $exceptions->render(function (AccessDeniedHttpException $e) use ($error) {
            $previo = $e->getPrevious();
            $mensaje = $previo instanceof AuthorizationException && $previo->getMessage() !== 'This action is unauthorized.'
                ? $previo->getMessage()
                : 'No tiene permisos para realizar esta acción.';

            return $error($mensaje, 'FORBIDDEN', 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($error) {
            return $e->getPrevious() instanceof ModelNotFoundException
                ? $error('El recurso solicitado no existe.', 'NOT_FOUND', 404)
                : $error('Ruta no encontrada.', 'NOT_FOUND', 404);
        });

        $exceptions->render(fn (ThrottleRequestsException $e) => $error(
            'Demasiadas solicitudes. Intente nuevamente en unos segundos.', 'TOO_MANY_REQUESTS', 429, [],
        )->withHeaders($e->getHeaders()));

        // Carrera entre validacion e INSERT: el indice unico de la BD tiene la ultima palabra.
        $exceptions->render(fn (UniqueConstraintViolationException $e) => $error(
            'El registro entra en conflicto con otro existente (dato duplicado).', 'CONFLICT', 409,
        ));

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($error) {
            if (! $request->is('api/*')) {
                return null;
            }

            return $error($e->getMessage() ?: 'Error en la solicitud.', 'HTTP_ERROR', $e->getStatusCode());
        });
    })->create();
