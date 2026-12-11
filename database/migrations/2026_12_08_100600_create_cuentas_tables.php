<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lo propio de las cuentas de Ascensos, aparte de `users`:
     * - `cuentas_militares`: la cuenta que un militar crea al activarse (apellido paterno + CI + correo + código) y la persona a la que pertenece.
     * - `military_account_verifications`: el código de activación enviado por correo (vence y limita los intentos).
     * - `usuario_grupos`: los grupos (1 a 23) que atiende cada ENCARGADO_GRUPO.
     * - `user_audit_logs`: historial de cambios en las cuentas (quién, a quién, qué evento, qué cambió).
     */
    public function up(): void
    {
        Schema::create('cuentas_militares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('persona_id')->unique();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamps();

            $table->foreign('persona_id')->references('persona_id')->on('personas_ascenso')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('military_account_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('persona_id')->unique();
            $table->string('email');
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();

            $table->foreign('persona_id')->references('persona_id')->on('personas_ascenso')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('usuario_grupos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedSmallInteger('grupo_id'); // 1 a 23: los grupos oficiales, definidos en la aplicación
            $table->timestamps();

            $table->unique(['user_id', 'grupo_id']);
        });

        Schema::create('user_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('actor_email')->nullable();
            $table->string('target_name')->nullable();
            $table->string('target_email')->nullable();
            $table->string('target_role')->nullable();
            $table->unsignedInteger('gestion');
            $table->string('event', 40);
            $table->json('changes')->nullable();
            $table->timestamps();

            $table->index(['event', 'created_at']);
            $table->index(['target_user_id', 'created_at']);
            $table->index(['gestion', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_audit_logs');
        Schema::dropIfExists('usuario_grupos');
        Schema::dropIfExists('military_account_verifications');
        Schema::dropIfExists('cuentas_militares');
    }
};
