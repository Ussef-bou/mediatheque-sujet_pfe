<?php

namespace App\Controller;

use App\Enum\StatutPret;
use App\Enum\StatutReservation;
use App\Repository\AdherentRepository;
use App\Repository\OeuvreRepository;
use App\Repository\PretRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    #[Route('/admin', name: 'app_admin')]
    public function index(
        PretRepository $pretRepository,
        AdherentRepository $adherentRepository,
        OeuvreRepository $oeuvreRepository,
        ReservationRepository $reservationRepository,
    ): Response {
        return $this->render('dashboard/index.html.twig', [
            'totalPretsEnCours' => $pretRepository->count(['statut' => StatutPret::EN_COURS]),
            'totalAdherents' => $adherentRepository->count([]),
            'totalOeuvres' => $oeuvreRepository->count([]),
            'totalReservationsEnAttente' => $reservationRepository->count(['statut' => StatutReservation::EN_ATTENTE]),
        ]);
    }
}
