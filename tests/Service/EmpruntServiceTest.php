<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Pret;
use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutPret;
use App\Service\EmpruntService;
use PHPUnit\Framework\TestCase;

class EmpruntServiceTest extends TestCase
{
    private EmpruntService $empruntService;

    protected function setUp(): void
    {
        $this->empruntService = new EmpruntService();
    }

    public function testPeutEmprunterRetourneTruePourAdherentSousSonQuota(): void
    {
        $formule = (new Formule())
            ->setNom('Standard')
            ->setQuotaPrets(3)
            ->setDureePretJours(14);

        $adherent = (new Adherent())->setFormule($formule);

        $pret1 = (new Pret())->setStatut(StatutPret::EN_COURS);
        $pret2 = (new Pret())->setStatut(StatutPret::RENDU);
        $adherent->addPret($pret1);
        $adherent->addPret($pret2);

        self::assertTrue($this->empruntService->peutEmprunter($adherent));
    }

    public function testPeutEmprunterRetourneFalseSiQuotaAtteint(): void
    {
        $formule = (new Formule())
            ->setNom('Standard')
            ->setQuotaPrets(2)
            ->setDureePretJours(14);

        $adherent = (new Adherent())->setFormule($formule);

        $adherent->addPret((new Pret())->setStatut(StatutPret::EN_COURS));
        $adherent->addPret((new Pret())->setStatut(StatutPret::EN_COURS));

        self::assertFalse($this->empruntService->peutEmprunter($adherent));
    }

    public function testCreerPretLeveExceptionSiExemplaireDejaPrete(): void
    {
        $formule = (new Formule())
            ->setNom('Standard')
            ->setQuotaPrets(3)
            ->setDureePretJours(14);

        $adherent = (new Adherent())->setFormule($formule);
        $exemplaire = (new Exemplaire())
            ->setCodeBarre('EX-00001')
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $exemplaire->addPret((new Pret())->setStatut(StatutPret::EN_COURS));

        $this->expectException(\DomainException::class);
        $this->empruntService->creerPret($adherent, $exemplaire, new \DateTimeImmutable('2026-06-01'));
    }

    public function testCreerPretLeveExceptionSiExemplairePerduOuAbime(): void
    {
        $formule = (new Formule())
            ->setNom('Standard')
            ->setQuotaPrets(3)
            ->setDureePretJours(14);

        $adherent = (new Adherent())->setFormule($formule);
        $exemplairePerdu = (new Exemplaire())
            ->setCodeBarre('EX-00002')
            ->setEtat(EtatExemplaire::PERDU)
            ->setSite(Site::SITE_A);

        $this->expectException(\DomainException::class);
        $this->empruntService->creerPret($adherent, $exemplairePerdu, new \DateTimeImmutable('2026-06-01'));
    }

    public function testCreerPretLeveExceptionSiExemplaireAbime(): void
    {
        $formule = (new Formule())
            ->setNom('Standard')
            ->setQuotaPrets(3)
            ->setDureePretJours(14);

        $adherent = (new Adherent())->setFormule($formule);
        $exemplaireAbime = (new Exemplaire())
            ->setCodeBarre('EX-00003')
            ->setEtat(EtatExemplaire::ABIME)
            ->setSite(Site::SITE_B);

        $this->expectException(\DomainException::class);
        $this->empruntService->creerPret($adherent, $exemplaireAbime, new \DateTimeImmutable('2026-06-01'));
    }

    public function testCreerEtRetournerPret(): void
    {
        $formule = (new Formule())
            ->setNom('Standard')
            ->setQuotaPrets(3)
            ->setDureePretJours(14);

        $adherent = (new Adherent())->setFormule($formule);
        $exemplaire = (new Exemplaire())
            ->setCodeBarre('EX-00004')
            ->setEtat(EtatExemplaire::BON)
            ->setSite(Site::SITE_A);

        $dateDebut = new \DateTimeImmutable('2026-06-01 10:00:00');
        $pret = $this->empruntService->creerPret($adherent, $exemplaire, $dateDebut);

        self::assertSame(StatutPret::EN_COURS, $pret->getStatut());
        self::assertSame('2026-06-15', $pret->getDateFinPrevue()?->format('Y-m-d'));

        $dateRetour = new \DateTimeImmutable('2026-06-10 15:00:00');
        $this->empruntService->retournerPret($pret, $dateRetour);

        self::assertSame(StatutPret::RENDU, $pret->getStatut());
        self::assertSame('2026-06-10', $pret->getDateRetourEffective()?->format('Y-m-d'));
    }
}
