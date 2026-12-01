<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Exemplaire;
use App\Entity\Pret;
use App\Enum\StatutPret;
use App\Repository\PretRepository;
use App\Service\LoanService;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/pret')]
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class PretController extends AbstractController
{
    #[Route('', name: 'app_pret_index', methods: ['GET'])]
    public function index(PretRepository $pretRepository): Response
    {
        $prets = $pretRepository->findBy(
            ['statut' => StatutPret::EN_COURS],
            ['date_fin_prevue' => 'ASC']
        );

        return $this->render('pret/index.html.twig', [
            'prets' => $prets,
        ]);
    }

    #[Route('/new', name: 'app_pret_new', methods: ['GET', 'POST'])]
    public function new(Request $request, LoanService $loanService): Response
    {
        $form = $this->createFormBuilder(['date_debut' => new \DateTime()])
            ->add('adherent', EntityType::class, [
                'class' => Adherent::class,
                'choice_label' => static fn (Adherent $a): string => sprintf('%s — %s %s', $a->getNumeroAdherent(), $a->getPrenom(), $a->getNom()),
                'label' => 'Adhérent',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('exemplaire', EntityType::class, [
                'class' => Exemplaire::class,
                'choice_label' => static fn (Exemplaire $e): string => sprintf('%s — %s (%s)', $e->getCodeBarre(), $e->getEdition()?->getOeuvre()?->getTitre() ?? '', $e->getSite()?->value ?? ''),
                'label' => 'Exemplaire',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('date_debut', DateTimeType::class, [
                'widget' => 'single_text',
                'label' => 'Date de début',
                'attr' => ['class' => 'form-control'],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            try {
                $loanService->emprunter(
                    $data['adherent'],
                    $data['exemplaire'],
                    $data['date_debut']
                );
                $this->addFlash('success', 'Prêt enregistré avec succès.');

                return $this->redirectToRoute('app_pret_index');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('pret/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/retour', name: 'app_pret_retour', methods: ['POST'])]
    public function retour(Pret $pret, Request $request, LoanService $loanService): Response
    {
        if ($this->isCsrfTokenValid('retour' . $pret->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $loanService->retourner($pret, new \DateTime());
                $this->addFlash('success', sprintf('Le prêt #%d a été marqué comme rendu.', $pret->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_pret_index');
    }

    #[Route('/{id}/renouveler', name: 'app_pret_renouveler', methods: ['POST'])]
    public function renouveler(Pret $pret, Request $request, LoanService $loanService): Response
    {
        if ($this->isCsrfTokenValid('renouveler' . $pret->getId(), $request->getPayload()->getString('_token'))) {
            try {
                $loanService->renouveler($pret, new \DateTime());
                $this->addFlash('success', sprintf('Le prêt #%d a été renouvelé.', $pret->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_pret_index');
    }
}
