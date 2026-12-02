<?php

namespace App\DataFixtures;

use App\Entity\EtatDevis;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/** Statuts des devis */
class EtatDevisFixtures extends Fixture implements FixtureGroupInterface
{
    /** clé de référence => nom */
    private const VALEURS = [
        'brouillon'  => 'Brouillon',
        'en_attente' => 'En attente',
        'signe'      => 'Signé',
    ];

    public static function getGroups(): array
    {
        return ['reference'];
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::VALEURS as $cle => $nom) {
            $objet = (new EtatDevis())
                ->setNom($nom)
                ->setArchive(0);

            $manager->persist($objet);
            $this->addReference('etat_devis_' . $cle, $objet);
        }

        $manager->flush();
    }
}
