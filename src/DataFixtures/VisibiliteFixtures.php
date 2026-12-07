<?php

namespace App\DataFixtures;

use App\Entity\Visibilite;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/** Endroits de l'application où un poste peut être affiché (code sur 3 lettres). */
class VisibiliteFixtures extends Fixture
{
    /** code => libellé */
    public const VISIBILITES = [
        'DEV' => 'Devis',
        'CHA' => 'Suivi de chantier',
        'HEU' => 'Saisie des heures',
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::VISIBILITES as $code => $libelle) {
            $visibilite = (new Visibilite())
                ->setCode($code)
                ->setLibelle($libelle);

            $manager->persist($visibilite);
            $this->addReference('visibilite_' . $code, $visibilite);
        }

        $manager->flush();
    }
}
