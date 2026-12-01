<?php

namespace App\Controller;

use App\Repository\AdherentRepository;
use App\Repository\ExemplaireRepository;
use App\Repository\OeuvreRepository;
use App\Repository\PretRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_LIBRARIAN')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    #[Route('/admin', name: 'app_admin')]
    public function index(
        ExemplaireRepository $exemplaireRepository,
        PretRepository $pretRepository,
        AdherentRepository $adherentRepository,
        OeuvreRepository $oeuvreRepository,
        ReservationRepository $reservationRepository,
    ): Response {
        return $this->render('dashboard/index.html.twig', [
            'totalExemplaires' => $exemplaireRepository->countTotal(),
            'exemplairesDisponibles' => $exemplaireRepository->countDisponibles(),
            'totalPretsEnCours' => $pretRepository->countActifs(),
            'totalRetards' => $pretRepository->countEnRetard(),
            'totalReservationsEnAttente' => $reservationRepository->countEnAttente(),
            'totalAdherents' => $adherentRepository->count([]),
            'totalAdherentsActifs' => $adherentRepository->countActifs(),
            'totalOeuvres' => $oeuvreRepository->count([]),
            'topDocuments' => $pretRepository->findTopOeuvresEmpruntees(5),
            'documentsJamaisEmpruntes' => $oeuvreRepository->findOeuvresJamaisEmpruntees(10),
            'repartitionParSite' => $exemplaireRepository->countRepartitionParSite(),
        ]);
    }
}
