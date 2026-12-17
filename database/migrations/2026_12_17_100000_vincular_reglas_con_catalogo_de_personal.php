<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo de escalafones y grados con los identificadores de la API de personal, y su vínculo con las reglas.
     * - Un grado lo usan varios escalafones (CAP.: Oficiales de Armas y de Servicios): la relación va en `escalafon_grado` y
     *   `grados.subescalafon_id` deja de ser obligatorio (solo los grados civiles tienen subescalafón).
     * - `escalafones.reglas_escalafon_id`: escalafón cuyas reglas se aplican (Músicos usa las de Suboficiales y Sargentos de Armas).
     * - Las reglas y los tiempos conservan sus nombres (texto del reglamento) y suman los identificadores, para cruzar por número.
     */
    public function up(): void
    {
        Schema::table('escalafones', function (Blueprint $table) {
            $table->string('elon_cod', 10)->nullable()->after('id');
            $table->foreignId('reglas_escalafon_id')->nullable()->after('elon_estado')->constrained('escalafones')->nullOnDelete();
        });

        Schema::table('grados', function (Blueprint $table) {
            $table->unsignedBigInteger('subescalafon_id')->nullable()->change();
        });

        Schema::create('escalafon_grado', function (Blueprint $table) {
            $table->foreignId('escalafon_id')->constrained('escalafones')->cascadeOnDelete();
            $table->foreignId('grado_id')->constrained('grados')->cascadeOnDelete();
            $table->primary(['escalafon_id', 'grado_id']);
        });

        Schema::table('requisitos_reglamento', function (Blueprint $table) {
            $table->foreignId('escalafon_id')->nullable()->after('escalafon')->constrained('escalafones')->nullOnDelete();
            $table->foreignId('subescalafon_id')->nullable()->after('categoria')->constrained('subescalafones')->nullOnDelete();
            $table->foreignId('grado_origen_id')->nullable()->after('grado_origen')->constrained('grados')->nullOnDelete();
            $table->foreignId('grado_destino_id')->nullable()->after('grado_destino')->constrained('grados')->nullOnDelete();
            $table->index(['reglamento_id', 'escalafon_id', 'grado_destino_id']);
        });

        Schema::table('tiempos_servicio', function (Blueprint $table) {
            $table->foreignId('escalafon_id')->nullable()->after('escalafon')->constrained('escalafones')->nullOnDelete();
            $table->foreignId('subescalafon_id')->nullable()->after('categoria')->constrained('subescalafones')->nullOnDelete();
            $table->foreignId('grado_id')->nullable()->after('grado')->constrained('grados')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tiempos_servicio', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grado_id');
            $table->dropConstrainedForeignId('subescalafon_id');
            $table->dropConstrainedForeignId('escalafon_id');
        });

        Schema::table('requisitos_reglamento', function (Blueprint $table) {
            $table->dropIndex(['reglamento_id', 'escalafon_id', 'grado_destino_id']);
            $table->dropConstrainedForeignId('grado_destino_id');
            $table->dropConstrainedForeignId('grado_origen_id');
            $table->dropConstrainedForeignId('subescalafon_id');
            $table->dropConstrainedForeignId('escalafon_id');
        });

        Schema::dropIfExists('escalafon_grado');

        // `grados.subescalafon_id` queda opcional: los grados militares no tienen subescalafón y no podría volver a ser obligatorio.

        Schema::table('escalafones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reglas_escalafon_id');
            $table->dropColumn('elon_cod');
        });
    }
};
