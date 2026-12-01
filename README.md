# Réseau de Médiathèques — Application de Gestion (Symfony 7.4)

Application web de gestion d'un réseau de deux médiathèques (**Site A** et **Site B**), développée avec **Symfony 7.4** et **PHP 8.4** dans le cadre du challenge PFE EMC.

---

## Présentation, contexte et objectifs

Ce projet modélise et automatise la gestion quotidienne d'un réseau multi-sites de médiathèques :
- Mettre à disposition des usagers un **catalogue public** consultable en ligne avec disponibilité réelle des exemplaires par site.
- Offrir aux **adhérents** un espace personnel sécurisé (suivi des prêts, renouvellements, réservations, pénalités).
- Fournir aux **bibliothécaires** et **administrateurs** des interfaces complètes pour gérer les emprunts, retours, réservations en file d'attente, retards, pénalités, incidents sur exemplaires, transferts inter-sites, enrichissement ISBN via Open Library et statistiques décisionnelles.

---

## Stack technique

| Composant | Technologie |
| :--- | :--- |
| Framework backend | Symfony `7.4.25` |
| Langage | PHP `8.4.28` |
| Base de données | MySQL `8.0` + Doctrine ORM `3.8` & Migrations `4.0` |
| Client HTTP externe | `symfony/http-client` (API Open Library) |
| Moteur de templates & UI | Twig + Bootstrap `5.3.3` & Bootstrap Icons `1.11.3` (CDN) |
| Tests automatisés | PHPUnit `13.4.8` (`WebTestCase` & tests unitaires) |
| Conteneurisation | Docker (`php:8.4-apache`) & Docker Compose (`app` + `db`) |

---

## Architecture globale

L'application suit une architecture en couches **MVC + Services métier + Repositories** :

- **Couche Présentation (`src/Controller/`, `src/Form/`, `templates/`)** : contrôleurs Symfony protégés par `#[IsGranted]` et `security.yaml`, formulaires typés (`FormType`) et vues Twig héritant de `templates/base.html.twig`.
- **Couche Domaine (`src/Entity/`, `src/Enum/`)** : entités Doctrine mappées par attributs PHP 8 et énumérations typées (`EtatExemplaire`, `StatutExemplaire`, `Site`, `StatutPret`, `StatutReservation`, `StatutTransfert`).
- **Couche Services Métier (`src/Service/`)** : règles métier encapsulées, transactions Doctrine (`TransactionalTrait`) et verrous pessimistes MySQL (`LockMode::PESSIMISTIC_WRITE` / `SELECT ... FOR UPDATE`) pour prévenir les accès concurrents.
- **Couche Accès aux Données (`src/Repository/`)** : requêtes DQL optimisées (`COUNT`, `GROUP BY`, `NOT EXISTS`, `Paginator`).

---

## Fonctionnalités implémentées

- **Catalogue public & fiche document (`/catalogue`, `/catalogue/{id}`)** : liste paginée, recherche multi-critères (titre, auteur, ISBN), disponibilité réelle par site (hors exemplaires `ABIME` / `PERDU`) et bouton de réservation adhérent lorsque aucun exemplaire n'est disponible.
- **Authentification & gestion des rôles (`/login`, `/logout`)** : connexion par email/mot de passe sur l'entité `Adherent`, hiérarchie `ROLE_ADMIN` → `ROLE_LIBRARIAN` → `ROLE_MEMBER` (avec rétrocompatibilité `ROLE_BIBLIOTHECAIRE` / `ROLE_ADHERENT`).
- **Espace Adhérent (`/espace`)** : consultation strictement limitée à l'utilisateur connecté (prêts en cours/passés, renouvellement d'un prêt, annulation d'une réservation, consultation des pénalités).
- **Prêts, retours & renouvellements (`/pret`, `LoanService`)** : contrôle d'abonnement, de quota par formule et d'état d'exemplaire ; retour atomique avec calcul de pénalité et attribution prioritaire aux réservations en attente ; renouvellement encadré.
- **Réservations FIFO (`/reservation`, `ReservationService`)** : file d'attente chronologique (`position`, `date_reservation`), traitement prioritaire, annulation et expiration avec réattribution automatique.
- **Retards & pénalités (`/retard`, `PenaliteService`, `PenaltyService`)** : détection des retours en retard, calcul configurable (`0,50 €/jour` par défaut, délai de grâce et plafond configurables dans `config/services.yaml`), idempotence garantie par contrainte unique sur `pret_id`.
- **Suivi des adhérents (`/bibliothecaire/adherents`)** : recherche par numéro, nom, prénom ou e-mail et consultation de l'historique des prêts et pénalités.
- **Incidents sur exemplaires (`/bibliothecaire/incidents`, `ExemplaireIncidentService`)** : signalement `ENDOMMAGE` / `PERDU`, remise en service, clôture des prêts associés, réconciliation des réservations et historisation complète (`HistoriqueEtatExemplaire`).
- **Transferts inter-sites (`/bibliothecaire/transferts`, `TransferService`)** : cycle `DEMANDE` → `EXPEDIE` → `RECU` / `ANNULE` entre `SITE_A` et `SITE_B`, exemplaire bloqué en statut `EN_TRANSFERT` pendant le transit, prévention des transferts incohérents ou simultanés.
- **Intégration Open Library (`/admin/openlibrary/recherche`, `OpenLibraryService`)** : recherche par ISBN sur l'API publique Open Library avec résolution des auteurs.
- **Tableau de bord statistiques (`/dashboard`, `/admin`)** : 9 KPIs calculés en DQL (total exemplaires, exemplaires disponibles, emprunts actifs, retards, réservations en attente, adhérents actifs, top documents empruntés, documents jamais empruntés, répartition par site).
- **CRUD d'administration (`/admin/*`)** : gestion des œuvres, auteurs, éditions, exemplaires, adhérents et formules.

---

## Niveaux du challenge atteints

| Niveau | Périmètre | Statut |
| :--- | :--- | :--- |
| **Niveau 1** | Modèle de données (Enums, 8 entités, migrations, documentation `docs/DECISIONS.md`) et Fixtures | ✅ Atteint |
| **Niveau 2** | Services métier (`EmpruntService`, `ReservationService`, `PenaliteService`) et tests unitaires | ✅ Atteint |
| **Niveau 3** | Authentification, rôles, CRUD d'administration, interfaces métier, Dashboard, navigation Bootstrap | ✅ Atteint |
| **Niveau 4** | Intégration API externe Open Library (`/admin/openlibrary/recherche`) + tests `MockHttpClient` | ✅ Atteint |
| **Niveau 5** | Conteneurisation Docker (`Dockerfile`, `compose.yaml`, `entrypoint.sh`, `.env.docker`, `INSTALL.md`) | ✅ Atteint |
| **Consolidation** | Cycle complet `LoanService`, `PenaltyService`, `ExemplaireIncidentService`, `TransferService`, DQL KPIs | ✅ Atteint |

---

## Structure des dossiers

```text
projet/mediatheque/
├── config/                  # Configuration Symfony (security.yaml, services.yaml, packages/)
├── docs/                    # Documentation d'architecture, modèles Mermaid et revue technique
├── migrations/              # Migrations Doctrine ORM
├── public/                  # Point d'entrée HTTP (index.php)
├── src/
│   ├── Command/             # Commande CLI (app:reset-password)
│   ├── Controller/          # Contrôleurs publics, adhérent, bibliothécaire et admin
│   ├── DataFixtures/        # Jeu de données de démonstration (AppFixtures)
│   ├── Entity/              # Entités Doctrine (11 entités)
│   ├── Enum/                # Enums PHP 8.4 (6 énumérations)
│   ├── Form/                # Formulaires Symfony (FormType)
│   ├── Repository/          # Repositories Doctrine et requêtes DQL
│   └── Service/             # Services métier et trait transactionnel
├── templates/               # Vues Twig Bootstrap 5
├── tests/                   # Tests unitaires (Service/) et fonctionnels (Controller/)
├── compose.yaml             # Stack Docker Compose (app + db)
├── Dockerfile               # Image PHP 8.4 + Apache
├── entrypoint.sh            # Attente MySQL, migrations, fixtures et mot de passe initial
└── INSTALL.md               # Guide d'installation Docker détaillé
```

---

## Installation et lancement

### 1. Via Docker (recommandé)

```bash
cd projet/mediatheque
docker compose up -d --build
```

L'entrypoint attend MySQL, applique les migrations et charge les fixtures uniquement à la première initialisation de la base. Les comptes de démonstration sont listés dans [INSTALL.md](INSTALL.md).
L'application est accessible sur `http://localhost:8000` (voir [INSTALL.md](INSTALL.md)).

### 2. En local (sans Docker)

Prérequis : PHP 8.4 (`pdo_mysql`, `mbstring`, `intl`, `zip`, `xml`), Composer 2 et MySQL 8.

```bash
cd projet/mediatheque
composer install
# Configurer DATABASE_URL dans .env.local
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
php bin/console app:reset-password
symfony server:start   # ou php -S 127.0.0.1:8000 -t public
```

---

## Exécution des tests

Créer et migrer la base de test (à faire une seule fois) :

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test -n
```

Lancer la suite complète PHPUnit (**45 tests, 143 assertions**) :

```bash
php bin/phpunit
```

*(Sous Windows, si `mbstring` n'est pas activé dans `php.ini`, utiliser `php -d extension=mbstring bin/phpunit`.)*

---
## Comptes de démonstration

Pour tester l'application, utilisez les comptes suivants (créés automatiquement par les fixtures) :

| Rôle | Email | Mot de passe | Accès |
|------|-------|--------------|-------|
| **Bibliothécaire** | `adherent01@mediatheque.fr` | `password` | Dashboard, Prêts, Réservations, Transferts, Open Library |
| **Administrateur** | `adherent02@mediatheque.fr` | `password` | Accès bibliothécaire et fonctions d'administration |
| **Adhérent** | `adherent03@mediatheque.fr` | `password` | Catalogue, Espace Adhérent, Réservations |
## Limites connues et améliorations futures

- **Données de test HTTP en base :** les tests fonctionnels dans `SecurityControllerTest` vérifient les statuts d'accès et redirections ; les scénarios HTTP complets des formulaires métier (`PretController`, `TransfertController`, `ExemplaireIncidentController`) et les tests de concurrence réelle multi-processus sur MySQL restent à ajouter.
- **Hachage de mot de passe dans le CRUD `Adherent` :** le back-office généré (`AdherentController`) n'applique pas encore `UserPasswordHasherInterface` lors de la création/édition manuelle d'un adhérent (la commande `app:reset-password` est utilisée pour initialiser le compte bibliothécaire).
- **Consolidation des services Niveau 2 :** `EmpruntService` et `PenaliteService` ont été conservés pour rétrocompatibilité à côté de `LoanService` et `PenaltyService` ; une unification/dépréciation propre peut être envisagée.
- **Production & observabilité :** `.env.docker` et `compose.yaml` utilisent des secrets de démonstration ; en production, basculer sur `APP_ENV=prod`, injecter des secrets dédiés et ajouter un cache sur les appels `OpenLibraryService`.
- **Notifications :** envoi d'e-mails (Symfony Mailer) lors de la mise à disposition d'une réservation (`SERVIE`) ou d'un rappel avant échéance de prêt.
