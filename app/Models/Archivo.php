<?php

namespace App\Models;

use App\Traits\RegistraAuditoria;
use Database\Factories\ArchivoFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Archivo guardado en el disco privado `local`. Se referencia por su uuid desde las tablas de negocio.
 */
class Archivo extends Model
{
    /** @use HasFactory<ArchivoFactory> */
    use HasFactory, HasUuids, RegistraAuditoria;

    public const DISCO = 'local';

    /** Tipos permitidos (lista blanca) y tamaño máximo en KB. */
    public const EXTENSIONES = ['pdf', 'jpg', 'jpeg', 'png'];

    public const TIPOS_MIME = ['application/pdf', 'image/jpeg', 'image/png'];

    public const MAXIMO_KB = 10240;

    protected $table = 'archivos';

    protected $fillable = [
        'nombre_original',
        'ruta',
        'mime',
        'tamano',
    ];

    protected function casts(): array
    {
        return [
            'tamano' => 'integer',
        ];
    }

    /**
     * Guarda el archivo con un nombre aleatorio, en una carpeta por año y mes.
     */
    public static function guardar(UploadedFile $archivo): self
    {
        $extension = Str::lower($archivo->guessExtension() ?? $archivo->getClientOriginalExtension());
        $ruta = $archivo->storeAs('archivos/'.now()->format('Y/m'), Str::uuid().'.'.$extension, self::DISCO);

        return static::query()->create([
            'nombre_original' => Str::limit($archivo->getClientOriginalName(), 250, ''),
            'ruta' => $ruta,
            'mime' => $archivo->getMimeType() ?? 'application/octet-stream',
            'tamano' => $archivo->getSize(),
        ]);
    }

    public function existe(): bool
    {
        return Storage::disk(self::DISCO)->exists($this->ruta);
    }
}
