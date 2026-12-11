<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada reglamento es una versión completa e independiente. Su estado dice si se está armando (`borrador`), si rige (`vigente`) o si es
     * histórica (`cerrada`: ya no se modifica). `gestion_reglamento` dice qué versión se aplica a cada gestión, para evaluar una gestión pasada
     * con las reglas del año que le correspondían.
     */
    public function up(): void
    {
        Schema::table('reglamentos', function (Blueprint $table) {
            $table->string('estado_version', 20)->default('vigente');
        });

        // Los reglamentos ya cargados: el más reciente rige y los anteriores quedan como histórico.
        $reciente = DB::table('reglamentos')->max('regl_anio');

        if ($reciente) {
            DB::table('reglamentos')->where('regl_anio', '<', $reciente)->update(['estado_version' => 'cerrada']);
        }

        Schema::create('gestion_reglamento', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('gestion')->unique();
            $table->foreignId('reglamento_id')->constrained('reglamentos')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gestion_reglamento');
        Schema::table('reglamentos', function (Blueprint $table) {
            $table->dropColumn('estado_version');
        });
    }
};
