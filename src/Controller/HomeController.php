<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Enum\StatutPret;
use App\Enum\StatutReservation;
use App\Repository\OeuvreRepository;
use App\Repository\PretRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/catalogue', name: 'app_catalogue')]
    public function catalogue(OeuvreRepository $oeuvreRepository): Response
    {
        return $this->render('home/catalogue.html.twig', [
            'oeuvres' => $oeuvreRepository->findBy([], ['titre' => 'ASC']),
        ]);
    }

    #[Route('/espace-adherent', name: 'app_espace_adherent')]
    #[IsGranted('ROLE_ADHERENT')]
    public function espaceAdherent(
        PretRepository $pretRepository,
        ReservationRepository $reservationRepository,
    ): Response {
        /** @var Adherent $adherent */
        $adherent = $this->getUser();

        $pretsEnCours = $pretRepository->findBy([
            'adherent' => $adherent,
            'statut' => StatutPret::EN_COURS,
        ], ['date_fin_prevue' => 'ASC']);

        $reservations = $reservationRepository->findBy([
            'adherent' => $adherent,
            'statut' => StatutReservation::EN_ATTENTE,
        ], ['date_reservation' => 'ASC']);

        return $this->render('home/espace_adherent.html.twig', [
            'adherent' => $adherent,
            'pretsEnCours' => $pretsEnCours,
            'reservations' => $reservations,
        ]);
    }
}
