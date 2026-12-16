<?php

namespace App\DataFixtures;

use App\Entity\Chantier;
use App\Entity\ChantierPoste;
use App\Entity\ChantierTache;
use App\Entity\Employe;
use App\Entity\InterEmploye;
use App\Entity\InterPrestataire;
use App\Entity\Poste;
use App\Entity\Prestataire;
use App\Entity\StatutChantier;
use App\Entity\Tache;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Chantiers fictifs (issus des devis signés) avec leurs postes, l'avancement de leurs tâches,
 * les heures des employés et les interventions des prestataires (données d'exemple).
 */
class ChantierFixtures extends Fixture implements DependentFixtureInterface
{
    /** clé => [référence, statut, date de démarrage, date de fin prévue, archivé (0/1), commentaire] */
    private const CHANTIERS = [
        1 => ['CHT-2026-001', 'termine',     '2026-03-02', '2026-03-27', 0, 'Chantier livré sans réserve'],
        2 => ['CHT-2026-002', 'termine',     '2026-03-16', '2026-04-10', 0, null],
        3 => ['CHT-2026-003', 'en_cours',    '2026-10-12', '2026-12-04', 0, 'Livraison de l\'escalier prévue fin novembre'],
        4 => ['CHT-2026-004', 'en_pause',    '2026-09-21', '2026-11-13', 0, 'En attente de la livraison des poutres'],
        5 => ['CHT-2026-005', 'a_planifier', '2027-01-11', '2027-02-19', 0, null],
        6 => ['CHT-2025-014', 'archive',     '2025-10-06', '2025-11-14', 1, null],
    ];

    /** chantier => [poste => [montant vendu HT, montant fournitures HT]] */
    private const POSTES = [
        1 => ['structure' => [10909.09, 3200.00], 'plancher' => [2436.40, 900.00], 'couverture' => [1818.18, 1100.00],
              'platrerie_isolation' => [3033.28, 1250.00], 'platrerie_cloison' => [2909.12, 980.00]],
        2 => ['structure' => [10181.92, 2950.00], 'couverture' => [909.09, 560.00], 'platrerie_isolation' => [2654.12, 1080.00],
              'electricite' => [1636.38, 420.00]],
        3 => ['structure' => [13295.25, 3900.00], 'plancher' => [3654.60, 1350.00], 'escalier' => [3181.82, 1900.00],
              'platrerie_isolation' => [4265.55, 1700.00], 'platrerie_cloison' => [3636.40, 1150.00], 'plomberie' => [1818.18, 650.00]],
        4 => ['structure' => [12090.84, 3500.00], 'plancher' => [2923.68, 1050.00], 'platrerie_isolation' => [3602.02, 1400.00],
              'sols_murs' => [1636.20, 380.00]],
        5 => ['structure' => [12727.20, 3700.00], 'couverture' => [1818.18, 1100.00], 'escalier' => [2727.27, 1600.00],
              'platrerie_isolation' => [3791.60, 1500.00], 'electricite' => [2181.84, 560.00]],
        6 => ['structure' => [9545.45, 2800.00], 'platrerie_isolation' => [2843.70, 1100.00]],
    ];

    /** [chantier, tâche, valeur] (le format de la tâche décide du champ rempli) */
    private const AVANCEMENT = [
        [1, 'releve_cotes', true], [1, 'livraison_bois', '2026-03-03'], [1, 'nb_poteaux', 4], [1, 'poutres_posees', true],
        [1, 'surface_plancher', 32.0], [1, 'tremie_ouverte', true], [1, 'nb_velux', 2], [1, 'etancheite', true],
        [1, 'surface_isolee', 32.0], [1, 'pare_vapeur', true], [1, 'surface_cloisons', 30.5], [1, 'bandes_enduits', true],

        [2, 'releve_cotes', true], [2, 'livraison_bois', '2026-03-17'], [2, 'nb_poteaux', 3], [2, 'poutres_posees', true],
        [2, 'nb_velux', 1], [2, 'etancheite', true], [2, 'surface_isolee', 28.0], [2, 'pare_vapeur', true],
        [2, 'nb_prises', 6], [2, 'consuel', '2026-04-08 14:30'],

        [3, 'releve_cotes', true], [3, 'livraison_bois', '2026-10-13'], [3, 'nb_poteaux', 6], [3, 'poutres_posees', true],
        [3, 'surface_plancher', 45.0], [3, 'tremie_ouverte', true], [3, 'pose_escalier', '2026-11-30'],
        [3, 'modele_escalier', 'Escalier 1/4 tournant bois exotique avec contremarches'],
        [3, 'surface_isolee', 20.0], [3, 'pare_vapeur', false],

        [4, 'releve_cotes', true], [4, 'livraison_bois', '2026-09-22'], [4, 'nb_poteaux', 4], [4, 'poutres_posees', false],

        [6, 'releve_cotes', true], [6, 'livraison_bois', '2025-10-07'], [6, 'poutres_posees', true],
        [6, 'surface_isolee', 30.0], [6, 'pare_vapeur', true],
    ];

    /** [employé, chantier, poste, nombre d'heures] */
    private const HEURES = [
        [1, 1, 'structure', 42], [3, 1, 'structure', 38], [1, 1, 'plancher', 14], [5, 1, 'couverture', 10],
        [5, 1, 'platrerie_isolation', 21], [3, 1, 'platrerie_cloison', 24],
        [2, 2, 'structure', 40], [6, 2, 'structure', 36], [5, 2, 'couverture', 6], [3, 2, 'platrerie_isolation', 18],
        [1, 2, 'electricite', 12],
        [2, 3, 'structure', 48], [1, 3, 'structure', 44], [1, 3, 'plancher', 20], [2, 3, 'escalier', 8],
        [5, 3, 'platrerie_isolation', 10],
        [4, 4, 'structure', 30], [3, 4, 'structure', 26],
        [6, 6, 'structure', 40], [2, 6, 'structure', 35], [5, 6, 'platrerie_isolation', 19],
    ];

    /** [chantier, poste, prestataire, montant HT facturé par le prestataire] */
    private const PRESTATAIRES = [
        [1, 'platrerie_cloison',   3, 1450.00],
        [2, 'electricite',         1, 980.00],
        [3, 'plomberie',           2, 1320.00],
        [3, 'platrerie_cloison',   3, 1890.00],
        [5, 'electricite',         4, 1250.00],
        [6, 'platrerie_isolation', 7, 760.00],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::CHANTIERS as $cle => [$reference, $statut, $debut, $fin, $archive, $commentaire]) {
            $chantier = (new Chantier())
                ->setReference($reference)
                ->setStatut($this->getReference('statut_chantier_' . $statut, StatutChantier::class))
                ->setDateDemarrage(new \DateTime($debut))
                ->setDateFinPrevue(new \DateTime($fin))
                ->setArchive($archive)
                ->setCommentaire($commentaire);

            foreach (self::POSTES[$cle] as $poste => [$vendu, $fournitures]) {
                $chantierPoste = (new ChantierPoste())
                    ->setPoste($this->getReference('poste_' . $poste, Poste::class))
                    ->setMontantVenduHT($vendu)
                    ->setMontantFournituresHT($fournitures);
                $chantier->addChantierPoste($chantierPoste);
                $manager->persist($chantierPoste);
            }

            $manager->persist($chantier);
            $this->addReference('chantier_' . $cle, $chantier);
        }

        foreach (self::AVANCEMENT as [$chantier, $tache, $valeur]) {
            $chantierTache = (new ChantierTache())
                ->setChantier($this->getReference('chantier_' . $chantier, Chantier::class))
                ->setTache($this->getReference('tache_' . $tache, Tache::class));

            // le format de la tâche décide du champ à remplir
            match (TacheFixtures::TACHES[$tache][2]) {
                'booleen'    => $chantierTache->setValBoolean($valeur),
                'entier'     => $chantierTache->setValEntier($valeur),
                'decimal'    => $chantierTache->setValFloat($valeur),
                'texte'      => $chantierTache->setValTexte($valeur),
                'date'       => $chantierTache->setValDate(new \DateTime($valeur)),
                'date_heure' => $chantierTache->setValDateHeure(new \DateTime($valeur)),
            };

            $manager->persist($chantierTache);
        }

        foreach (self::HEURES as [$employe, $chantier, $poste, $heures]) {
            $inter = (new InterEmploye())
                ->setEmploye($this->getReference('employe_' . $employe, Employe::class))
                ->setChantier($this->getReference('chantier_' . $chantier, Chantier::class))
                ->setPoste($this->getReference('poste_' . $poste, Poste::class))
                ->setNbHeures($heures);

            $manager->persist($inter);
        }

        foreach (self::PRESTATAIRES as [$chantier, $poste, $prestataire, $montant]) {
            $inter = (new InterPrestataire())
                ->setChantier($this->getReference('chantier_' . $chantier, Chantier::class))
                ->setPoste($this->getReference('poste_' . $poste, Poste::class))
                ->setPrestataire($this->getReference('prestataire_' . $prestataire, Prestataire::class))
                ->setMontantHT($montant);

            $manager->persist($inter);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [StatutChantierFixtures::class, PosteFixtures::class, TacheFixtures::class, EmployeFixtures::class, PrestataireFixtures::class];
    }
}