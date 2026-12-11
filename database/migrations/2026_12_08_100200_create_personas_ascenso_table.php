<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Personal de ascensos, sincronizado desde la API de personal. `persona_id` es el identificador de esa API y es la
     * clave a la que apuntan las demás tablas. Los `*_id` de grado, arma, especialidad, cargo, escalafón y situación
     * también son externos (sin clave foránea). Mismas columnas y tamaños que la base original.
     */
    public function up(): void
    {
        Schema::create('personas_ascenso', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('persona_id')->unique();
            $table->string('grado_descripcion', 20)->nullable();
            $table->integer('grado_id')->nullable();
            $table->string('arma_descripcion', 35)->nullable();
            $table->integer('arma_id')->nullable();
            $table->string('especialidad_descripcion', 35)->nullable();
            $table->integer('especialidad_id')->nullable();
            $table->string('apellido_paterno', 20)->nullable();
            $table->string('apellido_materno', 20)->nullable();
            $table->string('nombres', 35)->nullable();
            $table->string('nombre_completo', 200)->nullable();
            $table->integer('cargo_id')->nullable();
            $table->date('fecha_alta')->nullable();
            $table->integer('escalafon_id')->nullable();
            $table->integer('situacion_id')->nullable();
            $table->date('fecha_baja')->nullable();
            $table->date('fecha_reincorporacion')->nullable();
            $table->date('fecha_ascenso')->nullable();
            $table->integer('puesto')->nullable();
            $table->integer('entre')->nullable();
            $table->string('estado', 50)->nullable()->default('Activo');
            $table->string('ci', 30)->nullable()->unique();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('genero')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas_ascenso');
    }
};
