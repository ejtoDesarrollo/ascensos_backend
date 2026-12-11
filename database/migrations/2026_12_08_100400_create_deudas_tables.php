<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Control de deudas: dependencias que certifican, verificación por persona y año, y qué usuario atiende cada control. */
    public function up(): void
    {
        Schema::create('control_deudas', function (Blueprint $table) {
            $table->increments('ctrl_id');
            $table->unsignedInteger('persona_id')->nullable(); // columna heredada: en la base original siempre es nula
            $table->integer('ctrl_cod')->nullable();
            $table->string('ctrl_descripcion', 100)->nullable();
            $table->string('ctrl_abreviatura', 20)->nullable();
            $table->string('ctrl_estado', 50)->nullable()->default('Activo');
            $table->integer('ctrl_anio')->nullable();
            $table->text('ctrl_concepto')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('verificar_deudas', function (Blueprint $table) {
            $table->increments('ver_id');
            $table->unsignedInteger('persona_id');
            $table->unsignedInteger('ctrl_id');
            $table->integer('ver_anio');
            $table->string('ver_estado', 30)->default('Sin Observaciones');
            $table->text('ver_observacion')->nullable();
            $table->string('ver_documento', 250)->nullable();
            $table->timestamp('ver_fecha')->useCurrent();
            $table->unsignedBigInteger('ver_usuario')->nullable(); // id de users; sin clave foránea, como en la original
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['persona_id', 'ctrl_id', 'ver_anio']);
            $table->foreign('persona_id')->references('persona_id')->on('personas_ascenso')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('ctrl_id')->references('ctrl_id')->on('control_deudas')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('usuario_control_deudas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('ctrl_id');
            $table->timestamps();

            $table->unique(['user_id', 'ctrl_id']);
            $table->foreign('ctrl_id')->references('ctrl_id')->on('control_deudas')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_control_deudas');
        Schema::dropIfExists('verificar_deudas');
        Schema::dropIfExists('control_deudas');
    }
};
