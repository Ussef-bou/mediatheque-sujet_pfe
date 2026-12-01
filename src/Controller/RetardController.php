<?php

namespace App\Controller;

use App\Enum\StatutPret;
use App\Repository\PretRepository;
use App\Service\PenaliteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class RetardController extends AbstractController
{
    #[Route('/retard', name: 'app_retard_index')]
    public function index(
        PretRepository $pretRepository,
        PenaliteService $penaliteService,
    ): Response {
        $pretsEnCours = $pretRepository->findBy(
            ['statut' => StatutPret::EN_COURS],
            ['date_fin_prevue' => 'ASC']
        );

        $retards = [];
        foreach ($pretsEnCours as $pret) {
            $joursRetard = $penaliteService->calculerJoursRetard($pret);
            if ($joursRetard > 0) {
                $retards[] = [
                    'pret' => $pret,
                    'joursRetard' => $joursRetard,
                ];
            }
        }

        return $this->render('retard/index.html.twig', [
            'retards' => $retards,
        ]);
    }
}
