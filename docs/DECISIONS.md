# Décisions de conception — Gestion d'un réseau de médiathèques

## 1. Modèle des contributeurs
Relation directe ManyToMany entre Auteur et Oeuvre. Pas de table Contribution (simplification pour tenir les délais).

## 2. Gestion des médiathèques
Deux sites fixes représentés par l'Enum Site (SITE_A, SITE_B). Pas d'entité Mediatheque.

## 3. Identification des adhérents
Chaque adhérent a un `numero_adherent` unique et obligatoire.

## 4. Gestion du retard
Statut Pret : EN_COURS, RENDU. Le retard est calculé via les dates.

## 5. Quota des formules
`quota_prets` = nombre max d'emprunts simultanés.
