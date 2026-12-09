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

        // filtrage des postes actifs
        $posteActifs = [];
        foreach ($postes as $poste) {
            if ($poste->isVisible('CHA')) {
                $posteActifs[] = $poste;
            }
        }
        
        // Variables vue ensemble
        $totalVenduHT = 0;
        $coutRevientHT = 0;
        $sommeMargeHT = 0;
        $tauxMargeSurVentes = 0;
        $rentabiliteCout = 0 ;
        $coutRevient = 0;

        // initialisation des variables 
        $vendusHt = [];
        $margesVentes = [];
        $fournituresHt = [];
        $coutsPrestations = [];
        $coutsMainOeuvre = [];
        $margesHt = [];

        // attribuer les variables aux postes actifs
        foreach ($posteActifs as $poste) {
            $vendusHt[$poste->getId()] = 0;
            $fournituresHt[$poste->getId()] = 0;
            $coutsPrestations[$poste->getId()] = 0;
            $coutsMainOeuvre[$poste->getId()] = 0;
            $margesHt[$poste->getId()] = 0;
            $margesVentes[$poste->getId()] = 0;
        }

        // calcul Vendu HT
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
                    }
                }
            }
        }

        // calcul Fourniture
        foreach ($chantierPostes as $cp) {
            $poste = $cp->getPoste();
            $chantier = $cp->getChantier();

            if ($poste && $chantier) {
                if ($chantier->getArchive() == 0) {
                    $posteId = $poste->getId();
                    if (isset($fournituresHt[$posteId])) {
                        $montantFourniture = $cp->getMontantFournituresHt();
                        if ($montantFourniture == null) {
                            $montantFourniture = 0;
                        }
                        $fournituresHt[$posteId] = $fournituresHt[$posteId] + $montantFourniture;
                    }
                }
            }
        }

        // calcul Prestation (prestataires)
        foreach ($interPresta as $interP) {
            $poste = $interP->getPoste();
            $chantier = $interP->getChantier();

            if ($poste && $chantier) {
                if ($chantier->getArchive() == 0) {
                    $posteId = $poste->getId();
                    if (isset($coutsPrestations[$posteId])) {
                        $montantPresta = $interP->getMontantHt();
                        if ($montantPresta == null) {
                            $montantPresta = 0;
                        }
                        $coutsPrestations[$posteId] = $coutsPrestations[$posteId] + $montantPresta;
                    }
                }
            }
        }

        // calcul Main d'oeuvre (employe)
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

        // calcul Marge HT
        foreach ($posteActifs as $poste) {
            $id = $poste->getId();
            $totalDepenses = $fournituresHt[$id] + $coutsPrestations[$id] + $coutsMainOeuvre[$id];
            $margesHt[$id] = $vendusHt[$id] - $totalDepenses;
        }

        // calcul Marge / Ventes
        foreach ($posteActifs as $poste) {
            $id = $poste->getId();
            if ($vendusHt[$id] > 0) {
                $margesVentes[$id] = ($margesHt[$id] / $vendusHt[$id]) * 100;
            }
        }

        // Caclculs pour vue ensemble
        foreach ($posteActifs as $poste) {
            $id = $poste->getId();

            $coutRevient = $fournituresHt[$id] + $coutsPrestations[$id] + $coutsMainOeuvre[$id];
            $totalVenduHT = $totalVenduHT + $vendusHt[$id];
            $coutRevientHT = $coutRevientHT + $fournituresHt[$id] + $coutsPrestations[$id] + $coutsMainOeuvre[$id];
            $sommeMargeHT = $totalVenduHT - $coutRevientHT;
            $tauxMargeSurVentes = round($coutRevientHT / $totalVenduHT,4) * 100;
            $rentabiliteCout = ($margesHt[$id] / $coutRevient) * 100 ;
        }

        // envoi des varialbles dans le twig templates/page_pki/index.html.twig
        return $this->render('page_kpi/index.html.twig', [
            'postes' => $posteActifs,
            'vendusHt' => $vendusHt,
            'fournituresHt' => $fournituresHt,
            'coutsPrestations' => $coutsPrestations,
            'coutsMainOeuvre' => $coutsMainOeuvre,
            'margesHt' => $margesHt,
            'margesVentes' => $margesVentes,
        // partie vue ensemble
            'totalVenduHt' => $totalVenduHT,
            'coutRevientHT' => $coutRevientHT,
            'sommeMargeHT' => $sommeMargeHT,
            'tauxMargeSurVentes' => $tauxMargeSurVentes,
            'rentabiliteCout' => $rentabiliteCout,
        // partie detail tableau
            'coutRevient' => $coutRevient,
        ]);
    }
}