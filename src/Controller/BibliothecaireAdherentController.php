<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Repository\AdherentRepository;
use App\Repository\PretRepository;
use App\Service\PenaltyService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/bibliothecaire/adherents')]
#[IsGranted('ROLE_LIBRARIAN')]
class BibliothecaireAdherentController extends AbstractController
{
    #[Route('', name: 'app_bibliothecaire_adherent_index', methods: ['GET'])]
    public function index(Request $request, AdherentRepository $adherentRepository): Response
    {
        $query = trim($request->query->getString('q', ''));
        $adherents = $adherentRepository->search($query);

        return $this->render('bibliothecaire/adherent/index.html.twig', [
            'adherents' => $adherents,
            'query' => $query,
        ]);
    }

    #[Route('/{id}', name: 'app_bibliothecaire_adherent_show', methods: ['GET'])]
    public function show(
        Adherent $adherent,
        PretRepository $pretRepository,
        PenaltyService $penaltyService,
    ): Response {
        $prets = $pretRepository->findBy(
            ['adherent' => $adherent],
            ['date_debut' => 'DESC']
        );

        return $this->render('bibliothecaire/adherent/show.html.twig', [
            'adherent' => $adherent,
            'prets' => $prets,
            'penalites' => $penaltyService->consulterPenalitesAdherent($adherent),
            'totalPenalites' => $penaltyService->calculerTotalPenalitesAdherent($adherent),
        ]);
    }
}
