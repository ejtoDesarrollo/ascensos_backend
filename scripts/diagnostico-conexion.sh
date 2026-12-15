#!/usr/bin/env bash
# Diagnóstico: «No se pudo conectar con el servidor» al iniciar sesión en Ascensos.
# Uso (en Ubuntu/WSL, desde la carpeta backend):  bash scripts/diagnostico-conexion.sh
# Detecta solo la carpeta del proyecto (la que contiene backend/ y frontend/); también se le puede pasar como argumento.
# Lee los datos de backend/.env; no muestra claves. Copie TODA la salida y envíela.

BASE="${1:-$(cd "$(dirname "$0")/../.." && pwd)}"
ENV="$BASE/backend/.env"
ok()   { echo "  [OK]    $*"; }
mal()  { echo "  [FALLA] $*"; }
info() { echo "  [info]  $*"; }

valor() { grep -E "^$1=" "$ENV" 2>/dev/null | tail -1 | cut -d= -f2- | tr -d '"' | tr -d '\r'; }

echo "== 0. Equipo"
info "IP de este equipo (Windows): $(ipconfig.exe 2>/dev/null | grep -a 'IPv4' | grep -aoE '([0-9]{1,3}\.){3}[0-9]{1,3}' | tr '\n' ' ')"
info "Ruta de Windows hacia 192.168.190.156 (saltos):"
tracert.exe -d -h 5 -w 800 192.168.190.156 2>/dev/null | grep -aE '^\s+[0-9]+ ' | tr -d '\r' | sed 's/^/          /'
[ -f "$ENV" ] && ok "existe $ENV" || { mal "no existe $ENV"; exit 1; }

HOST=$(valor DB_HOST); PUERTO=$(valor DB_PORT); BD=$(valor DB_DATABASE); USR=$(valor DB_USERNAME)
info "backend/.env apunta a: host=$HOST puerto=$PUERTO base=$BD usuario=$USR"
[ "$BD" = "ascenso2" ] || mal "DB_DATABASE no es ascenso2 (¿cambió el .env?)"
[ -n "$(valor PASSPORT_PASSWORD_CLIENT_ID)" ] && info "PASSPORT_PASSWORD_CLIENT_ID=$(valor PASSPORT_PASSWORD_CLIENT_ID)" || mal "falta PASSPORT_PASSWORD_CLIENT_ID"

echo "== 1. Docker de Ascensos"
docker ps --format '{{.Names}} {{.Status}}' | grep -i ascensos || mal "no hay contenedores de Ascensos corriendo (docker compose up -d)"
PHP=$(docker ps --format '{{.Names}}' | grep -i 'ascensos.*php' | head -1)
[ -n "$PHP" ] && ok "contenedor php: $PHP" || { mal "no está el contenedor php"; exit 1; }

echo "== 2. Red: ¿llega al servidor $HOST:$PUERTO?"
timeout 5 bash -c "echo > /dev/tcp/$HOST/$PUERTO" 2>/dev/null && ok "desde WSL llega" || mal "desde WSL NO llega (red, firewall del servidor o VPN)"
docker exec "$PHP" php -r "echo @fsockopen('$HOST', $PUERTO, \$e, \$s, 5) ? '  [OK]    desde el contenedor php llega'.PHP_EOL : '  [FALLA] desde el contenedor php NO llega: '.\$s.PHP_EOL;"

echo "== 3. Laravel contra la base"
docker exec "$PHP" php artisan config:clear >/dev/null 2>&1
docker exec "$PHP" php artisan db:show 2>&1 | grep -E "Database|Host|Tables|ERROR|SQLSTATE" | sed 's/^/  /'
docker exec "$PHP" php artisan migrate:status 2>&1 | grep -ciE "pending|pendiente" | sed 's/^/  migraciones pendientes en su código: /'

echo "== 4. Llaves de Passport"
docker exec "$PHP" sh -c 'ls storage/oauth-private.key storage/oauth-public.key >/dev/null 2>&1' && ok "llaves presentes" || mal "faltan llaves: docker compose exec php php artisan passport:keys"

echo "== 4b. Frontend"
FENV="$BASE/frontend/.env"
if [ -f "$FENV" ]; then
  API=$(grep -E '^VITE_API_BASE_URL=' "$FENV" | cut -d= -f2- | tr -d '\r')
  [ "$API" = "/api-v1" ] && ok "VITE_API_BASE_URL=/api-v1" || mal "VITE_API_BASE_URL=$API (debe ser /api-v1; luego: docker compose restart node)"
else
  mal "no existe frontend/.env: cp frontend/.env.example frontend/.env y docker compose restart node"
fi

echo "== 5. La API responde"
CODIGO=$(curl -s -o /tmp/resp.txt -w '%{http_code}' -X POST http://localhost:8100/api-v1/auth/token \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"email":"diagnostico@prueba.test","password":"x"}')
info "POST /api-v1/auth/token con usuario inexistente → HTTP $CODIGO (lo esperado es 400 o 401)"
[ "$CODIGO" = "400" ] || [ "$CODIGO" = "401" ] || [ "$CODIGO" = "422" ] && ok "la API responde" || { mal "respuesta inesperada:"; head -c 400 /tmp/resp.txt; echo; }

echo "== 6. Último error del backend"
docker exec "$PHP" sh -c 'grep -a "\.ERROR" storage/logs/laravel.log 2>/dev/null | tail -2 | cut -c1-400' | sed 's/^/  /'
echo "== fin"
