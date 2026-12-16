<?php

namespace App\DataFixtures;

use App\Entity\Devis;
use App\Entity\DevisPrestation;
use App\Entity\Prestation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Contenu des devis : prestations du catalogue + quantité (données d'exemple).
 * Le montant HT de la ligne = quantité x prix unitaire de la prestation.
 */
class DevisPrestationFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        foreach (LigneDevisFixtures::LIGNES as $devis => $prestations) {
            foreach ($prestations as $code => $quantite) {
                $prestation = $this->getReference('prestation_' . $code, Prestation::class);

                $ligne = (new DevisPrestation())
                    ->setDevis($this->getReference('devis_' . $devis, Devis::class))
                    ->setPrestation($prestation)
                    ->setQuantite($quantite)
                    ->setMontantHT(round($quantite * (float) $prestation->getMontantUnitaire(), 2));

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
