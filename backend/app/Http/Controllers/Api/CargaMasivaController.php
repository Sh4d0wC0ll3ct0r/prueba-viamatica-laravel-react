<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CargaMasivaRequest;
use App\Http\Resources\CargaMasivaResource;
use App\Models\CargaMasiva;
use App\Services\Importacion\ImportadorUsuarios;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CargaMasivaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CargaMasivaResource::collection(
            CargaMasiva::with('usuario:id_usuario,user_name')->latest('created_at')->latest('id')->paginate(10)
        );
    }

    public function show(CargaMasiva $carga): CargaMasivaResource
    {
        return new CargaMasivaResource($carga->load('usuario:id_usuario,user_name'));
    }

    public function store(CargaMasivaRequest $request, ImportadorUsuarios $importador): JsonResponse
    {
        $carga = $importador->importar($request->file('archivo'), $request->user());

        return (new CargaMasivaResource($carga->load('usuario:id_usuario,user_name')))->response()->setStatusCode(201);
    }

    public function plantilla(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['identificacion', 'nombres', 'apellidos', 'fecha_nacimiento', 'user_name', 'password'], escape: '');
            fputcsv($out, ['1203574901', 'Juan Alberto', 'Piguave Loor', '1990-05-14', 'JPiguave2026', ''], escape: '');
            fclose($out);
        }, 'plantilla_usuarios.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
