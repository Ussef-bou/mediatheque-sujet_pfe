<?php

namespace App\Controller;

use App\Entity\Exemplaire;
use App\Entity\Transfert;
use App\Enum\Site;
use App\Repository\TransfertRepository;
use App\Service\TransferService;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/bibliothecaire/transferts')]
#[IsGranted('ROLE_LIBRARIAN')]
class TransfertController extends AbstractController
{
    #[Route('', name: 'app_transfert_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        TransfertRepository $transfertRepository,
        TransferService $transferService,
    ): Response {
        $form = $this->createFormBuilder()
            ->add('exemplaire', EntityType::class, [
                'class' => Exemplaire::class,
                'choice_label' => static fn (Exemplaire $e): string => sprintf(
                    '%s — %s (%s / %s)',
                    $e->getCodeBarre(),
                    $e->getEdition()?->getOeuvre()?->getTitre() ?? '',
                    $e->getSite()?->value ?? '',
                    $e->getStatut()->value
                ),
                'label' => 'Exemplaire à transférer',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('site_destination', EnumType::class, [
                'class' => Site::class,
                'label' => 'Site de destination',
                'attr' => ['class' => 'form-select'],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            try {
                $transferService->demanderTransfert($data['exemplaire'], $data['site_destination']);
                $this->addFlash('success', 'Demande de transfert enregistrée.');

                return $this->redirectToRoute('app_transfert_index');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('bibliothecaire/transfert/index.html.twig', [
            'form' => $form,
            'transferts' => $transfertRepository->findBy([], ['date_demande' => 'DESC', 'id' => 'DESC']),
        ]);
    }

    #[Route('/{id}/expedier', name: 'app_transfert_expedier', methods: ['POST'])]
    public function expedier(Transfert $transfert, Request $request, TransferService $transferService): Response
    {
        if ($this->isCsrfTokenValid('transfert_expedier' . $transfert->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $transferService->expedierTransfert($transfert);
                $this->addFlash('info', sprintf('Transfert #%d expédié.', $transfert->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_transfert_index');
    }

    #[Route('/{id}/recevoir', name: 'app_transfert_recevoir', methods: ['POST'])]
    public function recevoir(Transfert $transfert, Request $request, TransferService $transferService): Response
    {
        if ($this->isCsrfTokenValid('transfert_recevoir' . $transfert->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $transferService->recevoirTransfert($transfert);
                $this->addFlash('success', sprintf('Transfert #%d réceptionné sur %s.', $transfert->getId(), $transfert->getSiteDestination()?->value ?? ''));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_transfert_index');
    }

    #[Route('/{id}/annuler', name: 'app_transfert_annuler', methods: ['POST'])]
    public function annuler(Transfert $transfert, Request $request, TransferService $transferService): Response
    {
        if ($this->isCsrfTokenValid('transfert_annuler' . $transfert->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $transferService->annulerTransfert($transfert);
                $this->addFlash('warning', sprintf('Transfert #%d annulé.', $transfert->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_transfert_index');
    }
}
