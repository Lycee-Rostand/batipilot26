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

        $coutsMainOeuvre = [];
        foreach ($posteActifs as $poste) {
            $coutsMainOeuvre[$poste->getId()] = 0;
        }

        // Prix main oeuvre par poste
        foreach ($interEmpl as $inter) {
            $poste = $inter->getPoste();
            $employe = $inter->getEmploye();
            $chantierItem = $inter->getChantier();

            if ($poste !== null && $employe !== null && $chantierItem !== null) {
                if ($chantierItem->getArchive() === 0) {
                    $posteId = $poste->getId();

                    if (isset($coutsMainOeuvre[$posteId])) {
                        $heures = $inter->getNbHeures();
                        if ($heures === null) {
                            $heures = 0;
                        }

                        $coutsMainOeuvre[$posteId] += $heures * $employe->getCoutHrMo();
                    }
                }
            }
        }

        $vendusHt = [];
        foreach ($posteActifs as $poste) {
            $vendusHt[$poste->getId()] = 0;
        }

        $fournituresHt = [];
        foreach ($posteActifs as $poste) {
            $fournituresHt[$poste->getId()] = 0;
        }

        // montantVenduHt
        foreach ($chantierPostes as $cp) {
            $poste = $cp->getPoste();
            $chantierItem = $cp->getChantier();

            if ($poste !== null && $chantierItem !== null) {
                if ($chantierItem->getArchive() === 0) {
                    $posteId = $poste->getId();

                    if (isset($vendusHt[$posteId])) {
                        $montant = $cp->getMontantVenduHt();
                        if ($montant !== null) {
                            $vendusHt[$posteId] += $montant;
                        }
                        $montantFournitures = $cp->getMontantFournituresHt();
                        if ($montantFournitures !== null) {
                            $fournituresHt[$posteId] += $montantFournitures;
                        }
                    }
                }
            }
        }

        foreach ($chantierPostes as $cp) {
            $poste = $cp->getPoste();
            $chantierItem = $cp->getChantier();
        }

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
            'coutsMainOeuvre' => $coutsMainOeuvre,
            'vendusHt' => $vendusHt,
            'fournituresHt' => $fournituresHt,
        ]);
    }
}