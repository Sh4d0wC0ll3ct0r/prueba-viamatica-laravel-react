<?php

namespace App\Services;

use App\Support\NormalizadorTexto;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Construye el correo institucional: inicial del primer nombre + primer apellido
 * + inicial del segundo apellido. Juan Alberto Piguave Loor -> jpiguavel@mail.com.
 */
class GeneradorCorreo
{
    public function base(string $nombres, string $apellidos): string
    {
        $primerNombre = preg_split('/\s+/u', trim($nombres), -1, PREG_SPLIT_NO_EMPTY)[0] ?? '';
        [$primerApellido, $segundoApellido] = NormalizadorTexto::separarApellidos($apellidos);

        $inicialNombre = substr(NormalizadorTexto::slug($primerNombre), 0, 1);
        $apellido = NormalizadorTexto::slug($primerApellido);
        $inicialSegundo = $segundoApellido !== null ? substr(NormalizadorTexto::slug($segundoApellido), 0, 1) : '';

        $base = $inicialNombre.$apellido.$inicialSegundo;

        if ($inicialNombre === '' || $apellido === '') {
            throw new InvalidArgumentException('No se puede generar el correo: nombres o apellidos sin letras válidas.');
        }

        return $base;
    }

    /**
     * Debe invocarse DENTRO de la transaccion que inserta al usuario: la funcion
     * almacenada toma un advisory lock por base que se libera al confirmar.
     */
    public function generar(string $nombres, string $apellidos): string
    {
        $base = $this->base($nombres, $apellidos);

        // Consulta parametrizada; el dominio viene de configuracion.
        return DB::selectOne('SELECT fn_generar_mail(?, ?) AS mail', [$base, config('gestion.mail_domain')])->mail;
    }
}
