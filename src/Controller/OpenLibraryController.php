<?php

namespace App\Controller;

use App\Service\OpenLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
class OpenLibraryController extends AbstractController
{
    #[Route('/admin/openlibrary/recherche', name: 'app_openlibrary_recherche', methods: ['GET', 'POST'])]
    public function recherche(Request $request, OpenLibraryService $openLibraryService): Response
    {
        $form = $this->createFormBuilder()
            ->add('isbn', TextType::class, [
                'label' => 'Code ISBN (10 ou 13 chiffres)',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Ex : 9782070360024',
                ],
            ])
            ->getForm();

        $form->handleRequest($request);

        $resultat = null;
        $searched = false;
        $isbn = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $searched = true;
            $isbn = (string) ($form->getData()['isbn'] ?? '');
            $resultat = $openLibraryService->rechercherParIsbn($isbn);
        }

        return $this->render('openlibrary/recherche.html.twig', [
            'form' => $form,
            'resultat' => $resultat,
            'searched' => $searched,
            'isbn' => $isbn,
        ]);
    }
}
