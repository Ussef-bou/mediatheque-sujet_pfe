<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Enum\StatutReservation;
use App\Repository\PretRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADHERENT')]
class EspaceController extends AbstractController
{
    #[Route('/espace', name: 'app_espace')]
    public function index(
        PretRepository $pretRepository,
        ReservationRepository $reservationRepository,
    ): Response {
        /** @var Adherent $adherent */
        $adherent = $this->getUser();

        $prets = $pretRepository->findBy(
            ['adherent' => $adherent],
            ['date_debut' => 'DESC']
        );

        $reservations = $reservationRepository->findBy(
            [
                'adherent' => $adherent,
                'statut' => StatutReservation::EN_ATTENTE,
            ],
            ['date_reservation' => 'ASC']
        );

        return $this->render('espace/index.html.twig', [
            'adherent' => $adherent,
            'prets' => $prets,
            'reservations' => $reservations,
        ]);
    }
}
