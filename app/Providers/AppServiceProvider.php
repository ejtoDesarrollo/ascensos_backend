<?php

namespace App\Providers;

use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use Carbon\CarbonInterval;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /**
         * Columnas de auditoría de las tablas de negocio: quién creó, editó y eliminó el registro.
         * Se completan desde el trait RegistraAuditoria del modelo.
         */
        Blueprint::macro('auditoria', function (): void {
            /** @var Blueprint $this */
            $this->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $this->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $this->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });

        /**
         * Columnas de un catálogo (App\Models\Catalogo): `$table->id(); $table->catalogo();`
         * Las columnas propias del catálogo se agregan antes o después de esta llamada.
         */
        Blueprint::macro('catalogo', function (): void {
            /** @var Blueprint $this */
            $this->string('nombre', 650);
            $this->string('codigo', 250)->nullable();
            $this->text('descripcion')->nullable();
            $this->boolean('activo')->default(true);
            $this->auditoria();
            $this->timestamps();
            $this->softDeletes();
        });

        // El correo de recuperación lleva a la pantalla del frontend, no a una ruta del backend.
        ResetPassword::createUrlUsing(fn ($usuario, string $token) => rtrim(config('app.frontend_url'), '/').'/restablecer-contrasena?'.http_build_query([
            'token' => $token,
            'email' => $usuario->getEmailForPasswordReset(),
        ]));

        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);

        Passport::enablePasswordGrant();
        Passport::tokensExpireIn(CarbonInterval::days(1));
        Passport::refreshTokensExpireIn(CarbonInterval::days(1));
        Passport::personalAccessTokensExpireIn(CarbonInterval::months(1));

        Scramble::afterOpenApiGenerated(function (OpenApi $openApi): void {
            $openApi->secure(SecurityScheme::http('bearer', 'JWT'));
        });
    }
}
