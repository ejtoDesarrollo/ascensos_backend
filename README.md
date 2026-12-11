# StartUp API

> **Instalar en otro equipo:** ver [INSTALACION.md](INSTALACION.md).

API REST construida con Laravel 12 y autenticación OAuth2 mediante Laravel Passport.

---

## Requisitos

- PHP >= 8.2
- Composer
- SQLite (o MySQL/PostgreSQL si se configura)
- Node.js >= 18 (opcional, solo si se trabaja con assets frontend)

---

## Instalación

### 1. Clonar el repositorio y limpiar historial git

Si vas a subir este proyecto a un repositorio propio, elimina el historial de git existente:

```bash
rm -rf .git
git init
git add .
git commit -m "Initial commit"
```

### 2. Copiar el archivo de entorno

```bash
cp .env.example .env
```

### 3. Configurar variables de entorno

Abre `.env` y ajusta al menos las siguientes variables según tu entorno:

```env
APP_NAME="StartUp"
APP_URL=http://tu-dominio-o-ip

# Para producción
APP_ENV=production
APP_DEBUG=false

# CORS: define los orígenes permitidos (separados por coma)
# Usa * para permitir todos (solo recomendado en desarrollo)
CORS_ALLOWED_ORIGINS=http://tu-frontend.com,http://otro-origen.com
CORS_SUPPORTS_CREDENTIALS=false
```

> Si usas MySQL en lugar de SQLite, descomenta y configura las variables `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`, y cambia `DB_CONNECTION=mysql`.

### 4. Instalar dependencias

```bash
composer install
```

### 5. Generar clave de aplicación

```bash
php artisan key:generate
```

### 6. Ejecutar migraciones y seeders

```bash
php artisan migrate:fresh --seed
```

### 7. Crear el cliente OAuth2 de Password Grant (Passport)

```bash
php artisan passport:client --password --no-interaction
```

La salida mostrará algo similar a:

```
Password grant client created successfully.
Client ID: 1
Client secret: abc123...
```

Copia esos valores al `.env`:

```env
PASSPORT_PASSWORD_CLIENT_ID=<Client ID>
PASSPORT_PASSWORD_CLIENT_SECRET=<Client secret>
```

### 8. (Opcional) Instalar dependencias frontend

```bash
npm install && npm run build
```

---

## Autenticación

La API usa OAuth2 con el flujo **Password Grant**. Para obtener un token:

```http
POST /api-v1/auth/token
Content-Type: application/json

{
    "email": "usuario@ejemplo.com",
    "password": "contraseña"
}
```

Respuesta:

```json
{
    "token_type": "Bearer",
    "access_token": "...",
    "refresh_token": "..."
}
```

Usa el `access_token` en el header `Authorization` para las rutas protegidas:

```http
Authorization: Bearer <access_token>
```

---

## Autenticación social (Google, Microsoft, AGETIC)

El backend soporta autenticación mediante proveedores externos. El flujo es el siguiente:

```
Frontend  →  inicia OAuth con el proveedor (Google / Microsoft / AGETIC)
          →  obtiene un access_token del proveedor
          →  POST /api-v1/auth/social/{proveedor}  { "access_token": "..." }
Backend   →  valida el token contra el endpoint userinfo del proveedor
          →  crea o encuentra el usuario en la base de datos
          ←  devuelve un token Passport estándar
Frontend  →  usa ese token como Bearer en las siguientes peticiones
```

### Rutas disponibles

| Método | Ruta | Proveedor |
|--------|------|-----------|
| POST | `/api-v1/auth/social/google` | Google |
| POST | `/api-v1/auth/social/microsoft` | Microsoft |
| POST | `/api-v1/auth/social/agetic` | Ciudadanía Digital (AGETIC Bolivia) |

### Ejemplo de request

```http
POST /api-v1/auth/social/google
Content-Type: application/json

{
    "access_token": "<token obtenido por el frontend desde Google>"
}
```

Respuesta:

```json
{
    "token_type": "Bearer",
    "access_token": "<token Passport para usar en esta API>"
}
```

---

## Integración con AGETIC — Ciudadanía Digital

Para habilitar el login con Ciudadanía Digital, debes registrar tu aplicación ante AGETIC. Ellos te entregarán:

| Dato | Descripción | Dónde se usa |
|------|-------------|--------------|
| `client_id` | Identifica tu aplicación | **Frontend** — para iniciar el flujo OAuth |
| `client_secret` | Secreto de tu aplicación | **Frontend** (o backend si usas Authorization Code flow) |
| **Authorization URL** | URL donde el usuario inicia sesión con su CI | **Frontend** — redirige al usuario aquí |
| **Token URL** | URL para canjear el código por un access_token | **Frontend** — llama aquí tras el login |
| **Userinfo URL** | URL para validar el token y obtener datos del usuario | **Backend** — configura en `.env` |
| **Scopes disponibles** | Qué datos puedes solicitar (nombre, CI, email, etc.) | **Frontend** — se declaran al iniciar el flujo |

### Configuración en el backend

Una vez que AGETIC te provea la `userinfo_url`, actualiza tu `.env`:

```env
AGETIC_USERINFO_URL=https://url-que-provea-agetic.gob.bo/openid/userinfo
```

### Consideración importante: AGETIC puede no usar email

El sistema de Ciudadanía Digital está basado en **Cédula de Identidad (CI)**, no en correo electrónico. Es posible que el endpoint userinfo devuelva campos como `ci` en lugar de `email`.

En ese caso se debe ajustar el método `extractUserData` del enum `SocialProvider` (`app/Enums/SocialProvider.php`) para mapear correctamente los campos que AGETIC devuelva:

```php
// Ajustar según el payload real de AGETIC
self::Agetic => [
    'id'    => $data['sub'],
    'name'  => $data['name'] ?? ($data['given_name'].' '.$data['family_name']),
    'email' => $data['email'] ?? $data['ci'].'@ciudadania.gob.bo', // ejemplo si no hay email
],
```

> Solicita a AGETIC un ejemplo del payload que devuelve su userinfo endpoint antes de ajustar este código.

---

## Rutas principales

| Método | Ruta | Descripción |
|--------|------|-------------|
| POST | `/api-v1/auth/token` | Obtener token de acceso |
| GET | `/api-v1/auth/me` | Datos del usuario autenticado |
| POST | `/api-v1/auth/refresh` | Refrescar token |
| POST | `/api-v1/auth/logout` | Cerrar sesión |

Documentación interactiva disponible en `/docs/api`.

---

## CORS

La configuración CORS se controla desde `config/cors.php` mediante variables de entorno:

| Variable | Descripción | Ejemplo |
|----------|-------------|---------|
| `CORS_ALLOWED_ORIGINS` | Orígenes permitidos (separados por coma) | `https://app.com,https://admin.com` |
| `CORS_SUPPORTS_CREDENTIALS` | Permitir cookies/credenciales | `false` |

> En desarrollo puedes usar `CORS_ALLOWED_ORIGINS=*`. En producción especifica siempre los orígenes exactos.

---

## Comandos utiles

```bash
# Listar todas las rutas
php artisan route:list

# Limpiar caché
php artisan optimize:clear

# Ejecutar tests
php artisan test --compact
```
