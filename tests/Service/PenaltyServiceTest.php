<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Enum\StatutPret;
use App\Service\PenaliteService;
use App\Service\PenaltyService;
use PHPUnit\Framework\TestCase;

class PenaltyServiceTest extends TestCase
{
    public function testRetourATempsNeCreeAucunePenalite(): void
    {
        $service = new PenaltyService();
        $adherent = new Adherent();
        $pret = (new Pret())
            ->setAdherent($adherent)
            ->setDateDebut(new \DateTime('2026-06-01 10:00:00'))
            ->setDateFinPrevue(new \DateTime('2026-06-15 10:00:00'))
            ->setDateRetourEffective(new \DateTime('2026-06-15 23:00:00'))
            ->setStatut(StatutPret::RENDU);

        $penalite = $service->calculerEtEnregistrerPenalite($pret);

        self::assertNull($penalite);
        self::assertSame(0.0, $service->calculerTotalPenalitesAdherent($adherent));
    }

    public function testRetourEnRetardEnregistreMontantEtPeriode(): void
    {
        $service = new PenaltyService(tarifJournalier: 0.50);
        $adherent = new Adherent();
        $pret = (new Pret())
            ->setAdherent($adherent)
            ->setDateDebut(new \DateTime('2026-06-01 09:00:00'))
            ->setDateFinPrevue(new \DateTime('2026-06-10 18:00:00'))
            ->setDateRetourEffective(new \DateTime('2026-06-16 09:00:00'))
            ->setStatut(StatutPret::RENDU);

        $penalite = $service->calculerEtEnregistrerPenalite($pret);

        self::assertInstanceOf(Penalite::class, $penalite);
        self::assertSame(6, $penalite->getJoursRetard());
        self::assertSame(3.00, $penalite->getMontant());
        self::assertSame('2026-06-10', $penalite->getPeriodeDebut()?->format('Y-m-d'));
        self::assertSame('2026-06-16', $penalite->getPeriodeFin()?->format('Y-m-d'));
        self::assertSame(3.00, $service->calculerTotalPenalitesAdherent($adherent));
    }

    public function testIdempotenceEviteDoubleCalcul(): void
    {
        $service = new PenaltyService(tarifJournalier: 1.00);
        $adherent = new Adherent();
        $pret = (new Pret())
            ->setAdherent($adherent)
            ->setDateDebut(new \DateTime('2026-06-01'))
            ->setDateFinPrevue(new \DateTime('2026-06-10'))
            ->setDateRetourEffective(new \DateTime('2026-06-13'))
            ->setStatut(StatutPret::RENDU);

        $premiere = $service->calculerEtEnregistrerPenalite($pret);
        $seconde = $service->calculerEtEnregistrerPenalite($pret);

        self::assertSame($premiere, $seconde);
        self::assertCount(1, $service->consulterPenalitesAdherent($adherent));
        self::assertSame(3.00, $service->calculerTotalPenalitesAdherent($adherent));
    }

    public function testRegleConfigurableAvecGraceEtPlafond(): void
    {
        $service = new PenaltyService(
            penaliteService: new PenaliteService(),
            tarifJournalier: 1.50,
            joursGrace: 2,
            plafond: 5.00
        );

        self::assertSame(0.0, $service->calculerMontant(2));
        self::assertSame(1.50, $service->calculerMontant(3));
        self::assertSame(5.00, $service->calculerMontant(10));
    }

    public function testRefuseCalculSiPretNonRendu(): void
    {
        $service = new PenaltyService();
        $pret = (new Pret())->setStatut(StatutPret::EN_COURS);

        $this->expectException(\DomainException::class);
        $service->calculerEtEnregistrerPenalite($pret);
    }
}
