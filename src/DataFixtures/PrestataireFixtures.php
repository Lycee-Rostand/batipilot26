<?php

namespace App\DataFixtures;

use App\Entity\Poste;
use App\Entity\Prestataire;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/** Prestataires (artisans sous-traitants) fictifs, rattachés au poste qu'ils prennent en charge. */
class PrestataireFixtures extends Fixture implements DependentFixtureInterface
{
    /** clé => [nom, prénom, poste (null si polyvalent), archivé (0/1)] */
    private const PRESTATAIRES = [
        1 => ['Lemoine', 'Pascal',    'electricite',       0],
        2 => ['Henry',   'Stéphane',  'plomberie',         0],
        3 => ['Marie',   'Julien',    'platrerie_cloison', 0],
        4 => ['Duval',   'Sébastien', 'electricite',       0],
        5 => ['Collet',  'Franck',    'sols_murs',         0],
        6 => ['Perrin',  'Olivier',   'couverture',        1],
        7 => ['Gautier', 'Marc',      null,                0],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::PRESTATAIRES as $cle => [$nom, $prenom, $poste, $archive]) {
            $prestataire = (new Prestataire())
                ->setNom($nom)
                ->setPrenom($prenom)
                ->setPoste($poste ? $this->getReference('poste_' . $poste, Poste::class) : null)
                ->setArchive($archive);

            $manager->persist($prestataire);
            $this->addReference('prestataire_' . $cle, $prestataire);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [PosteFixtures::class];
    }
}