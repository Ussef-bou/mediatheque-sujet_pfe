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

adherent_count=$(php -r '
    $parts = parse_url(getenv("DATABASE_URL"));
    $dsn = sprintf(
        "mysql:host=%s;port=%d;dbname=%s",
        $parts["host"],
        $parts["port"] ?? 3306,
        ltrim($parts["path"], "/")
    );
    $pdo = new PDO($dsn, rawurldecode($parts["user"]), rawurldecode($parts["pass"]));
    echo $pdo->query("SELECT COUNT(*) FROM adherent")->fetchColumn();
')

if [ "$adherent_count" -eq 0 ]; then
    echo "Base vide : chargement des fixtures de démonstration..."
    php bin/console doctrine:fixtures:load --no-interaction
else
    echo "Données existantes détectées : les fixtures ne seront pas rechargées."
fi

chown -R www-data:www-data var

exec "$@"
