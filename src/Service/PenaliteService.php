<?php

namespace App\Service;

use App\Entity\Pret;

class PenaliteService
{
    public function calculerJoursRetard(Pret $pret): int
    {
        $dateFinPrevue = $pret->getDateFinPrevue();
        if ($dateFinPrevue === null) {
            return 0;
        }

        $utc = new \DateTimeZone('UTC');
        $finPrevueJour = new \DateTimeImmutable($dateFinPrevue->format('Y-m-d'), $utc);

        $dateReference = $pret->getDateRetourEffective() ?? new \DateTimeImmutable('today');
        $referenceJour = new \DateTimeImmutable($dateReference->format('Y-m-d'), $utc);

        if ($referenceJour <= $finPrevueJour) {
            return 0;
        }

        return (int) $finPrevueJour->diff($referenceJour)->days;
    }
}
