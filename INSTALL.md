# Installation Docker

## Prérequis

- Git.
- Docker Desktop (Windows/macOS) ou Docker Engine (Linux).
- Docker Compose v2 (`docker compose`, intégré à Docker Desktop).

## Installation depuis zéro

1. Cloner le dépôt et entrer dans le dossier du projet :

   ```bash
   git clone https://github.com/Ussef-bou/mediatheque-sujet_pfe.git
   cd mediatheque-sujet_pfe
   ```

2. Vérifier que Docker est démarré. Compose charge les variables applicatives
   depuis `.env.docker` (pas depuis `.env.local`) ; `APP_ENV`, `APP_SECRET` et
   `DATABASE_URL` y sont déjà configurés pour le service MySQL défini dans
   `compose.yaml`. Aucune modification n'est nécessaire pour une installation
   locale. Si vous changez les identifiants MySQL, mettez aussi à jour
   `DATABASE_URL` dans `.env.docker`. N'utilisez pas ces secrets de démonstration
   en production.

3. Construire et démarrer toute la stack :

   ```bash
   docker compose up -d --build
   ```

   Cette commande démarre MySQL 8 et l'application PHP 8.4/Symfony avec Apache.
   Le conteneur applicatif attend le healthcheck MySQL, applique les migrations
   Doctrine, puis charge `AppFixtures` uniquement si la table des adhérents est
   vide. Les redémarrages suivants conservent les données et ne rechargent pas
   les fixtures.

4. Suivre l'initialisation, puis ouvrir l'application :

   ```bash
   docker compose logs -f app
   ```

   - Application : <http://localhost:8000>
   - Catalogue : <http://localhost:8000/catalogue>
   - Connexion : <http://localhost:8000/login>

## Comptes de démonstration

Les trois comptes ci-dessous sont créés par `AppFixtures`. Le mot de passe est
`password` pour chacun.

| Profil | Identifiant (email) | Mot de passe |
|---|---|---|
| Adhérent | `adherent03@mediatheque.fr` | `password` |
| Bibliothécaire | `adherent01@mediatheque.fr` | `password` |
| Administrateur | `adherent02@mediatheque.fr` | `password` |

Ces comptes sont destinés à la démonstration locale. Ne réutilisez pas ces
identifiants ni les secrets de `compose.yaml` en production.

## Commandes utiles

```bash
# État et journaux des services
docker compose ps
docker compose logs -f app
docker compose logs -f db

# Exécuter les tests PHPUnit dans le conteneur
docker compose exec app php bin/phpunit

# Recharger manuellement les fixtures (efface les données actuelles)
docker compose exec app php bin/console doctrine:fixtures:load --no-interaction

# Arrêter les conteneurs en conservant la base
docker compose down

# Réinitialiser complètement la base puis recréer la stack
docker compose down -v
docker compose up -d --build
```

## Dépannage

- **Port 8000 ou 3307 déjà utilisé :** arrêtez le service qui l'occupe, ou
  modifiez le port hôte correspondant dans `compose.yaml` (à gauche des deux-points
  dans `8000:80` et `3307:3306`), puis relancez `docker compose up -d`.
- **MySQL n'est pas encore prêt :** le démarrage de l'application attend son
  healthcheck. Consultez `docker compose ps` et `docker compose logs -f db`, puis
  `docker compose logs -f app`. Si MySQL échoue durablement, vérifiez l'espace
  disque et les journaux avant de supprimer les données avec `docker compose down -v`.
- **Erreur de permissions sur `var/` :** l'entrypoint crée `var/cache` et `var/log`
  et attribue `var/` à `www-data`. Après un changement manuel de propriétaire,
  redémarrez l'application avec `docker compose restart app`. Ne montez pas `var/`
  depuis l'hôte sans adapter ses permissions.
- **L'application ne répond pas après le lancement :** vérifiez
  `docker compose ps`, attendez que l'initialisation soit terminée dans les logs
  d'`app`, et confirmez que Docker Desktop/Engine est en cours d'exécution.
