# Modèle de données et cas d'utilisation

## 1. Diagramme de classes des entités principales

```mermaid
classDiagram
    class Auteur {
        +int id
        +string nom
        +string prenom
    }

    class Oeuvre {
        +int id
        +string titre
        +int annee_parution
    }

    class Edition {
        +int id
        +string isbn
        +string editeur
    }

    class Exemplaire {
        +int id
        +string code_barre
        +EtatExemplaire etat
        +StatutExemplaire statut
        +Site site
    }

    class Formule {
        +int id
        +string nom
        +int quota_prets
        +int duree_pret_jours
        +int max_renouvellements
    }

    class Adherent {
        +int id
        +string numero_adherent
        +string email
        +array roles
        +string nom
        +string prenom
        +datetime date_inscription
        +bool actif
        +datetime date_expiration_abonnement
    }

    class Pret {
        +int id
        +datetime date_debut
        +datetime date_fin_prevue
        +datetime date_retour_effective
        +StatutPret statut
        +int nb_renouvellements
    }

    class Reservation {
        +int id
        +datetime date_reservation
        +datetime date_expiration
        +datetime date_annulation
        +StatutReservation statut
        +int position
    }

    Auteur "*" -- "*" Oeuvre : ecrit
    Oeuvre "1" -- "*" Edition : declinee en
    Edition "1" -- "*" Exemplaire : materialisee par
    Formule "1" -- "*" Adherent : souscrit
    Adherent "1" -- "*" Pret : effectue
    Exemplaire "1" -- "*" Pret : concerne
    Adherent "1" -- "*" Reservation : depose
    Oeuvre "1" -- "*" Reservation : porte sur
    Edition "0..1" -- "*" Reservation : cible optionnelle
    Exemplaire "0..1" -- "*" Reservation : attribue a
```

---

## 2. Diagramme de cas d'utilisation par rôle

```mermaid
flowchart LR
    subgraph Visiteur["Visiteur (Anonyme)"]
        V1["Consulter l'accueil"]
        V2["Rechercher dans le catalogue"]
        V3["Consulter une fiche document"]
        V4["Se connecter"]
    end

    subgraph Adherent["Adhérent (ROLE_MEMBER / ROLE_ADHERENT)"]
        A1["Consulter son espace personnel"]
        A2["Réserver un document indisponible"]
        A3["Renouveler un prêt actif"]
        A4["Annuler une réservation"]
        A5["Consulter ses pénalités"]
    end

    subgraph Bibliothecaire["Bibliothécaire (ROLE_LIBRARIAN / ROLE_BIBLIOTHECAIRE)"]
        B1["Consulter le tableau de bord KPI"]
        B2["Rechercher un adhérent et ses pénalités"]
        B3["Enregistrer un prêt ou un retour"]
        B4["Gérer la file des réservations"]
        B5["Consulter les retards"]
        B6["Signaler exemplaire perdu ou endommagé"]
        B7["Piloter les transferts inter-sites"]
        B8["Rechercher par ISBN sur Open Library"]
        B9["Gérer le catalogue CRUD"]
    end

    V1 --> V2 --> V3
    V4 -.->|Authentification| Adherent
    Adherent -.->|Hiérarchie des rôles| Bibliothecaire
```

---

## 3. Explication des relations clés

- **Séparation `Oeuvre` / `Edition` / `Exemplaire` (modèle FRBR simplifié) :**
  - `Oeuvre` porte le contenu intellectuel abstrait (titre, année de parution, auteurs). Deux éditions de poche ou reliées d'un même roman partagent la même `Oeuvre`.
  - `Edition` porte les attributs bibliographiques propres à une publication (`isbn` unique sur 13 caractères, `editeur`).
  - `Exemplaire` représente l'objet physique présent en rayon (`code_barre` unique, `site` `SITE_A` ou `SITE_B`, état physique `EtatExemplaire` et statut de circulation `StatutExemplaire`).
  - Cette séparation permet à un usager de consulter toutes les éditions d'une œuvre au catalogue, de réserver une édition (ou l'œuvre) lorsqu'aucun exemplaire n'est disponible, tout en suivant individuellement l'emprunt, les incidents et les transferts de chaque copie physique.
- **Relation `ManyToMany` directe `Auteur` ↔ `Oeuvre` :** évite une table pivot `Contribution` superflue dans le périmètre du challenge (décision documentée dans `docs/DECISIONS.md`).
- **Relation `Formule` → `Adherent` :** centralise les règles d'emprunt (`quota_prets`, `duree_pret_jours`, `max_renouvellements`) par type d'abonnement (`Étudiant`, `Standard`, `Premium`).
- **Entités périphériques de traçabilité :** `Pret` est lié en `OneToOne` unique à `Penalite` (empêchant toute double facturation d'un même retard), tandis que `Exemplaire` conserve ses historiques de dégradation/perte via `HistoriqueEtatExemplaire` et ses mouvements entre sites via `Transfert`.
