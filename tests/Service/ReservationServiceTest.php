<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Oeuvre;
use App\Entity\Reservation;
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
}
