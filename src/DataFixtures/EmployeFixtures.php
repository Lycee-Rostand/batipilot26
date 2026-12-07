<?php

namespace App\DataFixtures;

use App\Entity\Employe;
use App\Entity\TypeCharpente;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/** Employés fictifs (données d'exemple). */
class EmployeFixtures extends Fixture implements DependentFixtureInterface
{
    /** clé => [nom, prénom, coût horaire HT (€), type de charpente, archivé (0/1)] */
    private const EMPLOYES = [
        1 => ['Bernard',   'Lucas',   38.50, 'fermette',       0],
        2 => ['Petit',     'Antoine', 35.00, 'traditionnelle', 0],
        3 => ['Leroy',     'Mathis',  32.00, 'fermette',       0],
        4 => ['Garnier',   'Kévin',   40.00, 'metallique',     0],
        5 => ['Chevalier', 'Nicolas', 30.00, 'fermette',       0],
        6 => ['Morel',     'Damien',  36.00, 'traditionnelle', 1],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::EMPLOYES as $cle => [$nom, $prenom, $cout, $charpente, $archive]) {
            $employe = (new Employe())
                ->setNom($nom)
                ->setPrenom($prenom)
                ->setCoutHrHT($cout)
                ->setTypeCharpente($this->getReference('type_charpente_' . $charpente, TypeCharpente::class))
                ->setArchive($archive);

            $manager->persist($employe);
            $this->addReference('employe_' . $cle, $employe);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [TypeCharpenteFixtures::class];
    }
}
