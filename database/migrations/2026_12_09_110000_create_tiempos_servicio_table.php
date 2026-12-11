<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tiempo de servicio real y efectivo exigido en cada grado o nivel (reglamento 2025, art. 24, tablas 2 a 6).
     * El grado se guarda por su nombre y abreviatura, no por clave foránea: el catálogo de grados todavía no está cargado.
     */
    public function up(): void
    {
        Schema::create('tiempos_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reglamento_id')->constrained('reglamentos')->cascadeOnDelete();
            $table->string('escalafon', 20);
            $table->string('categoria', 60);
            $table->string('grado', 60);
            $table->string('grado_abreviatura', 30)->nullable();
            $table->unsignedSmallInteger('anios')->nullable();
            $table->string('condicion', 150)->nullable();
            $table->string('tabla', 20);
            $table->unsignedSmallInteger('orden');
            $table->timestamps();
            $table->index(['reglamento_id', 'escalafon', 'categoria']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiempos_servicio');
    }
};
