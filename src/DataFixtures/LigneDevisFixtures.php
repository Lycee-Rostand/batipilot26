<?php

namespace App\DataFixtures;

use App\Entity\Devis;
use App\Entity\LigneDevis;
use App\Entity\Prestation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Lignes de devis (entité LigneDevis) : même contenu que DevisPrestationFixtures.
 * Le montant HT de la ligne = quantité x prix unitaire (arrondi à l'euro : la colonne est un entier).
 */
class LigneDevisFixtures extends Fixture implements DependentFixtureInterface
{
    /** devis => [code prestation => quantité] */
    public const LIGNES = [
        1  => ['PL19' => 32, 'COUV2' => 2, 'VEL1' => 2, 'ISO4' => 32, 'CLO1' => 20],
        2  => ['COUV2' => 1, 'VEL2' => 1, 'ISO2' => 28, 'EL06' => 6, 'EL04' => 2],
        3  => ['PL19' => 45, 'PL11' => 1, 'ESC3' => 1, 'ISO3' => 45, 'CLO1' => 30, 'PLB01' => 1, 'PLB04' => 1],
        4  => ['PL19' => 38, 'ISO4' => 38, 'PEINT 01' => 40, 'SOL08' => 38],
        5  => ['COUV2' => 2, 'VEL4' => 2, 'ESC1' => 1, 'ISO4' => 40, 'EL06' => 8, 'EL01' => 1],
        6  => ['PL19' => 22, 'VEL2' => 1, 'ISO2' => 22],
        7  => ['ISO4' => 30, 'CLO1' => 18, 'CLO10' => 2],
        8  => ['PL19' => 30, 'ISO18' => 30],
        9  => ['ISO4' => 25],
        10 => ['PL19' => 35, 'ESC21' => 1, 'ISO3' => 35],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::LIGNES as $devis => $prestations) {
            foreach ($prestations as $code => $quantite) {
                $prestation = $this->getReference('prestation_' . $code, Prestation::class);

                $ligne = (new LigneDevis())
                    ->setDevis($this->getReference('devis_' . $devis, Devis::class))
                    ->setPrestation($prestation)
                    ->setQuantite($quantite)
                    ->setMontantHT((int) round($quantite * (float) $prestation->getMontantUnitaire()));

                $manager->persist($ligne);
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [DevisFixtures::class, PrestationFixtures::class];
    }
}
