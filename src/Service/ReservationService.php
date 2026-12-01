<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Oeuvre;
use App\Entity\Reservation;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    use TransactionalTrait;

    public function __construct(
        private readonly ?EntityManagerInterface $entityManager = null,
        private readonly int $dureeRetraitJours = 3,
    ) {
    }

    /**
     * Méthode conservée pour compatibilité Niveau 2 : réserve au niveau d'une œuvre.
     */
    public function reserver(Adherent $adherent, Oeuvre $oeuvre, ?\DateTimeInterface $dateCreation = null): Reservation
    {
        return $this->executeInTransaction(function () use ($adherent, $oeuvre, $dateCreation): Reservation {
            $this->verifierAbsenceReservationActive($adherent, $oeuvre);

            $position = $oeuvre->getReservations()->count() + 1;
            $date = \DateTime::createFromInterface($dateCreation ?? new \DateTimeImmutable());

            $reservation = (new Reservation())
                ->setAdherent($adherent)
                ->setOeuvre($oeuvre)
                ->setDateReservation($date)
                ->setPosition($position)
                ->setStatut(StatutReservation::EN_ATTENTE);

            $adherent->addReservation($reservation);
            $oeuvre->addReservation($reservation);

            $this->entityManager?->persist($reservation);

            return $reservation;
        });
    }

    /**
     * Réserve une édition spécifique lorsque aucun exemplaire de cette édition n'est immédiatement disponible.
     */
    public function reserverEdition(
        Adherent $adherent,
        Edition $edition,
        ?\DateTimeInterface $dateCreation = null,
    ): Reservation {
        $maintenant = $dateCreation ?? new \DateTimeImmutable();

        if (!$adherent->estAbonnementValide($maintenant)) {
            throw new \DomainException("L'abonnement de l'adhérent est invalide ou expiré.");
        }

        $oeuvre = $edition->getOeuvre();
        if ($oeuvre === null) {
            throw new \DomainException("L'édition n'est rattachée à aucune œuvre.");
        }

        // Règle de disponibilité : on ne réserve pas une édition si un exemplaire physique est déjà disponible au prêt
        foreach ($edition->getExemplaires() as $exemplaire) {
            if (
                $exemplaire->getStatut() === StatutExemplaire::DISPONIBLE
                && !in_array($exemplaire->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)
            ) {
                throw new \DomainException("Un exemplaire de cette édition est disponible : veuillez l'emprunter directement.");
            }
        }

        return $this->executeInTransaction(function () use ($adherent, $edition, $oeuvre, $maintenant): Reservation {
            if ($this->entityManager !== null && $edition->getId() !== null && $this->entityManager->contains($edition)) {
                $this->entityManager->find(Edition::class, $edition->getId(), LockMode::PESSIMISTIC_WRITE);
            }

            $this->verifierAbsenceReservationActive($adherent, $oeuvre, $edition);

            $reservationsExistantes = $edition->getReservations()->count() > 0
                ? $edition->getReservations()->count()
                : $oeuvre->getReservations()->count();

            $reservation = (new Reservation())
                ->setAdherent($adherent)
                ->setOeuvre($oeuvre)
                ->setEdition($edition)
                ->setDateReservation(\DateTime::createFromInterface($maintenant))
                ->setPosition($reservationsExistantes + 1)
                ->setStatut(StatutReservation::EN_ATTENTE);

            $adherent->addReservation($reservation);
            $oeuvre->addReservation($reservation);
            $edition->addReservation($reservation);

            $this->entityManager?->persist($reservation);

            return $reservation;
        });
    }

    /**
     * Identifie le prochain adhérent prioritaire en attente pour une édition ou une œuvre.
     */
    public function identifierProchainAdherentPrioritaire(Edition|Oeuvre $cible): ?Reservation
    {
        $enAttente = [];

        if ($cible instanceof Edition) {
            $oeuvre = $cible->getOeuvre();
            $dejaVus = [];

            foreach ($cible->getReservations() as $reservation) {
                if ($reservation->getStatut() === StatutReservation::EN_ATTENTE) {
                    $enAttente[] = $reservation;
                    $dejaVus[spl_object_id($reservation)] = true;
                }
            }

            if ($oeuvre !== null) {
                foreach ($oeuvre->getReservations() as $reservation) {
                    if (
                        !isset($dejaVus[spl_object_id($reservation)])
                        && $reservation->getStatut() === StatutReservation::EN_ATTENTE
                        && ($reservation->getEdition() === null || $reservation->getEdition() === $cible)
                    ) {
                        $enAttente[] = $reservation;
                    }
                }
            }
        } else {
            foreach ($cible->getReservations() as $reservation) {
                if ($reservation->getStatut() === StatutReservation::EN_ATTENTE) {
                    $enAttente[] = $reservation;
                }
            }
        }

        if ($enAttente === []) {
            return null;
        }

        usort($enAttente, static function (Reservation $a, Reservation $b): int {
            $cmpPos = ($a->getPosition() ?? PHP_INT_MAX) <=> ($b->getPosition() ?? PHP_INT_MAX);
            if ($cmpPos !== 0) {
                return $cmpPos;
            }

            $cmpDate = $a->getDateReservation() <=> $b->getDateReservation();
            if ($cmpDate !== 0) {
                return $cmpDate;
            }

            return ($a->getId() ?? 0) <=> ($b->getId() ?? 0);
        });

        return $enAttente[0];
    }

    /**
     * Traite la file d'attente d'une œuvre (sans affectation d'exemplaire, compatibilité Niveau 2).
     */
    public function traiterFileAttente(Oeuvre $oeuvre): ?Reservation
    {
        return $this->executeInTransaction(function () use ($oeuvre): ?Reservation {
            if ($this->entityManager !== null && $oeuvre->getId() !== null && $this->entityManager->contains($oeuvre)) {
                $this->entityManager->find(Oeuvre::class, $oeuvre->getId(), LockMode::PESSIMISTIC_WRITE);
            }

            $premiere = $this->identifierProchainAdherentPrioritaire($oeuvre);
            if ($premiere === null) {
                return null;
            }

            $premiere->setStatut(StatutReservation::SERVIE);

            return $premiere;
        });
    }

    /**
     * Attribue atomiquement un exemplaire rendu/libéré à la prochaine réservation prioritaire,
     * ou remet l'exemplaire DISPONIBLE s'il n'y a aucune réservation en attente.
     */
    public function attribuerProchaineReservationPourExemplaire(
        Exemplaire $exemplaire,
        ?\DateTimeInterface $maintenant = null,
    ): ?Reservation {
        $now = $maintenant ?? new \DateTimeImmutable();

        return $this->executeInTransaction(function () use ($exemplaire, $now): ?Reservation {
            if ($this->entityManager !== null && $exemplaire->getId() !== null && $this->entityManager->contains($exemplaire)) {
                $this->entityManager->find(Exemplaire::class, $exemplaire->getId(), LockMode::PESSIMISTIC_WRITE);
            }

            if (in_array($exemplaire->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)) {
                return null;
            }

            $cible = $exemplaire->getEdition();
            if ($cible === null) {
                $exemplaire->setStatut(StatutExemplaire::DISPONIBLE);

                return null;
            }

            $prochaine = $this->identifierProchainAdherentPrioritaire($cible);
            if ($prochaine === null) {
                $exemplaire->setStatut(StatutExemplaire::DISPONIBLE);

                return null;
            }

            if ($this->entityManager !== null && $prochaine->getId() !== null && $this->entityManager->contains($prochaine)) {
                $this->entityManager->find(Reservation::class, $prochaine->getId(), LockMode::PESSIMISTIC_WRITE);
            }

            $expiration = \DateTime::createFromInterface($now)->modify(sprintf('+%d days', $this->dureeRetraitJours));
            $prochaine
                ->setStatut(StatutReservation::SERVIE)
                ->setExemplaireAttribue($exemplaire)
                ->setDateExpiration($expiration);

            $exemplaire->setStatut(StatutExemplaire::RESERVE);

            return $prochaine;
        });
    }

    /**
     * Annule une réservation et libère/réattribue l'exemplaire si celui-ci lui était réservé.
     */
    public function annulerReservation(Reservation $reservation, ?\DateTimeInterface $dateAnnulation = null): Reservation
    {
        if (!in_array($reservation->getStatut(), [StatutReservation::EN_ATTENTE, StatutReservation::SERVIE], true)) {
            throw new \DomainException("Seule une réservation EN_ATTENTE ou SERVIE peut être annulée.");
        }

        $now = $dateAnnulation ?? new \DateTimeImmutable();

        return $this->executeInTransaction(function () use ($reservation, $now): Reservation {
            $exemplaire = $reservation->getExemplaireAttribue();

            $reservation
                ->setStatut(StatutReservation::ANNULEE)
                ->setDateAnnulation($now)
                ->setExemplaireAttribue(null);

            if ($exemplaire !== null && $exemplaire->getStatut() === StatutExemplaire::RESERVE) {
                $this->attribuerProchaineReservationPourExemplaire($exemplaire, $now);
            }

            return $reservation;
        });
    }

    /**
     * Expire une réservation dépassée et réattribue immédiatement son exemplaire au prochain adhérent.
     */
    public function expirerReservation(Reservation $reservation, ?\DateTimeInterface $maintenant = null): ?Reservation
    {
        $now = $maintenant ?? new \DateTimeImmutable();
        $expiration = $reservation->getDateExpiration();

        if (
            $expiration === null
            || $expiration >= $now
            || !in_array($reservation->getStatut(), [StatutReservation::EN_ATTENTE, StatutReservation::SERVIE], true)
        ) {
            return null;
        }

        return $this->executeInTransaction(function () use ($reservation, $now): ?Reservation {
            $exemplaire = $reservation->getExemplaireAttribue();

            $reservation
                ->setStatut(StatutReservation::EXPIREE)
                ->setExemplaireAttribue(null);

            if ($exemplaire !== null && $exemplaire->getStatut() === StatutExemplaire::RESERVE) {
                return $this->attribuerProchaineReservationPourExemplaire($exemplaire, $now);
            }

            return null;
        });
    }

    /**
     * Expire en masse toutes les réservations dépassées en base de données.
     */
    public function expirerReservations(?\DateTimeInterface $maintenant = null): int
    {
        if ($this->entityManager === null) {
            throw new \LogicException('EntityManagerInterface est requis pour expirer les réservations en base.');
        }

        $now = $maintenant ?? new \DateTimeImmutable();
        $repo = $this->entityManager->getRepository(Reservation::class);

        $candidates = $repo->createQueryBuilder('r')
            ->andWhere('r.statut IN (:statuts)')
            ->andWhere('r.date_expiration IS NOT NULL')
            ->andWhere('r.date_expiration < :now')
            ->setParameter('statuts', [StatutReservation::EN_ATTENTE, StatutReservation::SERVIE])
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        $count = 0;
        $this->executeInTransaction(function () use ($candidates, $now, &$count): void {
            foreach ($candidates as $reservation) {
                $this->expirerReservation($reservation, $now);
                $count++;
            }
        });

        return $count;
    }

    private function verifierAbsenceReservationActive(
        Adherent $adherent,
        Oeuvre $oeuvre,
        ?Edition $edition = null,
    ): void {
        $collections = [$oeuvre->getReservations(), $adherent->getReservations()];
        if ($edition !== null) {
            $collections[] = $edition->getReservations();
        }

        foreach ($collections as $collection) {
            foreach ($collection as $existante) {
                if (!in_array($existante->getStatut(), [StatutReservation::EN_ATTENTE, StatutReservation::SERVIE], true)) {
                    continue;
                }
                if ($existante->getAdherent() !== $adherent) {
                    continue;
                }
                if ($edition !== null && $existante->getEdition() !== null) {
                    if ($existante->getEdition() === $edition) {
                        throw new \DomainException("L'adhérent possède déjà une réservation en attente pour cette édition.");
                    }
                } elseif ($existante->getOeuvre() === $oeuvre) {
                    throw new \DomainException("L'adhérent possède déjà une réservation en attente pour cette œuvre.");
                }
            }
        }
    }
}
