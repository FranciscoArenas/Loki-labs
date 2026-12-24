#!/usr/bin/env bash
set -euo pipefail
export MSYS_NO_PATHCONV=1

NODE_IMAGE="node:22.12.0-alpine3.21"
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
HOST_DIR="$(command -v cygpath >/dev/null 2>&1 && cygpath -m "$PROJECT_DIR" || echo "$PROJECT_DIR")"

usage() {
  cat <<EOF
Uso: ./setup.sh [opción]

Opciones:
  --build   Construye imágenes, levanta app/nginx/mysql, instala dependencias, migra/seed y compila Vue
  --up      Levanta los contenedores (app, nginx, mysql)
  --down    Detiene y elimina los contenedores
  --seed    Ejecuta migraciones y seeders en MySQL
  --test    Ejecuta Pint, PHPStan, PHPUnit, ESLint y Prettier dentro de Docker
  --sonar   Levanta SonarQube Community (perfil opcional)
  --help    Muestra esta ayuda
EOF
}

ensure_env() {
  if [ ! -f "$PROJECT_DIR/.env" ]; then
    cp "$PROJECT_DIR/.env.example" "$PROJECT_DIR/.env"
    echo "[OK] .env creado desde .env.example"
  fi
}

case "${1:-}" in
  --build)
    ensure_env
    docker compose up -d --build app nginx mysql
    docker compose exec -T app chmod -R 777 storage bootstrap/cache
    docker compose exec -T app composer install --no-interaction
    docker compose exec -T app php artisan key:generate --ansi
    docker compose exec -T app php artisan storage:link --force || true
    docker compose exec -T app php artisan migrate --seed --force
    docker run --rm -v "$HOST_DIR:/app" -w /app "$NODE_IMAGE" sh -c "npm ci && npm run build:laravel"
    echo "[OK] ConstrucKIT listo en http://localhost:8000"
    ;;
  --up)
    ensure_env
    docker compose up -d app nginx mysql
    docker compose exec -T app chmod -R 777 storage bootstrap/cache
    ;;
  --down)
    docker compose down
    ;;
  --seed)
    docker compose exec -T app php artisan migrate --seed --force
    ;;
  --test)
    docker compose exec -T app ./vendor/bin/pint --test
    docker compose exec -T app ./vendor/bin/phpstan analyse --memory-limit=512M
    docker compose exec -T app php artisan test
    docker run --rm -v "$HOST_DIR:/app" -w /app "$NODE_IMAGE" sh -c "npm run lint && npm run format:check"
    ;;
  --sonar)
    docker compose --profile sonar up -d
    ;;
  --help|-h|"")
    usage
    ;;
  *)
    echo "[ERROR] Opción desconocida: $1"
    usage
    exit 1
    ;;
esac
