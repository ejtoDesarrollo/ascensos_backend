<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Documento JSON de cada reglamento (sus requisitos y tiempos de servicio), tal como se cargó, con la versión de su esquema.
     * Cada compendio puede traer campos o estructura distintos: el documento se guarda completo en `jsonb` y un adaptador por versión
     * de esquema lo proyecta a las tablas consultables (`requisitos_reglamento`, `tiempos_servicio`).
     */
    public function up(): void
    {
        Schema::create('reglamento_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reglamento_id')->constrained('reglamentos')->cascadeOnDelete();
            $table->string('tipo', 30)->default('reglas');
            $table->unsignedSmallInteger('esquema_version');
            $table->jsonb('contenido');
            $table->string('hash', 64);
            $table->timestamps();
            $table->unique(['reglamento_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglamento_documentos');
    }
};
