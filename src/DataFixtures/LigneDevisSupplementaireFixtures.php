<?php

namespace App\DataFixtures;

use App\Entity\LigneDevisSupplementaire;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/** Lignes ajoutées à la main sur un devis, hors catalogue (données d'exemple). */
class LigneDevisSupplementaireFixtures extends Fixture
{
    /** clé => [description, montant HT, montant TVA, ordre] */
    private const LIGNES = [
        'deplacement' => ['Frais de déplacement et installation de chantier', '150.00', '15.00', 1],
        'debarras'    => ['Débarras et évacuation des encombrants des combles', '350.00', '35.00', 2],
        'echafaud'    => ['Location d\'un échafaudage (2 semaines)', '600.00', '60.00', 3],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::LIGNES as $cle => [$description, $montant, $montantTva, $ordre]) {
            $ligne = (new LigneDevisSupplementaire())
                ->setDescription($description)
                ->setMontant($montant)
                ->setMontantTva($montantTva)
                ->setOrdre($ordre);

            $manager->persist($ligne);
            $this->addReference('ligne_devis_' . $cle, $ligne);
        }

        $manager->flush();
    }
}
