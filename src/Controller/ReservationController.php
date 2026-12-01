<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Oeuvre;
use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
#[IsGranted('ROLE_LIBRARIAN')]
class ReservationController extends AbstractController
{
    #[Route('', name: 'app_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        $reservations = $reservationRepository->findBy(
            [],
            ['position' => 'ASC', 'date_reservation' => 'ASC']
        );

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, ReservationService $reservationService): Response
    {
        $form = $this->createFormBuilder()
            ->add('adherent', EntityType::class, [
                'class' => Adherent::class,
                'choice_label' => static fn (Adherent $a): string => sprintf('%s — %s %s', $a->getNumeroAdherent(), $a->getPrenom(), $a->getNom()),
                'label' => 'Adhérent',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('oeuvre', EntityType::class, [
                'class' => Oeuvre::class,
                'choice_label' => 'titre',
                'label' => 'Œuvre',
                'attr' => ['class' => 'form-select'],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            try {
                $reservationService->reserver($data['adherent'], $data['oeuvre']);
                $this->addFlash('success', 'Réservation enregistrée avec succès.');

                return $this->redirectToRoute('app_reservation_index');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('reservation/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/traiter', name: 'app_reservation_traiter', methods: ['POST'])]
    public function traiter(Reservation $reservation, Request $request, ReservationService $reservationService): Response
    {
        if ($this->isCsrfTokenValid('traiter' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            $oeuvre = $reservation->getOeuvre();
            if ($oeuvre !== null) {
                $servie = $reservationService->traiterFileAttente($oeuvre);
                if ($servie !== null) {
                    $this->addFlash('success', sprintf(
                        'La réservation #%d (%s) pour « %s » a été passée au statut SERVIE.',
                        $servie->getId(),
                        $servie->getAdherent()?->getNumeroAdherent() ?? '',
                        $oeuvre->getTitre()
                    ));
                } else {
                    $this->addFlash('warning', 'Aucune réservation en attente à traiter pour cette œuvre.');
                }
            }
        }

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/{id}/annuler', name: 'app_reservation_annuler', methods: ['POST'])]
    public function annuler(Reservation $reservation, Request $request, ReservationService $reservationService): Response
    {
        if ($this->isCsrfTokenValid('annuler' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $reservationService->annulerReservation($reservation);
                $this->addFlash('success', sprintf('Réservation #%d annulée.', $reservation->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/{id}/expirer', name: 'app_reservation_expirer', methods: ['POST'])]
    public function expirer(Reservation $reservation, Request $request, ReservationService $reservationService): Response
    {
        if ($this->isCsrfTokenValid('expirer' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            $promue = $reservationService->expirerReservation($reservation);
            if ($reservation->getStatut()->value === 'EXPIREE') {
                $msg = sprintf('Réservation #%d marquée comme expirée.', $reservation->getId());
                if ($promue !== null) {
                    $msg .= sprintf(' Réservation #%d servie en remplacement.', $promue->getId());
                }
                $this->addFlash('success', $msg);
            } else {
                $this->addFlash('warning', 'Cette réservation n\'est pas expirée (pas de date d\'expiration dépassée).');
            }
        }

        return $this->redirectToRoute('app_reservation_index');
    }

    #[Route('/expirer-tout', name: 'app_reservation_expirer_tout', methods: ['POST'])]
    public function expirerTout(Request $request, ReservationService $reservationService): Response
    {
        if ($this->isCsrfTokenValid('expirer_tout', $request->getPayload()->getString('_token'))) {
            $count = $reservationService->expirerReservations();
            $this->addFlash('info', sprintf('%d réservation(s) expirée(s) traitée(s).', $count));
        }

        return $this->redirectToRoute('app_reservation_index');
    }
}
