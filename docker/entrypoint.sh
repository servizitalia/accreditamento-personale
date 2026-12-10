#!/bin/sh
set -e

PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

php bin/console doctrine:schema:update --force --no-interaction
php bin/console app:seed-documenti-demo --no-interaction
php bin/console cache:warmup

exec apache2-foreground
