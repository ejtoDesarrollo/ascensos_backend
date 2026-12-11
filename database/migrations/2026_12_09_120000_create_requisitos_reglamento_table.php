<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Requisitos de cada reglamento, con el texto literal del artículo del que salen. La `clave` es estable entre reglamentos
     * (p. ej. `CERT_MEDICO`) para poder comparar versiones. Los datos que cambian de un reglamento a otro (vigencia, emisor,
     * a qué grados aplica) son columnas, no código.
     */
    public function up(): void
    {
        Schema::create('requisitos_reglamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reglamento_id')->constrained('reglamentos')->cascadeOnDelete();
            $table->foreignId('seccion_id')->nullable()->constrained('reglamento_secciones')->nullOnDelete();
            $table->string('tipo', 30);
            $table->string('clave', 60);
            $table->string('codigo', 20);
            $table->unsignedSmallInteger('orden');
            $table->text('descripcion');
            $table->string('documento', 250)->nullable();
            $table->string('emisor', 250)->nullable();
            $table->string('validacion', 20)->default('documento');
            $table->unsignedSmallInteger('vigencia_dias')->nullable();
            $table->text('aplica_a')->nullable();
            $table->text('nota')->nullable();
            $table->timestamps();
            $table->unique(['reglamento_id', 'clave']);
            $table->index(['reglamento_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisitos_reglamento');
    }
};
