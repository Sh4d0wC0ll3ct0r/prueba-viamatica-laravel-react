<?php

namespace App\Console\Commands;

use App\Services\Auth\GestorSesiones;
use Illuminate\Console\Command;

class CerrarSesionesVencidas extends Command
{
    protected $signature = 'sesiones:cerrar-vencidas';

    protected $description = 'Cierra las sesiones abiertas que superaron el tiempo de inactividad o la duración máxima';

    public function handle(GestorSesiones $sesiones): int
    {
        $n = $sesiones->cerrarVencidas();
        $this->info("Sesiones cerradas por vencimiento: {$n}");

        return self::SUCCESS;
    }
}
