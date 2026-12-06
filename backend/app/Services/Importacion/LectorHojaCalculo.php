<?php

namespace App\Services\Importacion;

use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Lee CSV o XLSX y devuelve filas asociativas con encabezados normalizados.
 * Resuelve los problemas tipicos de Excel: identificaciones numericas que pierden
 * el cero inicial y fechas guardadas como numero serial.
 */
class LectorHojaCalculo
{
    private const ALIAS = [
        'identificacion' => 'identificacion', 'cedula' => 'identificacion',
        'nombres' => 'nombres', 'nombre' => 'nombres',
        'apellidos' => 'apellidos', 'apellido' => 'apellidos',
        'fecha_nacimiento' => 'fecha_nacimiento', 'fechanacimiento' => 'fecha_nacimiento', 'fecha_de_nacimiento' => 'fecha_nacimiento',
        'user_name' => 'user_name', 'username' => 'user_name', 'usuario' => 'user_name',
        'password' => 'password', 'contrasena' => 'password', 'clave' => 'password',
    ];

    public const REQUERIDOS = ['identificacion', 'nombres', 'apellidos', 'fecha_nacimiento', 'user_name'];

    /**
     * @return list<array{fila: int, datos: array<string, string>}>
     */
    public function leer(string $ruta, string $extension, int $maxFilas): array
    {
        $reader = IOFactory::createReader(strtolower($extension) === 'xlsx' ? 'Xlsx' : 'Csv');
        if ($reader instanceof Csv) {
            $reader->setInputEncoding(Csv::GUESS_ENCODING);
            $reader->setDelimiter($this->detectarDelimitador($ruta));
        }
        $reader->setReadDataOnly(true);

        $hoja = $reader->load($ruta)->getActiveSheet();
        $filas = $hoja->toArray(null, true, false, false);

        if ($filas === []) {
            throw new BusinessRuleException('El archivo está vacío.');
        }

        $encabezados = array_map(fn ($h) => self::ALIAS[$this->normalizarEncabezado((string) $h)] ?? null, array_shift($filas));
        $faltantes = array_diff(self::REQUERIDOS, array_filter($encabezados));
        if ($faltantes !== []) {
            throw new BusinessRuleException('Faltan columnas obligatorias: '.implode(', ', $faltantes).'.');
        }

        $resultado = [];
        foreach ($filas as $i => $fila) {
            $datos = [];
            foreach ($encabezados as $col => $campo) {
                if ($campo !== null) {
                    $datos[$campo] = $this->valor($campo, $fila[$col] ?? null);
                }
            }
            if (implode('', $datos) === '') {
                continue; // fila vacia
            }
            if (count($resultado) >= $maxFilas) {
                throw new BusinessRuleException("El archivo supera el máximo de {$maxFilas} filas.");
            }
            $resultado[] = ['fila' => $i + 2, 'datos' => $datos]; // +2: encabezado y base 1
        }

        return $resultado;
    }

    private function valor(string $campo, mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if ($campo === 'fecha_nacimiento' && is_numeric($v)) {
            return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        if ($campo === 'identificacion' && (is_int($v) || is_float($v) || ctype_digit((string) $v))) {
            $s = (string) (is_float($v) ? (int) $v : $v);

            // Excel elimina ceros a la izquierda de celdas numericas (0912345678 -> 912345678).
            return strlen($s) < 10 ? str_pad($s, 10, '0', STR_PAD_LEFT) : $s;
        }
        if ($campo === 'fecha_nacimiento') {
            return $this->normalizarFecha(trim((string) $v));
        }

        return trim((string) $v);
    }

    private function normalizarFecha(string $v): string
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $formato) {
            $d = \DateTime::createFromFormat('!'.$formato, $v);
            if ($d && $d->format($formato) === $v) {
                return $d->format('Y-m-d');
            }
        }

        return $v; // se reporta como error de validacion
    }

    private function normalizarEncabezado(string $h): string
    {
        $h = preg_replace('/^\xEF\xBB\xBF/', '', $h); // BOM
        $h = strtolower(Str::ascii(trim($h)));

        return trim(preg_replace('/[^a-z0-9]+/', '_', $h), '_');
    }

    private function detectarDelimitador(string $ruta): string
    {
        $linea = (string) fgets(fopen($ruta, 'r'));

        return substr_count($linea, ';') > substr_count($linea, ',') ? ';' : ',';
    }
}
