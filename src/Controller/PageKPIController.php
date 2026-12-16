<?php

namespace App\Controller;

use App\Repository\ChantierRepository;
use App\Repository\PosteRepository;
use App\Repository\ChantierPosteRepository;
use App\Repository\InterEmployeRepository;
use App\Repository\InterPrestataireRepository;
use App\Repository\LigneDevisRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageKPIController extends AbstractController
{
    #[Route('/page/kpi', name: 'app_page_kpi')]
    public function index(
        ChantierRepository $chantierRepository,
        PosteRepository $posteRepository,
        ChantierPosteRepository $chantierPosteRepository,
        InterEmployeRepository $interEmployeRepository,
        InterPrestataireRepository $interPrestataireRepository,
        LigneDevisRepository $ligneDevisRepository
    ): Response {
        // Les chantiers non archivés (archive = 0)
        $chantiers = $chantierRepository->findBy(['archive' => 0]);

        //  Tout commence à 0
        $postes = $posteRepository->findBy([], ['ordre' => 'ASC']);

        $vendusHt = [];
        $fournituresHt = [];
        $coutsPrestations = [];
        $coutsMainOeuvre = [];
        $coutsRevient = [];
        $margesHt = [];
        $margesVentes = [];
        $rentabilitesCout = [];
        $posteValide = [];

        foreach ($postes as $poste) {
            $id = $poste->getId();
            $vendusHt[$id] = 0;
            $fournituresHt[$id] = 0;
            $coutsPrestations[$id] = 0;
            $coutsMainOeuvre[$id] = 0;
            $margesVentes[$id] = 0;
            $rentabilitesCout[$id] = 0;
            $posteValide[$id] = true; 
        }

        // Vendu HT et fournitures
        foreach ($chantierPosteRepository->findAll() as $cp) {
            if (in_array($cp->getChantier(), $chantiers, true)) {
                $id = $cp->getPoste()->getId();
                $vendusHt[$id] = $vendusHt[$id] + $cp->getMontantVenduHt();
                $fournituresHt[$id] = $fournituresHt[$id] + $cp->getMontantFournituresHt();
            }
        }

        //  Prestations 
        foreach ($ligneDevisRepository->findAll() as $ligne) {
            if (in_array($ligne->getDevis()->getChantier(), $chantiers, true)) {
                $id = $ligne->getPrestation()->getPoste()->getId();
                $coutsPrestations[$id] = $coutsPrestations[$id] + $ligne->getMontantHt();
            }
        }

        // Main-d'oeuvre 
        foreach ($interEmployeRepository->findAll() as $inter) {
            if (in_array($inter->getChantier(), $chantiers, true)) {
                $id = $inter->getPoste()->getId();
                $cout = $inter->getNbHeures() * $inter->getEmploye()->getCoutHrHt();
                $coutsMainOeuvre[$id] = $coutsMainOeuvre[$id] + $cout;
            }
        }

        // Main-d'oeuvre 
        foreach ($interPrestataireRepository->findAll() as $interP) {
            if (in_array($interP->getChantier(), $chantiers, true)) {
                $id = $interP->getPoste()->getId();
                $coutsMainOeuvre[$id] = $coutsMainOeuvre[$id] + $interP->getMontantHt();
            }
        }

        // 7. Marges et totaux
        $postesAffiches = [];
        $totalVenduHt = 0;
        $coutRevientHT = 0;
        $sommeMargeHT = 0;
        $tauxMargeSurVentes = 0;

        foreach ($postes as $poste) {
            $id = $poste->getId();
            $coutsRevient[$id] = $fournituresHt[$id] + $coutsMainOeuvre[$id];
            $margesHt[$id] = $vendusHt[$id] - $coutsRevient[$id];

            if ($vendusHt[$id] > 0) {
                $margesVentes[$id] = $margesHt[$id] / $vendusHt[$id] * 100;
            }
            if ($coutsRevient[$id] > 0) {
                $rentabilitesCout[$id] = $margesHt[$id] / $coutsRevient[$id] * 100;
            }

            if ($poste->isVisible('CHA')) {
                $postesAffiches[] = $poste;
                $totalVenduHt = $totalVenduHt + $vendusHt[$id];
                $coutRevientHT = $coutRevientHT + $coutsRevient[$id];
                $sommeMargeHT = $sommeMargeHT + $margesHt[$id];
            }
        }

        if ($totalVenduHt > 0) {
            $tauxMargeSurVentes = $sommeMargeHT / $totalVenduHt * 100;
        }

        return $this->render('page_kpi/index.html.twig', [
            'postes' => $postesAffiches,
            'vendusHt' => $vendusHt,
            'fournituresHt' => $fournituresHt,
            'coutsPrestations' => $coutsPrestations,
            'coutsMainOeuvre' => $coutsMainOeuvre,
            'coutsRevient' => $coutsRevient,
            'margesHt' => $margesHt,
            'margesVentes' => $margesVentes,
            'rentabilitesCout' => $rentabilitesCout,
            'posteValide' => $posteValide,
            'totalVenduHt' => $totalVenduHt,
            'coutRevientHT' => $coutRevientHT,
            'sommeMargeHT' => $sommeMargeHT,
            'tauxMargeSurVentes' => $tauxMargeSurVentes,
        ]);
    }
}