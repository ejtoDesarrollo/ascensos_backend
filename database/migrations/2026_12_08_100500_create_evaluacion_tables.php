<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exámenes de la convocatoria: ponderación por gestión, disciplinas físicas, tablas de notas por género y edad, y
     * las notas de cada persona. `convocatoria` (en las tablas de examen) es un número sin clave foránea, como en la original.
     */
    public function up(): void
    {
        Schema::create('convocatorias_gestion', function (Blueprint $table) {
            $table->id();
            $table->integer('gestion')->unique();
            $table->decimal('porcentaje_examen_intelectual', 5, 2);
            $table->decimal('porcentaje_examen_fisico', 5, 2);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('disciplinas_exmfis', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('tipo_medicion', 20); // CANTIDAD, TIEMPO, TALLA_PESO, PESO, APROBADO_REPROBADO
            $table->string('unidad_medida', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('configuracion_exmfis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('convocatoria');
            $table->foreignId('disciplina_id')->constrained('disciplinas_exmfis')->cascadeOnDelete();
            $table->decimal('porcentaje_ponderacion', 5, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['convocatoria', 'disciplina_id']);
        });

        Schema::create('evaluacion_parametros', function (Blueprint $table) {
            $table->id();
            $table->string('genero', 5); // M, F, AMBOS
            $table->integer('edad_minima');
            $table->integer('edad_maxima');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('evaluacion_valores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tabla_id')->constrained('evaluacion_parametros')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->constrained('disciplinas_exmfis')->cascadeOnDelete();
            $table->integer('cantidad')->nullable();
            $table->decimal('nota', 5, 2)->nullable();
            $table->integer('estatura')->nullable();
            $table->decimal('peso_minimo', 5, 2)->nullable();
            $table->decimal('peso_maximo', 5, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tabla_id', 'disciplina_id']);
        });

        Schema::create('examen_intelectual', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('convocatoria');
            $table->unsignedInteger('persona_id')->unique();
            $table->decimal('nota', 7, 4);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('persona_id')->references('persona_id')->on('personas_ascenso')->cascadeOnDelete();
        });

        Schema::create('examen_fisico', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('convocatoria');
            $table->unsignedInteger('persona_id');
            $table->foreignId('disciplina_id')->constrained('disciplinas_exmfis')->cascadeOnDelete();
            $table->decimal('valor_registrado', 8, 2);
            $table->decimal('estatura_registrada_cm', 5, 2)->nullable();
            $table->decimal('nota_obtenida', 5, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['persona_id', 'disciplina_id']);
            $table->foreign('persona_id')->references('persona_id')->on('personas_ascenso')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('examen_fisico');
        Schema::dropIfExists('examen_intelectual');
        Schema::dropIfExists('evaluacion_valores');
        Schema::dropIfExists('evaluacion_parametros');
        Schema::dropIfExists('configuracion_exmfis');
        Schema::dropIfExists('disciplinas_exmfis');
        Schema::dropIfExists('convocatorias_gestion');
    }
};
