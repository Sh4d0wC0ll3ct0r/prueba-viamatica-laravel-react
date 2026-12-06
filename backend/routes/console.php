<?php

use Illuminate\Support\Facades\Schedule;

// Requiere el cron de Laravel en el servidor: * * * * * php /ruta/backend/artisan schedule:run
Schedule::command('sesiones:cerrar-vencidas')->everyMinute()->withoutOverlapping();
