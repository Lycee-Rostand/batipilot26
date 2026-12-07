<?php

namespace App\Controller;

use App\Repository\PosteRepository;
use App\Repository\ChantierPosteRepository;
use App\Repository\VisibiliteRepository;
use App\Repository\VisibilitePosteRepository;
use App\Repository\DevisRepository;
use App\Repository\ChantierRepository;
use App\Repository\LigneDevisRepository;
use App\Repository\LigneDevisSupplementaireRepository;
use App\Repository\InterEmployeRepository;
use App\Repository\EmployeRepository;
use App\Repository\PrestataireRepository;
use App\Repository\DevisPrestationRepository;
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
        VisibiliteRepository $visibiliteRepository,
        VisibilitePosteRepository $visibilitePosteRepository,
        DevisRepository $devisRepository,
        ChantierRepository $chantierRepository,
        LigneDevisRepository $ligneDevisRepository,
        LigneDevisSupplementaireRepository $ligneDevisSupplementaireRepository,
        InterEmployeRepository $interEmployeRepository,
        EmployeRepository $employeRepository,
        PrestataireRepository $prestataireRepository,
        DevisPrestationRepository $devisPrestationRepository,
        InterPrestataireRepository $interPrestataireRepository,
    ): Response {
        $postes = $posteRepository->findAll();
        $chantierPostes = $chantierPosteRepository->findAll();
        $visibilitePoste = $visibilitePosteRepository->findAll();
        $visibilite = $visibiliteRepository->findAll();
        $devis = $devisRepository->findAll();
        $chantier = $chantierRepository->findAll();
        $lignesDevis = $ligneDevisRepository->findAll();
        $ligneDevisSupp = $ligneDevisSupplementaireRepository->findAll();
        $interEmpl = $interEmployeRepository->findAll();
        $emplo = $employeRepository->findAll();
        $presta = $prestataireRepository->findAll();
        $devisPresta = $devisPrestationRepository->findAll();
        $interPresta = $interPrestataireRepository->findAll();

        // filtrage des postes actifs
        $posteActifs = [];
        foreach ($postes as $poste) {
            if ($poste->isVisible('CHA')) {
                if ($poste->isVisible(0)) {
                    $posteActifs[] = $poste;
                }
            }
        }

        // initialisation Vendu HT
        $vendusHt = [];
        foreach ($posteActifs as $poste) {
            $vendusHt[$poste->getId()] = 0;
        }

        // initialisation Fourniture
        $fournituresHt = [];
        foreach ($posteActifs as $poste) {
            $fournituresHt[$poste->getId()] = 0;
        }

        // initialisation Prestation
        $coutsPrestations = [];
        foreach ($posteActifs as $poste) {
            $coutsPrestations[$poste->getId()] = 0;
        }

        // initialisation Main d'oeuvre
        $coutsMainOeuvre = [];
        foreach ($posteActifs as $poste) {
            $coutsMainOeuvre[$poste->getId()] = 0;
        }

        // initialisation Marge HT
        $margesHt = [];
        foreach ($posteActifs as $poste) {
            $margesHt[$poste->getId()] = 0;
        }

        // initialisation Marge / Ventes
        $margesVentes = [];
        foreach ($posteActifs as $poste) {
            $margesVentes[$poste->getId()] = 0;
        }

        // calcul Vendu HT
        foreach ($chantierPostes as $cp) {
            $poste = $cp->getPoste();
            if ($poste == null) {
                continue;
            }

            $posteId = $poste->getId();
            if (!isset($vendusHt[$posteId])) {
                continue;
            }

            $montantVendu = $cp->getMontantVenduHt();
            if ($montantVendu == null) {
                $montantVendu = 0;
            }

            $vendusHt[$posteId] = $vendusHt[$posteId] + $montantVendu;
        }

        // ajout devis supplementaire dans Vendu HT
        foreach ($posteActifs as $poste) {
            $ligneSupp = $poste->getLigneDevisSupplementaire();
            if ($ligneSupp != null) {
                $posteId = $poste->getId();
                $montantSupp = $ligneSupp->getMontant();
                if ($montantSupp == null) {
                    $montantSupp = 0;
                }

                $vendusHt[$posteId] = $vendusHt[$posteId] + $montantSupp;
            }
        }

        // calcul Fourniture
        foreach ($chantierPostes as $cp) {
            $poste = $cp->getPoste();
            if ($poste == null) {
                continue;
            }

            $posteId = $poste->getId();
            if (!isset($fournituresHt[$posteId])) {
                continue;
            }

            $montantFourniture = $cp->getMontantFournituresHt();
            if ($montantFourniture == null) {
                $montantFourniture = 0;
            }

            $fournituresHt[$posteId] = $fournituresHt[$posteId] + $montantFourniture;
        }

        // calcul Prestation
        foreach ($lignesDevis as $ligne) {
            $prestation = $ligne->getPrestation();
            if ($prestation == null) {
                continue;
            }

            $poste = $prestation->getPoste();
            if ($poste == null) {
                continue;
            }

            $posteId = $poste->getId();
            if (!isset($coutsPrestations[$posteId])) {
                continue;
            }

            $montantLigne = $ligne->getMontantHt();
            if ($montantLigne == null) {
                $montantLigne = 0;
            }

            $coutsPrestations[$posteId] = $coutsPrestations[$posteId] + $montantLigne;
        }

        // calcul Main d'oeuvre (employe)
        foreach ($interEmpl as $inter) {
            $poste = $inter->getPoste();
            if ($poste == null) {
                continue;
            }

            $employe = $inter->getEmploye();
            if ($employe == null) {
                continue;
            }

            $posteId = $poste->getId();
            if (!isset($coutsMainOeuvre[$posteId])) {
                continue;
            }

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

        // calcul Main d'oeuvre (prestataire)
        foreach ($interPresta as $interP) {
            $poste = $interP->getPoste();
            if ($poste == null) {
                continue;
            }

            $posteId = $poste->getId();
            if (!isset($coutsMainOeuvre[$posteId])) {
                continue;
            }

            $montantPresta = $interP->getMontantHt();
            if ($montantPresta == null) {
                $montantPresta = 0;
            }

            $coutsMainOeuvre[$posteId] = $coutsMainOeuvre[$posteId] + $montantPresta;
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

        return $this->render('page_kpi/index.html.twig', [
            'postes' => $posteActifs,
            'chantierPostes' => $chantierPostes,
            'visibilitePostes' => $visibilitePoste,
            'visibilites' => $visibilite,
            'devis' => $devis,
            'chantiers' => $chantier,
            'lignesDevis' => $lignesDevis,
            'lignesDevisSupp' => $ligneDevisSupp,
            'interEmployes' => $interEmpl,
            'employes' => $emplo,
            'prestataires' => $presta,
            'devisPrestations' => $devisPresta,
            'vendusHt' => $vendusHt,
            'fournituresHt' => $fournituresHt,
            'coutsPrestations' => $coutsPrestations,
            'coutsMainOeuvre' => $coutsMainOeuvre,
            'margesHt' => $margesHt,
            'margesVentes' => $margesVentes,
        ]);
    }
}