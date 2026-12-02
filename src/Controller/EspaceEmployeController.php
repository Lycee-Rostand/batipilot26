<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/espace-employe')]
final class EspaceEmployeController extends AbstractController
{
    #[Route(name: 'app_espace_employe_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('espace_employe/index.html.twig');
    }

    #[Route('/chantiers', name: 'app_espace_employe_chantiers', methods: ['GET'])]
    public function chantiers(): Response
    {
        return $this->render('espace_employe/chantier/index.html.twig');
    }

    #[Route('/chantiers/suivi', name: 'app_espace_employe_chantier_suivi', methods: ['GET'])]
    public function chantierSuivi(): Response
    {
        return $this->render('espace_employe/chantier/suivi.html.twig');
    }
}
