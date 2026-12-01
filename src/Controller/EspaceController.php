<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Oeuvre;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Enum\StatutReservation;
use App\Repository\PretRepository;
use App\Repository\ReservationRepository;
use App\Service\LoanService;
use App\Service\PenaltyService;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MEMBER')]
class EspaceController extends AbstractController
{
    #[Route('/espace', name: 'app_espace')]
    public function index(
        PretRepository $pretRepository,
        ReservationRepository $reservationRepository,
        PenaltyService $penaltyService,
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
                'statut' => [StatutReservation::EN_ATTENTE, StatutReservation::SERVIE],
            ],
            ['date_reservation' => 'ASC']
        );

        return $this->render('espace/index.html.twig', [
            'adherent' => $adherent,
            'prets' => $prets,
            'reservations' => $reservations,
            'penalites' => $penaltyService->consulterPenalitesAdherent($adherent),
            'totalPenalites' => $penaltyService->calculerTotalPenalitesAdherent($adherent),
        ]);
    }

    #[Route('/espace/reserver/{id}', name: 'app_espace_reserver', methods: ['POST'])]
    public function reserver(
        Oeuvre $oeuvre,
        Request $request,
        ReservationService $reservationService,
    ): Response {
        /** @var Adherent $adherent */
        $adherent = $this->getUser();

        if ($this->isCsrfTokenValid('reserver' . $oeuvre->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $reservationService->reserver($adherent, $oeuvre);
                $this->addFlash('success', sprintf('Réservation enregistrée pour « %s ».', $oeuvre->getTitre()));

                return $this->redirectToRoute('app_espace');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_catalogue_show', ['id' => $oeuvre->getId()]);
    }

    #[Route('/espace/pret/{id}/renouveler', name: 'app_espace_pret_renouveler', methods: ['POST'])]
    public function renouvelerPret(
        Pret $pret,
        Request $request,
        LoanService $loanService,
    ): Response {
        /** @var Adherent $adherent */
        $adherent = $this->getUser();
        if ($pret->getAdherent() !== $adherent) {
            throw $this->createAccessDeniedException('Vous ne pouvez renouveler que vos propres emprunts.');
        }

        if ($this->isCsrfTokenValid('espace_renouveler' . $pret->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $loanService->renouveler($pret, new \DateTimeImmutable());
                $this->addFlash('success', sprintf('Le prêt #%d a été renouvelé.', $pret->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_espace');
    }

    #[Route('/espace/reservation/{id}/annuler', name: 'app_espace_reservation_annuler', methods: ['POST'])]
    public function annulerReservation(
        Reservation $reservation,
        Request $request,
        ReservationService $reservationService,
    ): Response {
        /** @var Adherent $adherent */
        $adherent = $this->getUser();
        if ($reservation->getAdherent() !== $adherent) {
            throw $this->createAccessDeniedException('Vous ne pouvez annuler que vos propres réservations.');
        }

        if ($this->isCsrfTokenValid('espace_annuler' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $reservationService->annulerReservation($reservation);
                $this->addFlash('success', sprintf('La réservation #%d a été annulée.', $reservation->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_espace');
    }
}
