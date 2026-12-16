<?php

namespace App\Controller;

use App\Repository\PosteRepository;
use App\Repository\ChantierPosteRepository;
use App\Repository\InterEmployeRepository;
use App\Repository\InterPrestataireRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageKPIController extends AbstractController
{
    #[Route('/page/kpi', name: 'app_page_kpi')]
    public function index(
        PosteRepository $posteRepository,
        ChantierPosteRepository $chantierPosteRepository,
        InterEmployeRepository $interEmployeRepository,
        InterPrestataireRepository $interPrestataireRepository
    ): Response {
        $postes = $posteRepository->findAll();
        $chantierPostes = $chantierPosteRepository->findAll();
        $interEmpl = $interEmployeRepository->findAll();
        $interPresta = $interPrestataireRepository->findAll();

        // Filtre postes actifs
        $posteActifs = [];
        foreach ($postes as $poste) {
            if ($poste->isVisible('CHA')) {
                $posteActifs[] = $poste;
            }
        }

        // Initialisation 
        $vendusHt = [];
        $fournituresHt = [];
        $coutsPrestations = [];
        $coutsMainOeuvre = [];
        $coutsRevient = [];
        $margesHt = [];
        $margesVentes = [];
        $rentabilitesCout = [];
        $posteValide = [];

        foreach ($posteActifs as $poste) {
            $id = $poste->getId();
            $vendusHt[$id] = 0;
            $fournituresHt[$id] = 0;
            $coutsPrestations[$id] = 0;
            $coutsMainOeuvre[$id] = 0;
            $coutsRevient[$id] = 0;
            $margesHt[$id] = 0;
            $margesVentes[$id] = 0;
            $rentabilitesCout[$id] = 0;
            $posteValide[$id] = false;
        }

        // Calcul Vendu HT et Fournitures HT 
        foreach ($chantierPostes as $cp) {
            $poste = $cp->getPoste();
            $chantier = $cp->getChantier();

            if ($poste && $chantier) {
                if ($chantier->getArchive() == 0) {
                    $posteId = $poste->getId();
                    if (isset($vendusHt[$posteId])) {
                        $montantVendu = $cp->getMontantVenduHt();
                        if ($montantVendu == null) {
                            $montantVendu = 0;
                        }
                        $vendusHt[$posteId] = $vendusHt[$posteId] + $montantVendu;

                        $montantFourniture = $cp->getMontantFournituresHt();
                        if ($montantFourniture == null) {
                            $montantFourniture = 0;
                        }
                        $fournituresHt[$posteId] = $fournituresHt[$posteId] + $montantFourniture;
                    }
                }
            }
        }

        // Calcul Main d'oeuvre  
        foreach ($interEmpl as $inter) {
            $poste = $inter->getPoste();
            $employe = $inter->getEmploye();
            $chantier = $inter->getChantier();

            if ($poste && $employe && $chantier) {
                if ($chantier->getArchive() == 0) {
                    $posteId = $poste->getId();
                    if (isset($coutsMainOeuvre[$posteId])) {
                        $heures = $inter->getNbHeures();
                        if ($heures == null) {
                            $heures = 0;
                        }

                        $coutHoraire = $employe->getCoutHrHt();
                        if ($coutHoraire == null) {
                            $coutHoraire = 0;
                        }

                        $coutsMainOeuvre[$posteId] = $coutsMainOeuvre[$posteId] + ($heures * $coutHoraire);
                    }
                }
            }
        }

        // Calcul Main d'oeuvre / prestataires
        foreach ($interPresta as $interP) {
            $poste = $interP->getPoste();
            $chantier = $interP->getChantier();

            if ($poste && $chantier) {
                if ($chantier->getArchive() == 0) {
                    $posteId = $poste->getId();
                    if (isset($coutsMainOeuvre[$posteId])) {
                        $montantPresta = $interP->getMontantHt();
                        if ($montantPresta == null) {
                            $montantPresta = 0;
                        }
                        $coutsMainOeuvre[$posteId] = $coutsMainOeuvre[$posteId] + $montantPresta;
                    }
                }
            }
        }

        // Calcul Coût de revient, Marge HT, Marge/Ventes et Rentabilité 
        foreach ($posteActifs as $poste) {
            $id = $poste->getId();
            $coutsRevient[$id] = $fournituresHt[$id] + $coutsPrestations[$id] + $coutsMainOeuvre[$id];

            if ($coutsPrestations[$id] > 0 || $coutsMainOeuvre[$id] > 0) {
                $posteValide[$id] = true;
                $margesHt[$id] = $vendusHt[$id] - $coutsRevient[$id];

                if ($vendusHt[$id] > 0) {
                    $margesVentes[$id] = ($margesHt[$id] / $vendusHt[$id]) * 100;
                }

                if ($coutsRevient[$id] > 0) {
                    $rentabilitesCout[$id] = ($margesHt[$id] / $coutsRevient[$id]) * 100;
                }
            }
        }

        // Calculs Vue d'ensemble
        $totalVenduHT = 0;
        $coutRevientHT = 0;
        $sommeMargeHT = 0;
        $tauxMargeSurVentes = 0;

        foreach ($posteActifs as $poste) {
            $id = $poste->getId();
            if ($posteValide[$id]) {
                $totalVenduHT = $totalVenduHT + $vendusHt[$id];
                $coutRevientHT = $coutRevientHT + $coutsRevient[$id];
                $sommeMargeHT = $sommeMargeHT + $margesHt[$id];
            }
        }

        if ($totalVenduHT > 0) {
            $tauxMargeSurVentes = ($sommeMargeHT / $totalVenduHT) * 100;
        }

        return $this->render('page_kpi/index.html.twig', [
            'postes' => $posteActifs,
            'vendusHt' => $vendusHt,
            'fournituresHt' => $fournituresHt,
            'coutsPrestations' => $coutsPrestations,
            'coutsMainOeuvre' => $coutsMainOeuvre,
            'coutsRevient' => $coutsRevient,
            'margesHt' => $margesHt,
            'margesVentes' => $margesVentes,
            'rentabilitesCout' => $rentabilitesCout,
            'posteValide' => $posteValide,
            'totalVenduHt' => $totalVenduHT,
            'coutRevientHT' => $coutRevientHT,
            'sommeMargeHT' => $sommeMargeHT,
            'tauxMargeSurVentes' => $tauxMargeSurVentes,
        ]);
    }
}