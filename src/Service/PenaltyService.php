<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Enum\StatutPret;
use App\Repository\PenaliteRepository;
use App\Repository\PretRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de gestion financière et d'historisation des pénalités de retard.
 *
 * Règle par défaut (configurable via config/services.yaml) :
 * - Délai de grâce : 0 jour (configurable via $joursGrace).
 * - Tarif journalier : 0,50 € par jour de retard facturé (configurable via $tarifJournalier).
 * - Plafond optionnel : null par défaut (illimité).
 */
class PenaltyService
{
    public function __construct(
        private readonly ?EntityManagerInterface $entityManager = null,
        private readonly ?PretRepository $pretRepository = null,
        private readonly ?PenaliteRepository $penaliteRepository = null,
        private readonly PenaliteService $penaliteService = new PenaliteService(),
        private readonly float $tarifJournalier = 0.50,
        private readonly int $joursGrace = 0,
        private readonly ?float $plafond = null,
    ) {
        if ($tarifJournalier < 0 || $joursGrace < 0 || ($plafond !== null && $plafond < 0)) {
            throw new \InvalidArgumentException('Les paramètres de pénalité ne peuvent pas être négatifs.');
        }
    }

    /**
     * Identifie tous les emprunts déjà rendus ayant dépassé leur date de fin prévue (au niveau du jour).
     *
     * @return Pret[]
     */
    public function identifierEmpruntsRendusEnRetard(): array
    {
        if ($this->pretRepository === null) {
            throw new \LogicException('PretRepository est requis pour interroger les emprunts en base.');
        }

        $pretsRendus = $this->pretRepository->findBy(['statut' => StatutPret::RENDU]);

        return array_values(array_filter(
            $pretsRendus,
            fn (Pret $pret): bool => $this->penaliteService->calculerJoursRetard($pret) > 0
        ));
    }

    public function calculerMontant(int $joursRetard): float
    {
        if ($joursRetard <= $this->joursGrace) {
            return 0.0;
        }

        $joursFactures = $joursRetard - $this->joursGrace;
        $montant = round($joursFactures * $this->tarifJournalier, 2);

        if ($this->plafond !== null) {
            return min($montant, round($this->plafond, 2));
        }

        return $montant;
    }

    /**
     * Calcule et enregistre de façon idempotente la pénalité d'un emprunt rendu en retard.
     * Évite tout double calcul si une pénalité existe déjà pour ce prêt.
     */
    public function calculerEtEnregistrerPenalite(
        Pret $pret,
        ?\DateTimeInterface $dateCreation = null,
        bool $flush = true,
    ): ?Penalite {
        if ($pret->getStatut() !== StatutPret::RENDU || $pret->getDateRetourEffective() === null) {
            throw new \DomainException("La pénalité ne peut être calculée que pour un emprunt déjà rendu.");
        }

        // Idempotence mémoire + base de données (renforcée par la contrainte unique sur pret_id)
        if ($pret->getPenalite() !== null) {
            return $pret->getPenalite();
        }

        if ($this->penaliteRepository !== null && $pret->getId() !== null) {
            $existante = $this->penaliteRepository->findOneBy(['pret' => $pret]);
            if ($existante !== null) {
                $pret->setPenalite($existante);

                return $existante;
            }
        }

        $joursRetard = $this->penaliteService->calculerJoursRetard($pret);
        $montant = $this->calculerMontant($joursRetard);

        if ($montant <= 0.0) {
            return null;
        }

        $adherent = $pret->getAdherent();
        if ($adherent === null || $pret->getDateFinPrevue() === null) {
            throw new \DomainException("L'emprunt doit être rattaché à un adhérent et posséder une date de fin prévue.");
        }

        $penalite = (new Penalite())
            ->setPret($pret)
            ->setAdherent($adherent)
            ->setMontant($montant)
            ->setJoursRetard($joursRetard)
            ->setPeriodeDebut($pret->getDateFinPrevue())
            ->setPeriodeFin($pret->getDateRetourEffective())
            ->setDateCreation($dateCreation ?? new \DateTimeImmutable())
            ->setPayee(false);

        $pret->setPenalite($penalite);
        $adherent->addPenalite($penalite);

        if ($this->entityManager !== null) {
            $this->entityManager->persist($penalite);
            if ($flush) {
                $this->entityManager->flush();
            }
        }

        return $penalite;
    }

    /**
     * @return Penalite[]
     */
    public function consulterPenalitesAdherent(Adherent $adherent): array
    {
        if ($this->penaliteRepository !== null && $adherent->getId() !== null) {
            return $this->penaliteRepository->findByAdherent($adherent);
        }

        return $adherent->getPenalites()->toArray();
    }

    public function calculerTotalPenalitesAdherent(Adherent $adherent, bool $uniquementNonPayees = true): float
    {
        $total = 0.0;
        foreach ($this->consulterPenalitesAdherent($adherent) as $penalite) {
            if ($uniquementNonPayees && $penalite->isPayee()) {
                continue;
            }
            $total += $penalite->getMontant();
        }

        return round($total, 2);
    }
}
