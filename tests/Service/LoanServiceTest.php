<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Transfert;
use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutExemplaire;
use App\Enum\StatutPret;
use App\Enum\StatutReservation;
use App\Enum\StatutTransfert;
use App\Service\LoanService;
use App\Service\PenaltyService;
use App\Service\ReservationService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class LoanServiceTest extends TestCase
{
    private LoanService $loanService;
    private PenaltyService $penaltyService;
    private ReservationService $reservationService;

    protected function setUp(): void
    {
        $this->penaltyService = new PenaltyService();
        $this->reservationService = new ReservationService();
        $this->loanService = new LoanService(
            null,
            $this->penaltyService,
            $this->reservationService
        );
    }

    public function testEmprunterNominalMetAJourExemplaireEtCalculeDateFin(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())
            ->setFormule($formule)
            ->setActif(true)
            ->setDateExpirationAbonnement(new \DateTime('2026-12-31'));

        $exemplaire = (new Exemplaire())
            ->setCodeBarre('EX-100')
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $pret = $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01 10:00:00'));

        self::assertSame(StatutPret::EN_COURS, $pret->getStatut());
        self::assertSame('2026-06-15', $pret->getDateFinPrevue()?->format('Y-m-d'));
        self::assertSame(StatutExemplaire::EMPRUNTE, $exemplaire->getStatut());
    }

    public function testEmprunterUtiliseTransactionDoctrineSiEntityManagerPresent(): void
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('isTransactionActive')->willReturn(false);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($connection);
        $em->expects($this->once())->method('wrapInTransaction')->willReturnCallback(
            static fn (callable $cb): mixed => $cb()
        );
        $em->expects($this->once())->method('persist');
        $em->expects($this->once())->method('flush');

        $service = new LoanService($em, $this->penaltyService, $this->reservationService);

        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())->setFormule($formule);
        $exemplaire = (new Exemplaire())->setEtat(EtatExemplaire::BON)->setSite(Site::SITE_A);

        $pret = $service->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));
        self::assertSame(StatutPret::EN_COURS, $pret->getStatut());
    }

    public function testEmprunterRefuseSiAbonnementExpire(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())
            ->setFormule($formule)
            ->setDateExpirationAbonnement(new \DateTime('2026-05-01'));
        $exemplaire = (new Exemplaire())->setEtat(EtatExemplaire::BON)->setSite(Site::SITE_A);

        $this->expectException(\DomainException::class);
        $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));
    }

    public function testEmprunterRefuseSiAdherentInexistantParId(): void
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('isTransactionActive')->willReturn(false);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($connection);
        $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $cb): mixed => $cb());
        $em->method('find')->willReturn(null);

        $service = new LoanService($em);

        $this->expectException(\DomainException::class);
        $service->emprunter(9999, 1);
    }

    public function testRetournerAvecRetardEtReservationEnAttente(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $emprunteur = (new Adherent())->setFormule($formule);
        $demandeur = (new Adherent())->setFormule($formule);

        $oeuvre = (new Oeuvre())->setTitre('Germinal');
        $edition = (new Edition())->setIsbn('9782070409100')->setOeuvre($oeuvre);
        $exemplaire = (new Exemplaire())
            ->setCodeBarre('EX-200')
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A)
            ->setEdition($edition);
        $edition->addExemplaire($exemplaire);

        $pret = $this->loanService->emprunter($emprunteur, $exemplaire, new \DateTimeImmutable('2026-06-01'));
        $reservation = $this->reservationService->reserverEdition($demandeur, $edition, new \DateTimeImmutable('2026-06-05'));

        // Retour le 2026-06-20 (5 jours de retard après le 2026-06-15)
        $this->loanService->retourner($pret, new \DateTimeImmutable('2026-06-20 14:00:00'));

        self::assertSame(StatutPret::RENDU, $pret->getStatut());
        self::assertNotNull($pret->getPenalite());
        self::assertSame(5, $pret->getPenalite()->getJoursRetard());
        self::assertSame(2.50, $pret->getPenalite()->getMontant());

        // L'exemplaire doit être attribué à la réservation prioritaire et passer RESERVE
        self::assertSame(StatutReservation::SERVIE, $reservation->getStatut());
        self::assertSame($exemplaire, $reservation->getExemplaireAttribue());
        self::assertSame(StatutExemplaire::RESERVE, $exemplaire->getStatut());
    }

    public function testRetournerRefuseSiPretDejaRendu(): void
    {
        $pret = (new Pret())->setStatut(StatutPret::RENDU);

        $this->expectException(\DomainException::class);
        $this->loanService->retourner($pret);
    }

    public function testRenouvelerAccepteSiConditionsRemplies(): void
    {
        $formule = (new Formule())
            ->setNom('Standard')
            ->setQuotaPrets(3)
            ->setDureePretJours(14)
            ->setMaxRenouvellements(2);

        $adherent = (new Adherent())->setFormule($formule);
        $oeuvre = (new Oeuvre())->setTitre('L\'Étranger');
        $edition = (new Edition())->setIsbn('9782070360024')->setOeuvre($oeuvre);
        $exemplaire = (new Exemplaire())->setEtat(EtatExemplaire::BON)->setSite(Site::SITE_A)->setEdition($edition);

        $pret = $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));
        $this->loanService->renouveler($pret, new \DateTimeImmutable('2026-06-10'));

        self::assertSame(1, $pret->getNbRenouvellements());
        self::assertSame('2026-06-29', $pret->getDateFinPrevue()?->format('Y-m-d'));
    }

    public function testRenouvelerRefuseSiQuotaRenouvellementsDepasse(): void
    {
        $formule = (new Formule())
            ->setNom('Court')
            ->setQuotaPrets(3)
            ->setDureePretJours(14)
            ->setMaxRenouvellements(1);

        $adherent = (new Adherent())->setFormule($formule);
        $exemplaire = (new Exemplaire())->setEtat(EtatExemplaire::BON)->setSite(Site::SITE_A);

        $pret = $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));
        $this->loanService->renouveler($pret, new \DateTimeImmutable('2026-06-10'));

        $this->expectException(\DomainException::class);
        $this->loanService->renouveler($pret, new \DateTimeImmutable('2026-06-20'));
    }

    public function testRenouvelerRefuseSiReservationEnAttente(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $emprunteur = (new Adherent())->setFormule($formule);
        $demandeur = (new Adherent())->setFormule($formule);

        $oeuvre = (new Oeuvre())->setTitre('Notre-Dame');
        $edition = (new Edition())->setIsbn('9782070409101')->setOeuvre($oeuvre);
        $exemplaire = (new Exemplaire())->setEtat(EtatExemplaire::BON)->setSite(Site::SITE_A)->setEdition($edition);
        $edition->addExemplaire($exemplaire);

        $pret = $this->loanService->emprunter($emprunteur, $exemplaire, new \DateTimeImmutable('2026-06-01'));
        $this->reservationService->reserverEdition($demandeur, $edition, new \DateTimeImmutable('2026-06-05'));

        $this->expectException(\DomainException::class);
        $this->loanService->renouveler($pret, new \DateTimeImmutable('2026-06-10'));
    }

    public function testRenouvelerRefuseSiPretEnRetard(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())->setFormule($formule);
        $exemplaire = (new Exemplaire())->setEtat(EtatExemplaire::BON)->setSite(Site::SITE_A);

        $pret = $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));

        $this->expectException(\DomainException::class);
        $this->loanService->renouveler($pret, new \DateTimeImmutable('2026-06-16'));
    }

    public function testRenouvelerRefuseSiTransfertActifSurExemplaire(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())->setFormule($formule);
        $exemplaire = (new Exemplaire())->setEtat(EtatExemplaire::BON)->setSite(Site::SITE_A);

        $pret = $this->loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));
        $exemplaire->addTransfert((new Transfert())->setStatut(StatutTransfert::DEMANDE));

        $this->expectException(\DomainException::class);
        $this->loanService->renouveler($pret, new \DateTimeImmutable('2026-06-10'));
    }
}
