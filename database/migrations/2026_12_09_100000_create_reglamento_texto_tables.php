<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Capa de texto de los reglamentos: cada reglamento guarda su texto completo por página (fiel al PDF, sirve también para
     * los escaneados leídos por OCR) y el árbol de secciones (libro, título, capítulo, artículo, anexo) para citar por artículo.
     * Se agregan a `reglamentos` los datos propios de cada versión.
     */
    public function up(): void
    {
        Schema::table('reglamentos', function (Blueprint $table) {
            $table->date('fecha_aprobacion')->nullable();
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->string('origen', 20)->default('texto');
            $table->string('clasificacion', 30)->nullable();
            $table->string('archivo_fuente', 250)->nullable();
            $table->string('hash_fuente', 64)->nullable();
        });

        Schema::create('reglamento_paginas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reglamento_id')->constrained('reglamentos')->cascadeOnDelete();
            $table->unsignedInteger('pagina');
            $table->longText('texto');
            $table->timestamps();
            $table->unique(['reglamento_id', 'pagina']);
        });

        Schema::create('reglamento_secciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reglamento_id')->constrained('reglamentos')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('reglamento_secciones')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->string('numero', 30)->nullable();
            $table->string('titulo', 500)->nullable();
            $table->longText('texto')->nullable();
            $table->unsignedInteger('pagina_inicio');
            $table->unsignedInteger('pagina_fin');
            $table->unsignedInteger('orden');
            $table->timestamps();
            $table->index(['reglamento_id', 'tipo']);
            $table->index(['reglamento_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglamento_secciones');
        Schema::dropIfExists('reglamento_paginas');
        Schema::table('reglamentos', function (Blueprint $table) {
            $table->dropColumn(['fecha_aprobacion', 'vigente_desde', 'vigente_hasta', 'origen', 'clasificacion', 'archivo_fuente', 'hash_fuente']);
        });
    }
};
