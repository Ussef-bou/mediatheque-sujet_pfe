<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Oeuvre;
use App\Entity\Reservation;
use App\Enum\StatutReservation;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    public function __construct(
        private readonly ?EntityManagerInterface $entityManager = null,
    ) {
    }

    public function reserver(Adherent $adherent, Oeuvre $oeuvre): Reservation
    {
        foreach ($oeuvre->getReservations() as $existante) {
            if (
                $existante->getAdherent() === $adherent
                && $existante->getStatut() === StatutReservation::EN_ATTENTE
            ) {
                throw new \DomainException("L'adhérent possède déjà une réservation en attente pour cette œuvre.");
            }
        }

        foreach ($adherent->getReservations() as $existante) {
            if (
                $existante->getOeuvre() === $oeuvre
                && $existante->getStatut() === StatutReservation::EN_ATTENTE
            ) {
                throw new \DomainException("L'adhérent possède déjà une réservation en attente pour cette œuvre.");
            }
        }

        $position = $oeuvre->getReservations()->count() + 1;

        $reservation = (new Reservation())
            ->setAdherent($adherent)
            ->setOeuvre($oeuvre)
            ->setDateReservation(new \DateTime())
            ->setPosition($position)
            ->setStatut(StatutReservation::EN_ATTENTE);

        $adherent->addReservation($reservation);
        $oeuvre->addReservation($reservation);

        if ($this->entityManager !== null) {
            $this->entityManager->persist($reservation);
            $this->entityManager->flush();
        }

        return $reservation;
    }

    public function traiterFileAttente(Oeuvre $oeuvre): ?Reservation
    {
        $enAttente = [];
        foreach ($oeuvre->getReservations() as $reservation) {
            if ($reservation->getStatut() === StatutReservation::EN_ATTENTE) {
                $enAttente[] = $reservation;
            }
        }

        if ($enAttente === []) {
            return null;
        }

        usort($enAttente, static function (Reservation $a, Reservation $b): int {
            $cmp = ($a->getPosition() ?? PHP_INT_MAX) <=> ($b->getPosition() ?? PHP_INT_MAX);
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a->getDateReservation() <=> $b->getDateReservation();
        });

        $premiere = $enAttente[0];
        $premiere->setStatut(StatutReservation::SERVIE);

        $this->entityManager?->flush();

        return $premiere;
    }
}
