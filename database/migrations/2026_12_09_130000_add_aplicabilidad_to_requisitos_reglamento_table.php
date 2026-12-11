<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A quién aplica cada requisito específico: escalafón, categoría, grado de origen y de destino, y área (operativa o administrativa).
     * Van por nombre, no por clave foránea, mientras no estén cargados los catálogos de escalafones y grados. Nulo = aplica a todos.
     * `parametros` guarda los valores que cambian de un reglamento a otro (promoción desde la que rige, puntos, años, nota mínima).
     */
    public function up(): void
    {
        Schema::table('requisitos_reglamento', function (Blueprint $table) {
            $table->string('escalafon', 20)->nullable()->after('tipo');
            $table->string('categoria', 60)->nullable()->after('escalafon');
            $table->string('grado_origen', 60)->nullable()->after('categoria');
            $table->string('grado_destino', 60)->nullable()->after('grado_origen');
            $table->string('area', 20)->nullable()->after('grado_destino');
            $table->json('parametros')->nullable()->after('aplica_a');
            $table->index(['reglamento_id', 'escalafon', 'grado_destino']);
        });
    }

    public function down(): void
    {
        Schema::table('requisitos_reglamento', function (Blueprint $table) {
            $table->dropIndex(['reglamento_id', 'escalafon', 'grado_destino']);
            $table->dropColumn(['escalafon', 'categoria', 'grado_origen', 'grado_destino', 'area', 'parametros']);
        });
    }
};
