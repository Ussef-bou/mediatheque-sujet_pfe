# Installation et lancement avec Docker

## Prérequis
- [Docker](https://www.docker.com/) et Docker Compose v2 installés.

## Lancement rapide

1. Depuis le dossier du projet (`projet/mediatheque`), construisez et démarrez les conteneurs en arrière-plan :
   ```bash
   docker compose up -d --build
   ```
   *(Lors des démarrages suivants, `docker compose up -d` suffit.)*

2. L'entrypoint attend automatiquement que MySQL 8 (`db`) soit prêt, exécute les migrations Doctrine (`doctrine:migrations:migrate`) et charge les données de démonstration (`doctrine:fixtures:load`).

3. Accédez à l'application dans votre navigateur :
   - Application web : http://localhost:8000
   - Catalogue public : http://localhost:8000/catalogue
   - Connexion : http://localhost:8000/login
   - Tableau de bord (Bibliothécaire) : http://localhost:8000/dashboard

## Commandes utiles

- Voir les journaux du conteneur applicatif :
  ```bash
  docker compose logs -f app
  ```
- Exécuter les tests PHPUnit dans le conteneur :
  ```bash
  docker compose exec app php bin/phpunit
  ```
- Arrêter les conteneurs (en conservant les données) :
  ```bash
  docker compose down
  ```
- Arrêter et réinitialiser la base de données :
  ```bash
  docker compose down -v
  ```
