#!/usr/bin/env bash
set -e

echo "Attente de la disponibilité de MySQL..."
until php -r '
    try {
        new PDO("mysql:host=db;port=3306;dbname=mediatheque", "app", "app_password");
        exit(0);
    } catch (Throwable $e) {
        exit(1);
    }
'; do
    sleep 2
done
echo "MySQL est prêt."

mkdir -p var/cache var/log
chown -R www-data:www-data var

php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php bin/console app:reset-password

chown -R www-data:www-data var

exec "$@"
