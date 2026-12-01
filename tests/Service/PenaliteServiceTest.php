<?php

namespace App\Tests\Service;

use App\Entity\Pret;
use App\Enum\StatutPret;
use App\Service\PenaliteService;
use PHPUnit\Framework\TestCase;

class PenaliteServiceTest extends TestCase
{
    private PenaliteService $penaliteService;

    protected function setUp(): void
    {
        $this->penaliteService = new PenaliteService();
    }

    public function testCalculerJoursRetardRetourneZeroSiPasDeRetard(): void
    {
        $pret = (new Pret())
            ->setDateDebut(new \DateTime('2026-05-01 10:00:00'))
            ->setDateFinPrevue(new \DateTime('2026-05-15 10:00:00'))
            ->setDateRetourEffective(new \DateTime('2026-05-15 22:30:00'))
            ->setStatut(StatutPret::RENDU);

        self::assertSame(0, $this->penaliteService->calculerJoursRetard($pret));
    }

    public function testCalculerJoursRetardRetourneCinqSiRetardDeCinqJours(): void
    {
        $pret = (new Pret())
            ->setDateDebut(new \DateTime('2026-05-01 14:00:00'))
            ->setDateFinPrevue(new \DateTime('2026-05-10 23:59:59'))
            ->setDateRetourEffective(new \DateTime('2026-05-15 08:00:00'))
            ->setStatut(StatutPret::RENDU);

        self::assertSame(5, $this->penaliteService->calculerJoursRetard($pret));
    }
}
