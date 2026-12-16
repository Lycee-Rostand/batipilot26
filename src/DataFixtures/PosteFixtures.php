<?php

namespace App\DataFixtures;

use App\Entity\Poste;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class PosteFixtures extends Fixture implements FixtureGroupInterface
{
    /** clé de référence => libellé (l'ordre du tableau = l'ordre d'affichage) */
    private const POSTES = [
        'structure'           => 'Structure',
        'plancher'            => 'Plancher',
        'couverture'          => 'Couverture',
        'escalier'            => 'Escalier',
        'platrerie_isolation' => 'Plâtrerie - Isolation',
        'platrerie_cloison'   => 'Plâtrerie - Cloison',
        'sols_murs'           => 'Sols et murs',
        'electricite'         => 'Électricité',
        'plomberie'           => 'Plomberie',
    ];

    public static function getGroups(): array
    {
        return ['reference'];
    }

    public function load(ObjectManager $manager): void
    {
        $ordre = 1;
        foreach (self::POSTES as $cle => $libelle) {
            $poste = (new Poste())
                ->setLibelle($libelle)
                ->setOrdre($ordre++);

            $manager->persist($poste);
            $this->addReference('poste_' . $cle, $poste);
        }

        $manager->flush();
    }
}
