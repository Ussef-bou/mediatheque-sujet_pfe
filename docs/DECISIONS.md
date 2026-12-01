# Journal des décisions et hypothèses



**1. Deux éditions d'un même roman sont-elles la même œuvre ?**
Non. Nous avons séparé l'`Oeuvre` (le contenu intellectuel, ex: "Le Petit Prince") de l'`Edition` (la publication physique, ex: Folio avec un ISBN précis). Deux éditions différentes pointent vers la même `Oeuvre`, ce qui permet de gérer les réservations par titre tout en gardant une unicité par ISBN pour les exemplaires.

**2. Un adhérent peut-il réserver un document disponible uniquement dans l'autre site ?**
Oui. L'application affiche la disponibilité par site. Un adhérent peut réserver une œuvre si les exemplaires de son site sont empruntés, même si l'autre site en a. Un transfert inter-sites (implémenté dans `TransferService`) sera alors nécessaire pour lui fournir le document.

**3. Combien de temps un document réservé reste-t-il mis de côté une fois revenu ?**
Nous avons fixé ce délai à **3 jours** (configurable via le paramètre `dureeRetraitJours` dans `ReservationService`). Si l'adhérent ne vient pas le chercher dans ce délai, la réservation passe au statut `EXPIREE` et le livre est proposé au prochain dans la file d'attente.

**4. Comment représenter les auteurs multiples, les traducteurs, les illustrateurs ?**
Pour des raisons de temps, nous avons fait le choix d'une relation `ManyToMany` simple entre `Oeuvre` et `Auteur`. Les rôles (traducteur, illustrateur) ne sont pas différenciés dans cette version (simplification assumée). Dans une version future, une entité intermédiaire `Contribution` avec un champ `role` serait ajoutée.

**5. Que faire quand Open Library renvoie des données incomplètes ou différentes de celles du catalogue ?**
Lors de l'import par ISBN, le service `OpenLibraryService` récupère les données. Si des champs sont manquants (ex: pas d'auteur renvoyé), le formulaire laisse ces champs vides pour que le bibliothécaire les complète manuellement. En cas de conflit d'ISBN (déjà existant en base), l'application empêche la création d'un doublon et propose de modifier l'édition existante.