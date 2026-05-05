#!/usr/bin/env bash
set -euo pipefail

echo "Running base backend tests (excluding candidate group)..."
docker run --rm -v "$(pwd):/app" -w /app php:7.4-cli sh -lc '
  apt-get update >/dev/null &&
  apt-get install -y git unzip libsqlite3-dev >/dev/null &&
  docker-php-ext-install pdo pdo_sqlite >/dev/null &&
  cp /usr/local/bin/php /usr/local/bin/php82 &&
  curl -sS https://getcomposer.org/installer | php >/dev/null &&
  php composer.phar install --no-interaction >/dev/null &&
  php artisan test --exclude-group=candidate
'

echo "Running candidate backend tests..."
docker run --rm -v "$(pwd):/app" -w /app php:7.4-cli sh -lc '
  apt-get update >/dev/null &&
  apt-get install -y git unzip libsqlite3-dev >/dev/null &&
  docker-php-ext-install pdo pdo_sqlite >/dev/null &&
  curl -sS https://getcomposer.org/installer | php >/dev/null &&
  php composer.phar install --no-interaction >/dev/null &&
  php artisan test --group=candidate
'

echo "Running frontend candidate tests..."
(
  cd frontend
  npm install >/dev/null
  npm run test -- --runInBand
)

echo "Candidate evaluation checks completed."
