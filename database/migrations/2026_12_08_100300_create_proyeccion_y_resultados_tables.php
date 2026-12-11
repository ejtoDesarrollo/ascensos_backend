<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Proyección de ascensos por gestión, resultados del proceso y reglas de años por grado y escalafón.
     * Nombres de tabla y de columnas como en la base original, salvo `grado_anterio_id`, que se corrige a
     * `grado_anterior_id` (el importador lo mapea).
     */
    public function up(): void
    {
        Schema::create('proyeccion_ascenso', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('persona_id');
            $table->integer('gestion')->nullable(); // 143 filas de la base original no la tienen: se copian tal cual
            $table->string('estado', 15)->nullable(); // postulante, proceso, convocado
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('persona_id')->references('persona_id')->on('personas_ascenso')->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['persona_id', 'gestion']);
            $table->index('gestion');
        });

        Schema::create('ascenso_resultados', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('persona_id');
            $table->integer('gestion');
            $table->integer('grado_anterior_id')->nullable();
            $table->integer('grado_nuevo_id')->nullable();
            $table->string('estado_ascenso', 15)->nullable();
            $table->string('estado_proceso', 15)->nullable();
            $table->string('motivo', 15)->nullable();
            $table->integer('requisitos_id')->nullable();
            $table->string('observacion', 100)->nullable();
            $table->date('fecha_ascenso')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('persona_id')->references('persona_id')->on('personas_ascenso')->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['persona_id', 'gestion']);
        });

        Schema::create('regla_ascenso', function (Blueprint $table) {
            $table->id();
            $table->integer('grado_id')->nullable();
            $table->integer('escalafon_id')->nullable();
            $table->integer('grado_superior_id')->nullable();
            $table->integer('anos_ascenso')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['grado_id', 'escalafon_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regla_ascenso');
        Schema::dropIfExists('ascenso_resultados');
        Schema::dropIfExists('proyeccion_ascenso');
    }
};
