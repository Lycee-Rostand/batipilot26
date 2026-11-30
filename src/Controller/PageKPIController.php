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

        // 1. Filtrer les postes : code contenant 'c', archive = 0 et ligneDevisSupplementaire non nulle
        $posteActifs = [];
        foreach ($visibilitePoste as $vp) {
            $visibiliteItem = $vp->getVisibilite();
            $poste = $vp->getPoste();

            if ($visibiliteItem !== null && $poste !== null) {
                $code = $visibiliteItem->getCode();
                $archive = $vp->getArchive();
                $ligneSupp = $poste->getLigneDevisSupplementaire();

                if ($code !== null && str_contains($code, 'c') && $archive === 0 && $ligneSupp !== null) {
                    $posteActifs[$poste->getId()] = $poste;
                }
            }
        }

        // 2. Trier les postes filtrés par ordre croissant
        usort($posteActifs, function ($posteA, $posteB) {
            $ordreA = $posteA->getOrdre();
            if ($ordreA === null) {
                $ordreA = 0;
            }

            $ordreB = $posteB->getOrdre();
            if ($ordreB === null) {
                $ordreB = 0;
            }

            if ($ordreA === $ordreB) {
                return 0;
            }
            if ($ordreA < $ordreB) {
                return -1;
            }
            return 1;
        });

        return $this->render('page_kpi/index.html.twig', [
            'postes' => $posteActifs,
            'chantierPostes' => $chantierPostes,
            'visibilitePostes' => $visibilitePoste,
            'visibilites' => $visibilite,
            'devis' => $devis,
            'chantiers' => $chantier,
            'lignesDevisSupp' => $ligneDevisSupp,
            'interEmployes' => $interEmpl,
            'employes' => $emplo,
            // 'prestataires' => $presta,
            'devisPrestations' => $devisPresta,
        ]);
    }
}