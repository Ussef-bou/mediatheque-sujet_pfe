<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Exemplaire;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Enum\StatutPret;
use App\Enum\StatutReservation;
use App\Enum\StatutTransfert;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Orchestrateur du cycle de vie des emprunts (emprunt, retour, renouvellement).
 * Utilise des transactions Doctrine et des verrous pessimistes (FOR UPDATE sous MySQL)
 * pour garantir l'atomicité et prévenir les accès concurrents.
 */
class LoanService
{
    use TransactionalTrait;

    public function __construct(
        private readonly ?EntityManagerInterface $entityManager = null,
        private readonly ?PenaltyService $penaltyService = null,
        private readonly ?ReservationService $reservationService = null,
        private readonly int $defaultMaxRenouvellements = 2,
    ) {
    }

    public function emprunter(
        Adherent|int $adherentOrId,
        Exemplaire|int $exemplaireOrId,
        ?\DateTimeInterface $dateDebut = null,
    ): Pret {
        $debut = \DateTime::createFromInterface($dateDebut ?? new \DateTimeImmutable());

        return $this->executeInTransaction(function () use ($adherentOrId, $exemplaireOrId, $debut): Pret {
            $adherent = $this->resolveAndLockAdherent($adherentOrId);
            $exemplaire = $this->resolveAndLockExemplaire($exemplaireOrId);

            if (!$adherent->estAbonnementValide($debut)) {
                throw new \DomainException("L'abonnement de l'adhérent est invalide ou expiré.");
            }

            $formule = $adherent->getFormule();
            $pretsActifs = 0;
            foreach ($adherent->getPrets() as $pretExistant) {
                if ($pretExistant->getStatut() === StatutPret::EN_COURS) {
                    $pretsActifs++;
                }
            }

            if ($pretsActifs >= $formule->getQuotaPrets()) {
                throw new \DomainException("Le quota d'emprunts de l'adhérent est atteint.");
            }

            if (in_array($exemplaire->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)) {
                throw new \DomainException("L'exemplaire n'est pas empruntable (état physique : {$exemplaire->getEtat()->value}).");
            }

            foreach ($exemplaire->getPrets() as $pretExistant) {
                if ($pretExistant->getStatut() === StatutPret::EN_COURS) {
                    throw new \DomainException("L'exemplaire fait déjà l'objet d'un emprunt en cours.");
                }
            }

            $reservationHonoree = null;
            if ($exemplaire->getStatut() === StatutExemplaire::RESERVE) {
                $reservationHonoree = $this->trouverReservationServiePourExemplaire($exemplaire, $adherent);
                if ($reservationHonoree === null) {
                    throw new \DomainException("Cet exemplaire est réservé pour un autre adhérent.");
                }
            } elseif ($exemplaire->getStatut() !== StatutExemplaire::DISPONIBLE) {
                throw new \DomainException("L'exemplaire n'est pas disponible (statut : {$exemplaire->getStatut()->value}).");
            }

            $dateFinPrevue = (clone $debut)->modify(sprintf('+%d days', $formule->getDureePretJours()));

            $pret = (new Pret())
                ->setAdherent($adherent)
                ->setExemplaire($exemplaire)
                ->setDateDebut($debut)
                ->setDateFinPrevue($dateFinPrevue)
                ->setStatut(StatutPret::EN_COURS)
                ->setNbRenouvellements(0);

            $adherent->addPret($pret);
            $exemplaire->addPret($pret);
            $exemplaire->setStatut(StatutExemplaire::EMPRUNTE);

            if ($reservationHonoree !== null) {
                $reservationHonoree->setExemplaireAttribue(null);
            }

            $this->entityManager?->persist($pret);

            return $pret;
        });
    }

    public function retourner(Pret|int $pretOrId, ?\DateTimeInterface $dateRetour = null): Pret
    {
        $retour = \DateTime::createFromInterface($dateRetour ?? new \DateTimeImmutable());

        return $this->executeInTransaction(function () use ($pretOrId, $retour): Pret {
            $pret = $this->resolveAndLockPret($pretOrId);

            if ($pret->getStatut() !== StatutPret::EN_COURS) {
                throw new \DomainException("Impossible de retourner un emprunt qui n'est plus actif.");
            }

            $exemplaire = $pret->getExemplaire();
            if ($exemplaire !== null && $this->entityManager !== null && $exemplaire->getId() !== null && $this->entityManager->contains($exemplaire)) {
                $this->entityManager->find(Exemplaire::class, $exemplaire->getId(), LockMode::PESSIMISTIC_WRITE);
            }

            $pret
                ->setDateRetourEffective($retour)
                ->setStatut(StatutPret::RENDU);

            $this->penaltyService?->calculerEtEnregistrerPenalite($pret, $retour, false);

            if ($exemplaire !== null) {
                if ($this->reservationService !== null) {
                    $this->reservationService->attribuerProchaineReservationPourExemplaire($exemplaire, $retour);
                } elseif (!in_array($exemplaire->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)) {
                    $exemplaire->setStatut(StatutExemplaire::DISPONIBLE);
                }
            }

            return $pret;
        });
    }

    public function renouveler(Pret|int $pretOrId, ?\DateTimeInterface $dateDemande = null): Pret
    {
        $demande = $dateDemande ?? new \DateTimeImmutable();

        return $this->executeInTransaction(function () use ($pretOrId, $demande): Pret {
            $pret = $this->resolveAndLockPret($pretOrId);

            if ($pret->getStatut() !== StatutPret::EN_COURS) {
                throw new \DomainException("Seul un emprunt actif peut être renouvelé.");
            }

            $adherent = $pret->getAdherent();
            if ($adherent === null || !$adherent->estAbonnementValide($demande)) {
                throw new \DomainException("L'abonnement de l'adhérent est invalide ou expiré.");
            }

            $dateFinPrevue = $pret->getDateFinPrevue();
            if ($dateFinPrevue === null) {
                throw new \DomainException("L'emprunt ne possède pas de date de fin prévue.");
            }

            $utc = new \DateTimeZone('UTC');
            $jourDemande = new \DateTimeImmutable($demande->format('Y-m-d'), $utc);
            $jourFinPrevue = new \DateTimeImmutable($dateFinPrevue->format('Y-m-d'), $utc);
            if ($jourDemande > $jourFinPrevue) {
                throw new \DomainException("Un emprunt déjà en retard ne peut pas être renouvelé.");
            }

            $formule = $adherent->getFormule();
            $maxRenouvellements = $formule?->getMaxRenouvellements() ?? $this->defaultMaxRenouvellements;
            if ($pret->getNbRenouvellements() >= $maxRenouvellements) {
                throw new \DomainException("Le nombre maximal de renouvellements autorisés ({$maxRenouvellements}) est atteint.");
            }

            $exemplaire = $pret->getExemplaire();
            if ($exemplaire === null) {
                throw new \DomainException("Aucun exemplaire associé à cet emprunt.");
            }

            if (in_array($exemplaire->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)) {
                throw new \DomainException("Un exemplaire abîmé ou perdu ne peut pas être renouvelé.");
            }

            if ($exemplaire->getStatut() !== StatutExemplaire::EMPRUNTE) {
                throw new \DomainException("L'exemplaire n'est pas dans un état autorisant le renouvellement.");
            }

            foreach ($exemplaire->getTransferts() as $transfert) {
                if (in_array($transfert->getStatut(), [StatutTransfert::DEMANDE, StatutTransfert::EXPEDIE], true)) {
                    throw new \DomainException("L'exemplaire fait l'objet d'un transfert en cours.");
                }
            }

            if ($this->reservationService !== null && $exemplaire->getEdition() !== null) {
                $reservationPrioritaire = $this->reservationService->identifierProchainAdherentPrioritaire($exemplaire->getEdition());
                if ($reservationPrioritaire !== null && $reservationPrioritaire->getAdherent() !== $adherent) {
                    throw new \DomainException("Renouvellement refusé : une réservation prioritaire est en attente.");
                }
            }

            $duree = $formule->getDureePretJours();
            $nouvelleFin = (clone $dateFinPrevue)->modify(sprintf('+%d days', $duree));

            $pret
                ->setDateFinPrevue($nouvelleFin)
                ->incrementerRenouvellements();

            return $pret;
        });
    }

    private function resolveAndLockAdherent(Adherent|int $adherentOrId): Adherent
    {
        if (is_int($adherentOrId)) {
            if ($this->entityManager === null) {
                throw new \LogicException('EntityManagerInterface est requis pour charger un adhérent par ID.');
            }
            $adherent = $this->entityManager->find(Adherent::class, $adherentOrId, LockMode::PESSIMISTIC_WRITE);
            if ($adherent === null) {
                throw new \DomainException("L'adhérent #{$adherentOrId} est introuvable.");
            }

            return $adherent;
        }

        if ($this->entityManager !== null && $adherentOrId->getId() !== null && $this->entityManager->contains($adherentOrId)) {
            $locked = $this->entityManager->find(Adherent::class, $adherentOrId->getId(), LockMode::PESSIMISTIC_WRITE);

            return $locked ?? $adherentOrId;
        }

        return $adherentOrId;
    }

    private function resolveAndLockExemplaire(Exemplaire|int $exemplaireOrId): Exemplaire
    {
        if (is_int($exemplaireOrId)) {
            if ($this->entityManager === null) {
                throw new \LogicException('EntityManagerInterface est requis pour charger un exemplaire par ID.');
            }
            $exemplaire = $this->entityManager->find(Exemplaire::class, $exemplaireOrId, LockMode::PESSIMISTIC_WRITE);
            if ($exemplaire === null) {
                throw new \DomainException("L'exemplaire #{$exemplaireOrId} est introuvable.");
            }

            return $exemplaire;
        }

        if ($this->entityManager !== null && $exemplaireOrId->getId() !== null && $this->entityManager->contains($exemplaireOrId)) {
            $locked = $this->entityManager->find(Exemplaire::class, $exemplaireOrId->getId(), LockMode::PESSIMISTIC_WRITE);

            return $locked ?? $exemplaireOrId;
        }

        return $exemplaireOrId;
    }

    private function resolveAndLockPret(Pret|int $pretOrId): Pret
    {
        if (is_int($pretOrId)) {
            if ($this->entityManager === null) {
                throw new \LogicException('EntityManagerInterface est requis pour charger un emprunt par ID.');
            }
            $pret = $this->entityManager->find(Pret::class, $pretOrId, LockMode::PESSIMISTIC_WRITE);
            if ($pret === null) {
                throw new \DomainException("L'emprunt #{$pretOrId} est introuvable.");
            }

            return $pret;
        }

        if ($this->entityManager !== null && $pretOrId->getId() !== null && $this->entityManager->contains($pretOrId)) {
            $locked = $this->entityManager->find(Pret::class, $pretOrId->getId(), LockMode::PESSIMISTIC_WRITE);

            return $locked ?? $pretOrId;
        }

        return $pretOrId;
    }

    private function trouverReservationServiePourExemplaire(Exemplaire $exemplaire, Adherent $adherent): ?Reservation
    {
        $edition = $exemplaire->getEdition();
        if ($edition === null) {
            return null;
        }

        foreach ($adherent->getReservations() as $reservation) {
            if ($reservation->getStatut() !== StatutReservation::SERVIE) {
                continue;
            }
            if ($reservation->getExemplaireAttribue() === $exemplaire) {
                return $reservation;
            }
            if ($reservation->getExemplaireAttribue() === null && ($reservation->getEdition() === $edition || $reservation->getOeuvre() === $edition->getOeuvre())) {
                return $reservation;
            }
        }

        return null;
    }
}
