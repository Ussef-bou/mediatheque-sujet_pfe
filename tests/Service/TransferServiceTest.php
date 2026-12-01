<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutExemplaire;
use App\Enum\StatutTransfert;
use App\Service\LoanService;
use App\Service\TransferService;
use PHPUnit\Framework\TestCase;

class TransferServiceTest extends TestCase
{
    private TransferService $transferService;

    protected function setUp(): void
    {
        $this->transferService = new TransferService();
    }

    public function testCycleCompletTransfertEtIndisponibilitePendantTransfert(): void
    {
        $exemplaire = (new Exemplaire())
            ->setCodeBarre('EX-400')
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $transfert = $this->transferService->demanderTransfert($exemplaire, Site::SITE_B, new \DateTimeImmutable('2026-06-01'));
        self::assertSame(StatutTransfert::DEMANDE, $transfert->getStatut());
        self::assertSame(Site::SITE_A, $transfert->getSiteOrigine());
        self::assertSame(Site::SITE_B, $transfert->getSiteDestination());
        self::assertSame(StatutExemplaire::EN_TRANSFERT, $exemplaire->getStatut());

        // Impossible d'emprunter pendant le transfert
        $loanService = new LoanService();
        $adherent = (new Adherent())->setFormule((new Formule())->setQuotaPrets(3)->setDureePretJours(14));
        try {
            $loanService->emprunter($adherent, $exemplaire, new \DateTimeImmutable('2026-06-02'));
            self::fail('Un exemplaire en transfert ne doit pas être empruntable.');
        } catch (\DomainException) {
            // attendu
        }

        $this->transferService->expedierTransfert($transfert, new \DateTimeImmutable('2026-06-02'));
        self::assertSame(StatutTransfert::EXPEDIE, $transfert->getStatut());
        self::assertSame('2026-06-02', $transfert->getDateExpedition()?->format('Y-m-d'));

        $this->transferService->recevoirTransfert($transfert, new \DateTimeImmutable('2026-06-04'));
        self::assertSame(StatutTransfert::RECU, $transfert->getStatut());
        self::assertSame('2026-06-04', $transfert->getDateReception()?->format('Y-m-d'));
        self::assertSame(Site::SITE_B, $exemplaire->getSite());
        self::assertSame(StatutExemplaire::DISPONIBLE, $exemplaire->getStatut());
    }

    public function testRefuseTransfertMemeSite(): void
    {
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $this->expectException(\DomainException::class);
        $this->transferService->demanderTransfert($exemplaire, Site::SITE_A);
    }

    public function testRefuseTransfertsSimultanes(): void
    {
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $this->transferService->demanderTransfert($exemplaire, Site::SITE_B);

        $this->expectException(\DomainException::class);
        $this->transferService->demanderTransfert($exemplaire, Site::SITE_B);
    }

    public function testAnnulerTransfertDemandeLibereExemplaire(): void
    {
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $transfert = $this->transferService->demanderTransfert($exemplaire, Site::SITE_B);
        $this->transferService->annulerTransfert($transfert);

        self::assertSame(StatutTransfert::ANNULE, $transfert->getStatut());
        self::assertSame(StatutExemplaire::DISPONIBLE, $exemplaire->getStatut());
    }

    public function testRefuseAnnulationTransfertDejaExpedie(): void
    {
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $transfert = $this->transferService->demanderTransfert($exemplaire, Site::SITE_B);
        $this->transferService->expedierTransfert($transfert);

        $this->expectException(\DomainException::class);
        $this->transferService->annulerTransfert($transfert);
    }
}
