<?php

/*
| Parametros de negocio del sistema de gestion de usuarios.
| Todos se pueden sobrescribir por variables de entorno (.env).
*/

return [
    'mail_domain' => env('USERS_MAIL_DOMAIN', 'mail.com'),

    'session' => [
        // Minutos de inactividad tras los cuales la sesion expira.
        'idle_minutes' => (int) env('AUTH_SESSION_IDLE_MINUTES', 30),
        // Duracion maxima de una sesion desde el inicio, aunque haya actividad.
        'absolute_minutes' => (int) env('AUTH_SESSION_ABSOLUTE_MINUTES', 480),
        // Cada cuantos segundos se persiste ultima_actividad (evita un UPDATE por peticion).
        'touch_interval_seconds' => 60,
    ],

    'max_failed_attempts' => (int) env('AUTH_MAX_FAILED_ATTEMPTS', 3),

    'reset_token_minutes' => (int) env('AUTH_RESET_TOKEN_MINUTES', 30),

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    'bulk_import' => [
        'max_rows' => 5000,
        'max_kilobytes' => 5120,
    ],
];
