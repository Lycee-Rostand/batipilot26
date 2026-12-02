<?php

namespace App\DataFixtures;

use App\Entity\Client;
use App\Entity\Maison;
use App\Entity\TypeCharpente;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/** Maisons fictives (données d'exemple). */
class MaisonFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * clé => [client (null = sans client), rue, ville, code postal, année de construction, type de charpente,
     *         section cadastrale, superficie section (m²), maison Phénix, distance dépôt (km), temps trajet (min),
     *         surface habitable (m²), surface combles créée (m²), remarques]
     */
    private const MAISONS = [
        1  => [1,    '12 rue des Lilas',             'Caen',                  '14000', 1975, 'fermette',       'AB 0123', 450,  false, 8,   15, 95,  32, 'Accès aux combles par une trappe dans le couloir'],
        2  => [2,    '5 allée des Tilleuls',         'Bayeux',                '14400', 1982, 'fermette',       'ZC 0045', 620,  false, 30,  35, 110, 28, 'Velux souhaités côté jardin'],
        3  => [3,    '27 avenue du Général Leclerc', 'Lisieux',               '14100', 1968, 'traditionnelle', 'AK 0210', 380,  false, 50,  50, 120, 45, 'Charpente traditionnelle en bon état'],
        4  => [3,    '3 impasse du Moulin',          'Pont-l\'Évêque',        '14130', 1990, 'fermette',       'B 0567',  900,  false, 55,  55, 85,  22, 'Résidence secondaire, prévenir avant passage'],
        5  => [4,    '18 rue de la Mer',             'Ouistreham',            '14150', 1979, 'metallique',     'AC 0333', 500,  true,  15,  20, 90,  38, 'Maison Phénix, fermettes métalliques'],
        6  => [5,    '9 rue Saint-Martin',           'Vire Normandie',        '14500', 1985, 'fermette',       'AL 0098', 700,  false, 60,  55, 100, 30, 'Combles encombrés, prévoir un débarras'],
        7  => [6,    '44 route de Caen',             'Falaise',               '14700', 1972, 'metallique',     'ZD 0012', 1200, true,  35,  35, 105, 40, 'Maison Phénix, isolation existante à reprendre'],
        8  => [7,    '2 place de la République',     'Caen',                  '14000', 1995, 'fermette',       'CX 0456', null, false, 3,   10, 75,  25, 'Stationnement difficile, prévoir une autorisation'],
        9  => [8,    '15 chemin des Prés',           'Cherbourg-en-Cotentin', '50100', 1980, 'traditionnelle', 'AE 0789', 550,  false, 120, 90, 115, 35, 'Escalier à créer dans le séjour'],
        10 => [null, '7 rue du Port',                'Courseulles-sur-Mer',   '14470', 1988, 'fermette',       'AH 0221', 480,  false, 20,  25, 95,  30, 'Prospect : pas encore de client rattaché'],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::MAISONS as $cle => [$client, $rue, $ville, $copos, $annee, $charpente, $section, $superficie,
                                           $phenix, $distance, $trajet, $habitable, $combles, $remarques]) {
            $maison = (new Maison())
                ->setClient($client ? $this->getReference('client_' . $client, Client::class) : null)
                ->setRue($rue)
                ->setVille($ville)
                ->setCopos($copos)
                ->setAnneeConstruction(new \DateTime($annee . '-01-01'))
                ->setTypeCharpente($this->getReference('type_charpente_' . $charpente, TypeCharpente::class))
                ->setSectionCadastrale($section)
                ->setSuperficieSectionCadastrale($superficie)
                ->setMaisonPhenix($phenix)
                ->setDistanceDepot($distance)
                ->setTempsTrajet($trajet)
                ->setSurfaceHabitable($habitable)
                ->setSurfaceComblesCree($combles)
                ->setRemarques($remarques);

            $manager->persist($maison);
            $this->addReference('maison_' . $cle, $maison);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [ClientFixtures::class, TypeCharpenteFixtures::class];
    }
}
