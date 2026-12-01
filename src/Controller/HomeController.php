<?php

namespace App\Controller;

use App\Entity\Oeuvre;
use App\Repository\OeuvreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
    public function catalogue(OeuvreRepository $oeuvreRepository): Response
    {
        return $this->render('home/catalogue.html.twig', [
            'oeuvres' => $oeuvreRepository->findBy([], ['titre' => 'ASC']),
        ]);
    }

    #[Route('/catalogue/{id}', name: 'app_catalogue_show', methods: ['GET'])]
    public function show(Oeuvre $oeuvre): Response
    {
        return $this->render('home/show.html.twig', [
            'oeuvre' => $oeuvre,
        ]);
    }
}
