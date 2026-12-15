# Instalación del backend base (startup)

API REST en **Laravel 13** con **Passport** (OAuth2) y **spatie/permission**, sobre **PostgreSQL**. Documentación de la API
en `/docs/api` (Scramble). Es la base de la que se copia el backend de cada sistema DGAFE (`<sistema>backend.test`);
su frontend hermano es `startup-frontend`.

## Qué trae
- Inicio de sesión (OAuth2, renovación de token) y cuenta del usuario: perfil, cambio y recuperación de contraseña por
  correo, preferencias de interfaz.
- Administración de usuarios, roles, permisos y menú (permisos `modulo.accion`, guard `api`).
- Roles: `SuperAdmin`, `administrador`, `responsable`, `operador`. `responsable` y `operador` empiezan sin permisos.
- Piezas listas para usar: `ApiTrait` (filtros, orden, paginación), auditoría (`RegistraAuditoria`), archivos privados
  (`Archivo`, permisos `archivos.*`) y **catálogos genéricos** (se registran en `config/catalogos.php`).

## Requisitos
- PHP 8.3 o superior (el entorno de desarrollo usa 8.4) con `pdo_pgsql`, `mbstring`, `zip`, `intl`, `bcmath`,
  `fileinfo`, `xml` y `dom`.
- Composer 2 y PostgreSQL 16 o superior (en desarrollo, 18).
- Un servidor de correo SMTP (en desarrollo, Mailpit).

## Pasos

```bash
git clone <URL-del-repositorio> startup
cd startup
composer install
cp .env.example .env
php artisan key:generate
```

Edite `.env`: `APP_NAME`, `APP_URL`, `DB_*` (la base debe existir vacía), `MAIL_*`, `FRONTEND_URL` (a donde apuntan los
enlaces del correo) y `CORS_ALLOWED_ORIGINS` (orígenes del frontend, separados por coma).

```bash
php artisan migrate --seed          # tablas, roles, permisos, menú y el usuario superadmin

# Llaves y cliente de OAuth2 (las llaves NO se guardan en el repositorio ni en el .env.example)
php artisan passport:keys
php artisan passport:client --password --no-interaction
#   Copie el «Client ID» y el «Client secret» a .env:
#     PASSPORT_PASSWORD_CLIENT_ID=...
#     PASSPORT_PASSWORD_CLIENT_SECRET=...
php artisan config:clear
```

El seeder crea `superadmin@emi.edu.bo` (la contraseña está en `database/seeders/DatabaseSeeder.php`): **cámbiela** al
instalar en un servidor real.

## Comprobar (pruebas en PostgreSQL)

Las pruebas usan PostgreSQL, igual que el sistema, en dos bases **locales** que se borran y recrean en cada corrida:
`ascensos_testing` y `ascensos_legado_testing` (esta simula la base de origen del importador). Créelas una vez:

```bash
docker compose exec postgres createdb -U ascensos ascensos_testing
docker compose exec postgres createdb -U ascensos ascensos_legado_testing
```

Cree `backend/.env.testing` (no se sube a git) copiando su `.env` con la base **local** (`DB_HOST=postgres`, usuario y clave
de `docker/.env`) y `APP_ENV=testing`. `phpunit.xml` fuerza `DB_DATABASE=ascensos_testing`.

```bash
php artisan test
```

Candado: `tests/TestCase.php` detiene las pruebas si la base no termina en `_testing` o el host no es local
(`postgres`, `127.0.0.1`, `localhost`). Así nunca tocan la base compartida del servidor.

## Crear el backend de un sistema nuevo
Ver `Documentacion/07-Reconstruccion/08-receta-nuevo-sistema.md`: copiar esta carpeta a `<sistema>backend.test`, crear su
base y su `.env`, registrar sus catálogos en `config/catalogos.php`, sus permisos en `PermissionSeeder` y su menú en
`MenuItemSeeder`.

## Producción
- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, contraseñas reales en `DB_*`.
- Detrás de un proxy inverso (nginx) configure `TrustProxies`.
- SMTP real para el correo de recuperación; copias de seguridad de la base y de `storage/app/private` (archivos).

## Datos de prueba (seeders)

1. En `.env` define `SUPERADMIN_PASSWORD=<la contraseña que quieras>`. Si la dejas vacía, `db:seed` genera una y la muestra una sola vez.
2. `php artisan migrate --seed` crea roles, permisos, menú, el usuario `superadmin@emi.edu.bo` y deja cargado el reglamento 2025
   (47 tiempos de servicio y 301 requisitos) con `Reglamento2025Seeder`, que se puede repetir sin duplicar.
3. El **texto** del reglamento (para ver los capítulos en la pantalla de Reglamento) no está en el repositorio porque es RESERVADO.
   Pídelo por un canal privado y cárgalo con `php artisan reglamentos:cargar-texto <carpeta> --anio=2025 ...`.
   Los requisitos y tiempos funcionan sin él.
