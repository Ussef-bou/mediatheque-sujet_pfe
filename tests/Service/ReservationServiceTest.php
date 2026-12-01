<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Entity\Reservation;
use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Service\ReservationService;
use PHPUnit\Framework\TestCase;

class ReservationServiceTest extends TestCase
{
    private ReservationService $reservationService;

    protected function setUp(): void
    {
        $this->reservationService = new ReservationService();
    }

    public function testReserverCreeReservationAvecPosition1(): void
    {
        $adherent = (new Adherent())->setNumeroAdherent('ADH-0001');
        $oeuvre = (new Oeuvre())->setTitre('Les Misérables');

        $reservation = $this->reservationService->reserver($adherent, $oeuvre);

        self::assertSame(1, $reservation->getPosition());
        self::assertSame(StatutReservation::EN_ATTENTE, $reservation->getStatut());
        self::assertSame($adherent, $reservation->getAdherent());
        self::assertSame($oeuvre, $reservation->getOeuvre());
    }

    public function testTraiterFileAttenteSertPremiereReservationFifoEtPasseStatutAServie(): void
    {
        $oeuvre = (new Oeuvre())->setTitre('Germinal');

        $res2 = (new Reservation())
            ->setAdherent(new Adherent())
            ->setPosition(2)
            ->setDateReservation(new \DateTime('2026-05-02 10:00:00'))
            ->setStatut(StatutReservation::EN_ATTENTE);

        $res1 = (new Reservation())
            ->setAdherent(new Adherent())
            ->setPosition(1)
            ->setDateReservation(new \DateTime('2026-05-03 10:00:00'))
            ->setStatut(StatutReservation::EN_ATTENTE);

        $res1Bis = (new Reservation())
            ->setAdherent(new Adherent())
            ->setPosition(1)
            ->setDateReservation(new \DateTime('2026-05-01 09:00:00'))
            ->setStatut(StatutReservation::EN_ATTENTE);

        $oeuvre->addReservation($res2);
        $oeuvre->addReservation($res1);
        $oeuvre->addReservation($res1Bis);

        $servie = $this->reservationService->traiterFileAttente($oeuvre);

        self::assertSame($res1Bis, $servie);
        self::assertSame(StatutReservation::SERVIE, $servie?->getStatut());
        self::assertSame(StatutReservation::EN_ATTENTE, $res1->getStatut());
        self::assertSame(StatutReservation::EN_ATTENTE, $res2->getStatut());
    }

    public function testReserverEditionRefuseSiExemplaireDisponible(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent = (new Adherent())->setFormule($formule);

        $oeuvre = (new Oeuvre())->setTitre('La Peste');
        $edition = (new Edition())->setIsbn('9782070360420')->setOeuvre($oeuvre);
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::BON)
            ->setStatut(StatutExemplaire::DISPONIBLE)
            ->setSite(Site::SITE_A)
            ->setEdition($edition);
        $edition->addExemplaire($exemplaire);

        $this->expectException(\DomainException::class);
        $this->reservationService->reserverEdition($adherent, $edition);
    }

    public function testAnnulerReservationServieReattribueAuProchainAdherent(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent1 = (new Adherent())->setFormule($formule);
        $adherent2 = (new Adherent())->setFormule($formule);

        $oeuvre = (new Oeuvre())->setTitre('Le Père Goriot');
        $edition = (new Edition())->setIsbn('9782070409200')->setOeuvre($oeuvre);
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::BON)
            ->setStatut(StatutExemplaire::EMPRUNTE)
            ->setSite(Site::SITE_A)
            ->setEdition($edition);
        $edition->addExemplaire($exemplaire);

        $r1 = $this->reservationService->reserverEdition($adherent1, $edition, new \DateTimeImmutable('2026-06-01'));
        $r2 = $this->reservationService->reserverEdition($adherent2, $edition, new \DateTimeImmutable('2026-06-02'));

        $this->reservationService->attribuerProchaineReservationPourExemplaire($exemplaire, new \DateTimeImmutable('2026-06-10'));
        self::assertSame(StatutReservation::SERVIE, $r1->getStatut());
        self::assertSame($exemplaire, $r1->getExemplaireAttribue());

        $this->reservationService->annulerReservation($r1, new \DateTimeImmutable('2026-06-11'));

        self::assertSame(StatutReservation::ANNULEE, $r1->getStatut());
        self::assertNull($r1->getExemplaireAttribue());
        self::assertSame(StatutReservation::SERVIE, $r2->getStatut());
        self::assertSame($exemplaire, $r2->getExemplaireAttribue());
        self::assertSame(StatutExemplaire::RESERVE, $exemplaire->getStatut());
    }

    public function testExpirerReservationLaissePlaceAuProchainAdherent(): void
    {
        $formule = (new Formule())->setNom('Standard')->setQuotaPrets(3)->setDureePretJours(14);
        $adherent1 = (new Adherent())->setFormule($formule);
        $adherent2 = (new Adherent())->setFormule($formule);

        $oeuvre = (new Oeuvre())->setTitre('Madame Bovary');
        $edition = (new Edition())->setIsbn('9782070409300')->setOeuvre($oeuvre);
        $exemplaire = (new Exemplaire())
            ->setEtat(EtatExemplaire::BON)
            ->setStatut(StatutExemplaire::EMPRUNTE)
            ->setSite(Site::SITE_B)
            ->setEdition($edition);
        $edition->addExemplaire($exemplaire);

        $r1 = $this->reservationService->reserverEdition($adherent1, $edition, new \DateTimeImmutable('2026-06-01'));
        $r2 = $this->reservationService->reserverEdition($adherent2, $edition, new \DateTimeImmutable('2026-06-02'));

        $this->reservationService->attribuerProchaineReservationPourExemplaire($exemplaire, new \DateTimeImmutable('2026-06-10'));
        // Expiration après 3 jours -> 2026-06-13 ; vérification le 2026-06-14
        $promue = $this->reservationService->expirerReservation($r1, new \DateTimeImmutable('2026-06-14'));

        self::assertSame(StatutReservation::EXPIREE, $r1->getStatut());
        self::assertSame($r2, $promue);
        self::assertSame(StatutReservation::SERVIE, $r2->getStatut());
        self::assertSame($exemplaire, $r2->getExemplaireAttribue());
    }
}
