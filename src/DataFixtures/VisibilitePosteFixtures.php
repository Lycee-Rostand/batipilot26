<?php

namespace App\DataFixtures;

use App\Entity\Poste;
use App\Entity\Visibilite;
use App\Entity\VisibilitePoste;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/** Où chaque poste est affiché (devis, suivi de chantier, saisie des heures) et dans quel ordre. */
class VisibilitePosteFixtures extends Fixture implements DependentFixtureInterface
{
    /** code visibilité => postes affichés (l'ordre du tableau = l'ordre d'affichage) */
    private const VISIBILITES_POSTES = [
        'DEV' => ['structure', 'plancher', 'couverture', 'escalier', 'platrerie_isolation', 'platrerie_cloison', 'sols_murs', 'electricite', 'plomberie'],
        'CHA' => ['structure', 'plancher', 'couverture', 'escalier', 'platrerie_isolation', 'platrerie_cloison', 'sols_murs'],
        'HEU' => ['structure', 'plancher', 'couverture', 'escalier', 'platrerie_isolation', 'platrerie_cloison'],
    ];

    /** Postes archivés pour une visibilité donnée (pour avoir des données dans les archives). */
    private const ARCHIVES = [
        'CHA' => ['electricite', 'plomberie'],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::VISIBILITES_POSTES as $code => $postes) {
            $visibilite = $this->getReference('visibilite_' . $code, Visibilite::class);

            $ordre = 1;
            foreach ($postes as $poste) {
                $manager->persist($this->creer($poste, $visibilite, $ordre++, 0));
            }
            foreach (self::ARCHIVES[$code] ?? [] as $poste) {
                $manager->persist($this->creer($poste, $visibilite, null, 1));
            }
        }

        $manager->flush();
    }

    private function creer(string $poste, Visibilite $visibilite, ?int $ordre, int $archive): VisibilitePoste
    {
        return (new VisibilitePoste())
            ->setPoste($this->getReference('poste_' . $poste, Poste::class))
            ->setVisibilite($visibilite)
            ->setOrdre($ordre)
            ->setArchive($archive);
    }

    public function getDependencies(): array
    {
        return [PosteFixtures::class, VisibiliteFixtures::class];
    }
}
