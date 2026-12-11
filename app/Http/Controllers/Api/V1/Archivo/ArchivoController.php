<?php

namespace App\Http\Controllers\Api\V1\Archivo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ArchivoRequest;
use App\Http\Resources\Api\V1\ArchivoResource;
use App\Models\Archivo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Subida y descarga de archivos: lista blanca de tipos (pdf, jpg, png), disco privado y descarga autenticada.
 */
class ArchivoController extends Controller
{
    /**
     * Sube un archivo (pdf, jpg o png, hasta 10 MB) y devuelve su id (uuid) para guardarlo en las tablas de negocio.
     */
    public function store(ArchivoRequest $request): ArchivoResource
    {
        $this->authorize('create', Archivo::class);

        return new ArchivoResource(Archivo::guardar($request->file('archivo')));
    }

    /**
     * Descarga el archivo con su nombre original.
     */
    public function show(Archivo $archivo): StreamedResponse
    {
        $this->authorize('view', $archivo);

        abort_unless($archivo->existe(), 404, 'El archivo ya no está disponible.');

        return Storage::disk(Archivo::DISCO)->download($archivo->ruta, $archivo->nombre_original);
    }
}
