<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Archivos subidos (adjuntos, documentos de respaldo, fotos).
 * Se guardan en el disco privado `local` y se descargan con autenticación; las tablas de negocio
 * guardan el id (uuid) del archivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nombre_original');
            $table->string('ruta')->unique();
            $table->string('mime', 100);
            $table->unsignedBigInteger('tamano');
            $table->auditoria();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos');
    }
};
