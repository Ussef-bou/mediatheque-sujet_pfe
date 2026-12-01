<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutExemplaire;
use App\Enum\StatutPret;
use App\Enum\StatutReservation;
use App\Service\ExemplaireIncidentService;
use App\Service\LoanService;
use App\Service\ReservationService;
use PHPUnit\Framework\TestCase;

class ExemplaireIncidentServiceTest extends TestCase
{
    private ExemplaireIncidentService $incidentService;
    private LoanService $loanService;
    private ReservationService $reservationService;

    protected function setUp(): void
    {
        $this->reservationService = new ReservationService();
        $this->incidentService = new ExemplaireIncidentService(null, $this->reservationService);
        $this->loanService = new LoanService(null, null, $this->reservationService);
    }

    public function testSignalerEndommageFermePretActifEtConserveHistorique(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())->setFormule($formule);
        $exemplaire = (new Exemplaire())
            ->setCodeBarre('EX-301')
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $pret = $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));
        $this->incidentService->signalerEndommage($exemplaire, 'Pages déchirées', new \DateTimeImmutable('2026-06-05'));

        self::assertSame(EtatExemplaire::ABIME, $exemplaire->getEtat());
        self::assertSame(StatutExemplaire::ENDOMMAGE, $exemplaire->getStatut());
        self::assertSame(StatutPret::RENDU, $pret->getStatut());
        self::assertCount(1, $exemplaire->getHistoriquesEtat());

        $this->expectException(\DomainException::class);
        $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-06'));
    }

    public function testSignalerPerduReconcilieReservationEtRemiseEnServiceRestaure(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())->setFormule($formule);

        $oeuvre = (new Oeuvre())->setTitre('Candide');
        $edition = (new Edition())->setIsbn('9782070409400')->setOeuvre($oeuvre);
        $exemplaire = (new Exemplaire())
            ->setCodeBarre('EX-302')
            ->setEtat(EtatExemplaire::BON)
            ->setStatut(StatutExemplaire::EMPRUNTE)
            ->setSite(Site::SITE_A)
            ->setEdition($edition);
        $edition->addExemplaire($exemplaire);

        $reservation = $this->reservationService->reserverEdition($adherent, $edition, new \DateTimeImmutable('2026-06-01'));
        $this->reservationService->attribuerProchaineReservationPourExemplaire($exemplaire, new \DateTimeImmutable('2026-06-02'));
        self::assertSame(StatutReservation::SERVIE, $reservation->getStatut());

        $this->incidentService->signalerPerdu($exemplaire, 'Perdu en rayon', new \DateTimeImmutable('2026-06-03'));

        self::assertSame(EtatExemplaire::PERDU, $exemplaire->getEtat());
        self::assertSame(StatutExemplaire::PERDU, $exemplaire->getStatut());
        self::assertSame(StatutReservation::EN_ATTENTE, $reservation->getStatut());
        self::assertNull($reservation->getExemplaireAttribue());

        // Remise en service : redevient disponible puis immédiatement réattribué à la réservation en attente
        $this->incidentService->remettreEnService($exemplaire, EtatExemplaire::BON, 'Retrouvé', new \DateTimeImmutable('2026-06-04'));

        self::assertSame(EtatExemplaire::BON, $exemplaire->getEtat());
        self::assertSame(StatutExemplaire::RESERVE, $exemplaire->getStatut());
        self::assertSame(StatutReservation::SERVIE, $reservation->getStatut());
        self::assertCount(2, $exemplaire->getHistoriquesEtat());
    }

    public function testTransitionInterditePerduVersEndommage(): void
    {
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::PERDU)
            ->setStatut(StatutExemplaire::PERDU)
            ->setSite(Site::SITE_A);

        $this->expectException(\DomainException::class);
        $this->incidentService->signalerEndommage($exemplaire);
    }
}
