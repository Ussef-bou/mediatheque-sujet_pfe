<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Oeuvre;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Enum\StatutReservation;
use App\Repository\ExemplaireRepository;
use App\Repository\OeuvreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/catalogue', name: 'app_catalogue')]
    public function catalogue(
        Request $request,
        OeuvreRepository $oeuvreRepository,
        ExemplaireRepository $exemplaireRepository,
    ): Response {
        $query = trim($request->query->getString('q', ''));
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;

        $paginator = $oeuvreRepository->searchPaginated($query, $page, $limit);
        $totalItems = count($paginator);
        $totalPages = max(1, (int) ceil($totalItems / $limit));
        $oeuvres = iterator_to_array($paginator->getIterator());

        $ids = array_values(array_filter(array_map(static fn (Oeuvre $o): ?int => $o->getId(), $oeuvres)));
        $disponibilites = $exemplaireRepository->countDisponiblesByOeuvreIds($ids);

        return $this->render('home/catalogue.html.twig', [
            'oeuvres' => $oeuvres,
            'disponibilites' => $disponibilites,
            'query' => $query,
            'currentPage' => min($page, $totalPages),
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
        ]);
    }

    #[Route('/catalogue/{id}', name: 'app_catalogue_show', methods: ['GET'])]
    public function show(Oeuvre $oeuvre): Response
    {
        $disponiblesCount = 0;
        foreach ($oeuvre->getEditions() as $edition) {
            foreach ($edition->getExemplaires() as $exemplaire) {
                if (
                    $exemplaire->getStatut() === StatutExemplaire::DISPONIBLE
                    && !in_array($exemplaire->getEtat(), [EtatExemplaire::ABIME, EtatExemplaire::PERDU], true)
                ) {
                    $disponiblesCount++;
                }
            }
        }

        $dejaReservee = false;
        $user = $this->getUser();
        if ($user instanceof Adherent) {
            foreach ($oeuvre->getReservations() as $reservation) {
                if (
                    $reservation->getAdherent() === $user
                    && in_array($reservation->getStatut(), [StatutReservation::EN_ATTENTE, StatutReservation::SERVIE], true)
                ) {
                    $dejaReservee = true;
                    break;
                }
            }
        }

        return $this->render('home/show.html.twig', [
            'oeuvre' => $oeuvre,
            'disponiblesCount' => $disponiblesCount,
            'dejaReservee' => $dejaReservee,
        ]);
    }
}
