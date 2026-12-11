<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Reglamento, áreas, documentos exigibles y la matriz que los cruza con el grado. */
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('area_nombre', 100)->unique();
            $table->string('area_descripcion', 250)->nullable();
            $table->boolean('area_estado')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->string('docu_nombre', 250)->unique();
            $table->boolean('docu_estado')->default(true);
            $table->timestamps();
        });

        Schema::create('reglamentos', function (Blueprint $table) {
            $table->id();
            $table->integer('regl_anio');
            $table->string('regl_codigoreglto', 25);
            $table->string('regl_nombre', 250);
            $table->string('regl_resolucion_url', 500)->nullable();
            $table->boolean('regl_estado')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique('regl_anio', 'uq_reglamentos_anio');
        });

        Schema::create('tipo_requisitos', function (Blueprint $table) {
            $table->id();
            $table->string('treq_titulo', 100);
            $table->string('treq_capitulo', 100);
            $table->string('treq_tiporequisito', 150);
            $table->integer('treq_gestion');
            $table->foreignId('regl_id')->constrained('reglamentos')->cascadeOnDelete();
            $table->boolean('treq_estado')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('matriz_requisitos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reglamento_id')->constrained('reglamentos')->cascadeOnDelete();
            $table->foreignId('grado_id')->constrained('grados')->restrictOnDelete();
            $table->foreignId('tipo_requisito_id')->constrained('tipo_requisitos')->restrictOnDelete();
            $table->foreignId('documento_id')->constrained('documentos')->restrictOnDelete();
            $table->integer('mtrq_promocion_desde')->nullable();
            $table->integer('mtrq_promocion_hasta')->nullable();
            $table->integer('mtrq_vigencia_anual')->nullable();
            $table->boolean('mtrq_estado')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index('reglamento_id', 'idx_matriz_reglamento');
            $table->index('grado_id', 'idx_matriz_grado');
            $table->index('documento_id', 'idx_matriz_documento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriz_requisitos');
        Schema::dropIfExists('tipo_requisitos');
        Schema::dropIfExists('reglamentos');
        Schema::dropIfExists('documentos');
        Schema::dropIfExists('areas');
    }
};
