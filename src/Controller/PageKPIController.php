<?php

namespace App\Controller;

use App\Repository\PosteRepository;
use App\Repository\ChantierPosteRepository;
use App\Repository\VisibiliteRepository;
use App\Repository\VisibilitePosteRepository;
use App\Repository\DevisRepository;
use App\Repository\ChantierRepository;
use App\Repository\LigneDevisSupplementaireRepository;
use App\Repository\InterEmployeRepository;
use App\Repository\EmployeRepository;
//use App\Repository\PrestataireRepository;
use App\Repository\DevisPrestationRepository;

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
        DevisRepository $devisRepository,
        ChantierRepository $chantierRepository,
        LigneDevisSupplementaireRepository $ligneDevisSupplementaireRepository,
        InterEmployeRepository $interEmployeRepository,
        EmployeRepository $employeRepository,
//        PrestataireRepository $prestataireRepository,
        DevisPrestationRepository $devisPrestationRepository,

    ): Response {
        $postes = $posteRepository->findAll();
        $chantierPostes = $chantierPosteRepository->findAll();
        $visibilitePoste = $visibilitePosteRepository->findAll();
        $visibilite = $visibiliteRepository->findAll();
        $devis = $devisRepository->findAll();
        $chantier = $chantierRepository->findAll();
        $ligneDevisSupp = $ligneDevisSupplementaireRepository->findAll();
        $interEmpl = $interEmployeRepository->findAll();
        $emplo = $employeRepository->findAll();
//        $presta = $prestataireRepository->findAll();
        $devisPresta = $devisPrestationRepository->findAll();

        return $this->render('page_kpi/index.html.twig', [
            'page_kpi' => 'PageKPIController',
            'poste' => $postes,
            'chantier-poste' => $chantierPostes,
            'visibilite-poste' => $visibilitePoste,
            'visibilite' => $visibilite,
            'devis' => $devis,
            'chantier' => $chantier,
            'ligne-devis-supplementaire' => $ligneDevisSupp,
            'inter-employe' => $interEmpl,
            'employe' => $emplo,
//            'prestataire' => $presta,
            'devis-prestataire' => $devisPresta,
        ]);
    }
}