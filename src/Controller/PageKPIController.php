<?php

namespace App\Controller;

use App\Repository\ChantierPosteRepository;
use App\Repository\PosteRepository;

use App\Repository\VisibiliteRepository;
use App\Repository\VisibilitePosteRepository;

use App\Repository\LigneDevisSupplementaireRepository;
use App\Repository\DevisRepository;
use App\Repository\ChantierRepository;
use App\Repository\PrestataireRepository;
use App\Repository\InterEmployeRepository;
use App\Repository\EmployeRepository;




use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageKPIController extends AbstractController
{
    #[Route('/page/kpi', name: 'app_page_kpi')]
    public function index(
        PosteRepository $posteRepository,
        ChantierPosteRepository $chantierPosteRepository,
        VisibiliteRepository $visibiliteRepository,
        VisibilitePosteRepository $visibilitePosteRepository,

    ): Response {
        $postes = $posteRepository->findAll();
        $chantierPostes = $chantierPosteRepository->findAll();
        $visibilitePoste = $visibilitePosteRepository->findAll();
        $visibilite = $visibiliteRepository->findAll();

        return $this->render('page_kpi/index.html.twig', [
            'controller_name' => 'PageKPIController',
            'postes' => $postes,
            'chantier_postes' => $chantierPostes,
            'visibilite-poste' => $visibilitePoste,
            'visibilite' => $visibilite,
        ]);
    }
}