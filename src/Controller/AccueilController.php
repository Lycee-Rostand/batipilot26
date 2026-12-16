<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/accueil')]
final class AccueilController extends AbstractController
{
    #[Route(name: 'app_accueil_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('accueil/index.html.twig');
    }
}
