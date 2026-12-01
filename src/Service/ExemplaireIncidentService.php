<?php

namespace App\Service;

use App\Entity\Exemplaire;
use App\Entity\HistoriqueEtatExemplaire;
use App\Entity\Reservation;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Enum\StatutPret;
use App\Enum\StatutReservation;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Gestion des incidents (perte / dégradation) et de l'historique des transitions d'un exemplaire.
 *
 * Transitions autorisées sur StatutExemplaire :
 * - DISPONIBLE    -> EMPRUNTE, RESERVE, EN_TRANSFERT, ENDOMMAGE, PERDU
 * - EMPRUNTE      -> DISPONIBLE, RESERVE, ENDOMMAGE, PERDU
 * - RESERVE       -> EMPRUNTE, DISPONIBLE, ENDOMMAGE, PERDU
 * - EN_TRANSFERT  -> DISPONIBLE, ENDOMMAGE, PERDU
 * - ENDOMMAGE     -> DISPONIBLE (réparation), PERDU
 * - PERDU         -> DISPONIBLE (retrouvé)
 */
class ExemplaireIncidentService
{
    use TransactionalTrait;

    public function __construct(
        private readonly ?EntityManagerInterface $entityManager = null,
        private readonly ?ReservationService $reservationService = null,
    ) {
    }

    public function signalerEndommage(
        Exemplaire $exemplaire,
        ?string $motif = null,
        ?\DateTimeInterface $date = null,
    ): Exemplaire {
        $now = $date ?? new \DateTimeImmutable();

        return $this->appliquerIncident(
            $exemplaire,
            EtatExemplaire::ABIME,
            StatutExemplaire::ENDOMMAGE,
            $motif ?? 'Exemplaire signalé endommagé',
            $now,
            fermerPretActif: true,
        );
    }

    public function signalerPerdu(
        Exemplaire $exemplaire,
        ?string $motif = null,
        ?\DateTimeInterface $date = null,
    ): Exemplaire {
        $now = $date ?? new \DateTimeImmutable();

        return $this->appliquerIncident(
            $exemplaire,
            EtatExemplaire::PERDU,
            StatutExemplaire::PERDU,
            $motif ?? 'Exemplaire signalé perdu',
            $now,
            fermerPretActif: true,
        );
    }

    public function remettreEnService(
        Exemplaire $exemplaire,
        EtatExemplaire $nouvelEtat = EtatExemplaire::BON,
        ?string $motif = null,
        ?\DateTimeInterface $date = null,
    ): Exemplaire {
        if (in_array($nouvelEtat, [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)) {
            throw new \DomainException("Impossible de remettre en service avec un état dégradé ou perdu.");
        }

        $statutActuel = $exemplaire->getStatut();
        if (!in_array($statutActuel, [StatutExemplaire::ENDOMMAGE, StatutExemplaire::PERDU], true)) {
            throw new \DomainException("Seul un exemplaire ENDOMMAGE ou PERDU peut être remis en service.");
        }

        $now = $date ?? new \DateTimeImmutable();

        return $this->executeInTransaction(function () use ($exemplaire, $nouvelEtat, $motif, $now): Exemplaire {
            $this->lockExemplaire($exemplaire);

            $ancienEtat = $exemplaire->getEtat() ?? EtatExemplaire::BON;
            $ancienStatut = $exemplaire->getStatut();

            $exemplaire
                ->setEtat($nouvelEtat)
                ->setStatut(StatutExemplaire::DISPONIBLE);

            $this->enregistrerHistorique(
                $exemplaire,
                $ancienEtat,
                $nouvelEtat,
                $ancienStatut,
                StatutExemplaire::DISPONIBLE,
                $motif ?? 'Remise en service de l\'exemplaire',
                $now
            );

            $this->reservationService?->attribuerProchaineReservationPourExemplaire($exemplaire, $now);

            return $exemplaire;
        });
    }

    private function appliquerIncident(
        Exemplaire $exemplaire,
        EtatExemplaire $nouvelEtat,
        StatutExemplaire $nouveauStatut,
        string $motif,
        \DateTimeInterface $now,
        bool $fermerPretActif,
    ): Exemplaire {
        $statutActuel = $exemplaire->getStatut();
        if ($statutActuel === StatutExemplaire::PERDU && $nouveauStatut === StatutExemplaire::ENDOMMAGE) {
            throw new \DomainException("Transition interdite : un exemplaire PERDU ne peut pas devenir ENDOMMAGE directement.");
        }
        if ($statutActuel === $nouveauStatut) {
            throw new \DomainException("L'exemplaire est déjà au statut {$nouveauStatut->value}.");
        }

        return $this->executeInTransaction(function () use ($exemplaire, $nouvelEtat, $nouveauStatut, $motif, $now, $fermerPretActif): Exemplaire {
            $this->lockExemplaire($exemplaire);

            $ancienEtat = $exemplaire->getEtat() ?? EtatExemplaire::BON;
            $ancienStatut = $exemplaire->getStatut();

            // 1. Gérer les prêts éventuellement associés
            if ($fermerPretActif) {
                foreach ($exemplaire->getPrets() as $pret) {
                    if ($pret->getStatut() === StatutPret::EN_COURS) {
                        $pret
                            ->setStatut(StatutPret::RENDU)
                            ->setDateRetourEffective(\DateTime::createFromInterface($now));
                    }
                }
            }

            // 2. Changer état physique et statut de disponibilité
            $exemplaire
                ->setEtat($nouvelEtat)
                ->setStatut($nouveauStatut);

            // 3. Préserver la cohérence des réservations en attente / servies liées à cet exemplaire
            $this->reconcilierReservations($exemplaire, $now);

            // 4. Conserver la trace dans l'historique
            $this->enregistrerHistorique(
                $exemplaire,
                $ancienEtat,
                $nouvelEtat,
                $ancienStatut,
                $nouveauStatut,
                $motif,
                $now
            );

            return $exemplaire;
        });
    }

    private function reconcilierReservations(Exemplaire $exemplaire, \DateTimeInterface $now): void
    {
        $edition = $exemplaire->getEdition();
        if ($edition === null) {
            return;
        }

        $reservations = array_merge(
            $edition->getReservations()->toArray(),
            $edition->getOeuvre()?->getReservations()->toArray() ?? []
        );

        $vues = [];
        foreach ($reservations as $reservation) {
            if (!$reservation instanceof Reservation || isset($vues[spl_object_id($reservation)])) {
                continue;
            }
            $vues[spl_object_id($reservation)] = true;

            if ($reservation->getStatut() === StatutReservation::SERVIE && $reservation->getExemplaireAttribue() === $exemplaire) {
                $reservation
                    ->setExemplaireAttribue(null)
                    ->setStatut(StatutReservation::EN_ATTENTE)
                    ->setDateExpiration(null);

                // Tenter de réaffecter un autre exemplaire disponible de la même édition
                foreach ($edition->getExemplaires() as $autre) {
                    if (
                        $autre !== $exemplaire
                        && $autre->getStatut() === StatutExemplaire::DISPONIBLE
                        && !in_array($autre->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)
                    ) {
                        $this->reservationService?->attribuerProchaineReservationPourExemplaire($autre, $now);
                        break;
                    }
                }
            }
        }
    }

    private function enregistrerHistorique(
        Exemplaire $exemplaire,
        EtatExemplaire $ancienEtat,
        EtatExemplaire $nouvelEtat,
        StatutExemplaire $ancienStatut,
        StatutExemplaire $nouveauStatut,
        string $motif,
        \DateTimeInterface $date,
    ): void {
        $historique = (new HistoriqueEtatExemplaire())
            ->setExemplaire($exemplaire)
            ->setAncienEtat($ancienEtat)
            ->setNouvelEtat($nouvelEtat)
            ->setAncienStatut($ancienStatut)
            ->setNouveauStatut($nouveauStatut)
            ->setMotif($motif)
            ->setDateEvenement($date);

        $exemplaire->addHistoriqueEtat($historique);
        $this->entityManager?->persist($historique);
    }

    private function lockExemplaire(Exemplaire $exemplaire): void
    {
        if ($this->entityManager !== null && $exemplaire->getId() !== null && $this->entityManager->contains($exemplaire)) {
            $this->entityManager->find(Exemplaire::class, $exemplaire->getId(), LockMode::PESSIMISTIC_WRITE);
        }
    }
}
