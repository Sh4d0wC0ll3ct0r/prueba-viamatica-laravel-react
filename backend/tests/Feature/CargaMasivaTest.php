<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Database\Seeders\RolesYMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CargaMasivaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesYMenuSeeder::class;

    private function csv(array $filas): UploadedFile
    {
        $lineas = ['identificacion;nombres;apellidos;fecha_nacimiento;user_name;password'];
        foreach ($filas as $f) {
            $lineas[] = implode(';', $f);
        }

        return UploadedFile::fake()->createWithContent('usuarios.csv', implode("\n", $lineas));
    }

    public function test_importa_filas_validas_y_reporta_errores_individuales(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());

        $archivo = $this->csv([
            ['0912345678', 'Luis Miguel', 'Vera Castro', '1990-02-10', 'LVera2026', 'Segura#2026'],
            ['1309876541', 'Rosa', 'Mora Paz', '15/08/1992', 'RMora2026', ''],
            ['1111234567', 'Mal', 'Ident', '1990-01-01', 'MalIdent1', ''],          // 4 iguales
            ['0912345678', 'Repetido', 'Archivo', '1990-01-01', 'Repetido1', ''],   // repetida en archivo
            ['1402938475', 'Sin', 'Usuario', '1990-01-01', 'minusculas', ''],      // user_name invalido
        ]);

        $r = $this->postJson('/api/v1/cargas-masivas', ['archivo' => $archivo], $h)->assertCreated();

        $r->assertJsonPath('data.total_filas', 5)
            ->assertJsonPath('data.creados', 2)
            ->assertJsonPath('data.errores', 3)
            ->assertJsonPath('data.duplicados', 0);

        $detalle = collect($r->json('data.detalle'))->keyBy('fila');
        $this->assertSame('CREADO', $detalle[2]['estado']);
        $this->assertSame('lverac@mail.com', $detalle[2]['mail']);
        $this->assertSame('ERROR', $detalle[4]['estado']);
        $this->assertStringContainsString('fila 2', $detalle[5]['mensajes'][0]);

        $this->assertDatabaseHas('usuarios', ['user_name' => 'RMora2026', 'mail' => 'rmorap@mail.com']);
        $this->assertDatabaseHas('personas', ['identificacion' => '1309876541', 'fecha_nacimiento' => '1992-08-15']);
    }

    public function test_reprocesar_el_mismo_archivo_no_duplica(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());
        $filas = [
            ['0912345678', 'Luis', 'Vera Castro', '1990-02-10', 'LVera2026', ''],
            ['1309876541', 'Rosa', 'Mora Paz', '1992-08-15', 'RMora2026', ''],
        ];

        $this->postJson('/api/v1/cargas-masivas', ['archivo' => $this->csv($filas)], $h)->assertJsonPath('data.creados', 2);
        $antes = Usuario::count();

        $this->postJson('/api/v1/cargas-masivas', ['archivo' => $this->csv($filas)], $h)
            ->assertCreated()
            ->assertJsonPath('data.creados', 0)
            ->assertJsonPath('data.duplicados', 2);

        $this->assertSame($antes, Usuario::count());
        $this->assertDatabaseCount('cargas_masivas', 2);
    }

    public function test_importa_xlsx_con_identificacion_numerica_y_fecha_serial(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());

        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet();
        $hoja->fromArray([
            ['Identificación', 'Nombres', 'Apellidos', 'Fecha Nacimiento', 'Usuario'],
            [912345678, 'Pedro', 'Alava Ruiz', 33000, 'PAlava2026'], // cero inicial perdido + fecha serial Excel
        ]);
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        (new Xlsx($libro))->save($ruta);
        $archivo = new UploadedFile($ruta, 'usuarios.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->postJson('/api/v1/cargas-masivas', ['archivo' => $archivo], $h)
            ->assertCreated()->assertJsonPath('data.creados', 1);

        $this->assertDatabaseHas('personas', ['identificacion' => '0912345678', 'fecha_nacimiento' => '1990-05-07']);
    }

    public function test_rechaza_archivo_sin_columnas_obligatorias_o_de_otro_tipo(): void
    {
        $h = $this->comoUsuario($this->crearAdmin());

        $this->postJson('/api/v1/cargas-masivas', ['archivo' => UploadedFile::fake()->createWithContent('x.csv', "a;b\n1;2")], $h)
            ->assertStatus(409)->assertJsonPath('code', 'BUSINESS_RULE');

        $this->postJson('/api/v1/cargas-masivas', ['archivo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], $h)
            ->assertStatus(422)->assertJsonValidationErrors('archivo');
    }

    public function test_solo_administrador_puede_cargar(): void
    {
        $h = $this->comoUsuario($this->crearUsuario());
        $this->postJson('/api/v1/cargas-masivas', ['archivo' => $this->csv([])], $h)->assertStatus(403);
    }
}
