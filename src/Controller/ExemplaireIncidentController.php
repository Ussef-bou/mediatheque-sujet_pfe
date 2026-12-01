<?php

namespace App\Controller;

use App\Entity\Exemplaire;
use App\Enum\EtatExemplaire;
use App\Repository\ExemplaireRepository;
use App\Repository\HistoriqueEtatExemplaireRepository;
use App\Service\ExemplaireIncidentService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/bibliothecaire/incidents')]
#[IsGranted('ROLE_LIBRARIAN')]
class ExemplaireIncidentController extends AbstractController
{
    #[Route('', name: 'app_incident_index', methods: ['GET'])]
    public function index(
        ExemplaireRepository $exemplaireRepository,
        HistoriqueEtatExemplaireRepository $historiqueRepository,
    ): Response {
        return $this->render('bibliothecaire/incident/index.html.twig', [
            'exemplaires' => $exemplaireRepository->findBy([], ['code_barre' => 'ASC']),
            'historiques' => $historiqueRepository->findBy([], ['date_evenement' => 'DESC'], 20),
        ]);
    }

    #[Route('/{id}/endommage', name: 'app_incident_endommage', methods: ['POST'])]
    public function signalerEndommage(
        Exemplaire $exemplaire,
        Request $request,
        ExemplaireIncidentService $incidentService,
    ): Response {
        if ($this->isCsrfTokenValid('incident_endommage' . $exemplaire->getId(), $request->getPayload()->getString('_token'))) {
            $motif = trim($request->getPayload()->getString('motif', '')) ?: null;
            try {
                $incidentService->signalerEndommage($exemplaire, $motif);
                $this->addFlash('warning', sprintf('Exemplaire %s signalé endommagé.', $exemplaire->getCodeBarre()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_incident_index');
    }

    #[Route('/{id}/perdu', name: 'app_incident_perdu', methods: ['POST'])]
    public function signalerPerdu(
        Exemplaire $exemplaire,
        Request $request,
        ExemplaireIncidentService $incidentService,
    ): Response {
        if ($this->isCsrfTokenValid('incident_perdu' . $exemplaire->getId(), $request->getPayload()->getString('_token'))) {
            $motif = trim($request->getPayload()->getString('motif', '')) ?: null;
            try {
                $incidentService->signalerPerdu($exemplaire, $motif);
                $this->addFlash('danger', sprintf('Exemplaire %s signalé perdu.', $exemplaire->getCodeBarre()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_incident_index');
    }

    #[Route('/{id}/remettre-en-service', name: 'app_incident_remettre', methods: ['POST'])]
    public function remettreEnService(
        Exemplaire $exemplaire,
        Request $request,
        ExemplaireIncidentService $incidentService,
    ): Response {
        if ($this->isCsrfTokenValid('incident_remettre' . $exemplaire->getId(), $request->getPayload()->getString('_token'))) {
            $motif = trim($request->getPayload()->getString('motif', '')) ?: null;
            try {
                $incidentService->remettreEnService($exemplaire, EtatExemplaire::BON, $motif);
                $this->addFlash('success', sprintf('Exemplaire %s remis en service.', $exemplaire->getCodeBarre()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_incident_index');
    }
}
