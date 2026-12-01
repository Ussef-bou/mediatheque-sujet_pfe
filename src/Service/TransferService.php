<?php

namespace App\Service;

use App\Entity\Exemplaire;
use App\Entity\Transfert;
use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutExemplaire;
use App\Enum\StatutTransfert;
use App\Repository\TransfertRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Gestion des transferts inter-sites (Site A <-> Site B) avec verrouillage transactionnel.
 */
class TransferService
{
    use TransactionalTrait;

    public function __construct(
        private readonly ?EntityManagerInterface $entityManager = null,
        private readonly ?TransfertRepository $transfertRepository = null,
        private readonly ?ReservationService $reservationService = null,
    ) {
    }

    public function demanderTransfert(
        Exemplaire $exemplaire,
        Site $siteDestination,
        ?\DateTimeInterface $dateDemande = null,
    ): Transfert {
        $now = $dateDemande ?? new \DateTimeImmutable();

        return $this->executeInTransaction(function () use ($exemplaire, $siteDestination, $now): Transfert {
            if ($this->entityManager !== null && $exemplaire->getId() !== null && $this->entityManager->contains($exemplaire)) {
                $this->entityManager->find(Exemplaire::class, $exemplaire->getId(), LockMode::PESSIMISTIC_WRITE);
            }

            $siteOrigine = $exemplaire->getSite();
            if ($siteOrigine === null) {
                throw new \DomainException("L'exemplaire ne possède pas de site d'origine.");
            }

            if ($siteOrigine === $siteDestination) {
                throw new \DomainException("Transfert incohérent : l'exemplaire se trouve déjà sur {$siteDestination->value}.");
            }

            if (in_array($exemplaire->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)) {
                throw new \DomainException("Un exemplaire abîmé ou perdu ne peut pas être transféré.");
            }

            if ($exemplaire->getStatut() !== StatutExemplaire::DISPONIBLE) {
                throw new \DomainException("L'exemplaire doit être DISPONIBLE pour être transféré (statut actuel : {$exemplaire->getStatut()->value}).");
            }

            foreach ($exemplaire->getTransferts() as $existant) {
                if (in_array($existant->getStatut(), [StatutTransfert::DEMANDE, StatutTransfert::EXPEDIE], true)) {
                    throw new \DomainException("Un transfert actif existe déjà pour cet exemplaire.");
                }
            }

            if ($this->transfertRepository !== null && $exemplaire->getId() !== null) {
                if ($this->transfertRepository->findActifByExemplaire($exemplaire) !== null) {
                    throw new \DomainException("Un transfert actif existe déjà pour cet exemplaire.");
                }
            }

            $transfert = (new Transfert())
                ->setExemplaire($exemplaire)
                ->setSiteOrigine($siteOrigine)
                ->setSiteDestination($siteDestination)
                ->setDateDemande($now)
                ->setStatut(StatutTransfert::DEMANDE);

            $exemplaire
                ->setStatut(StatutExemplaire::EN_TRANSFERT)
                ->addTransfert($transfert);

            $this->entityManager?->persist($transfert);

            return $transfert;
        });
    }

    public function expedierTransfert(Transfert $transfert, ?\DateTimeInterface $dateExpedition = null): Transfert
    {
        if ($transfert->getStatut() !== StatutTransfert::DEMANDE) {
            throw new \DomainException("Seul un transfert au statut DEMANDE peut être expédié.");
        }

        $now = $dateExpedition ?? new \DateTimeImmutable();

        return $this->executeInTransaction(function () use ($transfert, $now): Transfert {
            $transfert
                ->setStatut(StatutTransfert::EXPEDIE)
                ->setDateExpedition($now);

            return $transfert;
        });
    }

    public function recevoirTransfert(Transfert $transfert, ?\DateTimeInterface $dateReception = null): Transfert
    {
        if ($transfert->getStatut() !== StatutTransfert::EXPEDIE) {
            throw new \DomainException("Seul un transfert au statut EXPEDIE peut être réceptionné.");
        }

        $now = $dateReception ?? new \DateTimeImmutable();

        return $this->executeInTransaction(function () use ($transfert, $now): Transfert {
            $exemplaire = $transfert->getExemplaire();
            if ($exemplaire === null || $transfert->getSiteDestination() === null) {
                throw new \DomainException("Transfert invalide : exemplaire ou site de destination manquant.");
            }

            if ($this->entityManager !== null && $exemplaire->getId() !== null && $this->entityManager->contains($exemplaire)) {
                $this->entityManager->find(Exemplaire::class, $exemplaire->getId(), LockMode::PESSIMISTIC_WRITE);
            }

            $transfert
                ->setStatut(StatutTransfert::RECU)
                ->setDateReception($now);

            $exemplaire
                ->setSite($transfert->getSiteDestination())
                ->setStatut(StatutExemplaire::DISPONIBLE);

            if ($this->reservationService !== null) {
                $this->reservationService->attribuerProchaineReservationPourExemplaire($exemplaire, $now);
            }

            return $transfert;
        });
    }

    public function annulerTransfert(Transfert $transfert): Transfert
    {
        if ($transfert->getStatut() !== StatutTransfert::DEMANDE) {
            throw new \DomainException("Seul un transfert au statut DEMANDE (non encore expédié) peut être annulé.");
        }

        return $this->executeInTransaction(function () use ($transfert): Transfert {
            $transfert->setStatut(StatutTransfert::ANNULE);

            $exemplaire = $transfert->getExemplaire();
            if ($exemplaire !== null && $exemplaire->getStatut() === StatutExemplaire::EN_TRANSFERT) {
                $exemplaire->setStatut(StatutExemplaire::DISPONIBLE);
            }

            return $transfert;
        });
    }
}
