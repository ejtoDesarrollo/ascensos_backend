<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo de escalafones, subescalafones y grados. Los `grado_id` y `escalafon_id` que llegan de la API de personal
     * (personas_ascenso, regla_ascenso...) son identificadores externos: no tienen clave foránea a estas tablas.
     */
    public function up(): void
    {
        Schema::create('escalafones', function (Blueprint $table) {
            $table->id();
            $table->string('elon_nombre', 100);
            $table->string('elon_abreviatura', 20);
            $table->boolean('elon_estado')->default(true);
            $table->timestamps();
        });

        Schema::create('subescalafones', function (Blueprint $table) {
            $table->id();
            $table->string('selon_nombre', 100);
            $table->string('selon_abreviatura', 20);
            $table->boolean('selon_estado')->default(true);
            $table->foreignId('escalafon_id')->nullable()->constrained('escalafones')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('grados', function (Blueprint $table) {
            $table->id();
            $table->string('grad_cod', 100)->nullable()->unique();
            $table->string('grad_descripcion', 100)->nullable();
            $table->string('grad_abreviatura', 100)->nullable();
            $table->integer('grad_posicion')->nullable();
            $table->boolean('grad_estado')->default(true);
            $table->foreignId('subescalafon_id')->constrained('subescalafones')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grados');
        Schema::dropIfExists('subescalafones');
        Schema::dropIfExists('escalafones');
    }
};
