<?php

namespace App\DataFixtures;

use App\Entity\Poste;
use App\Entity\Tache;
use App\Entity\TacheFormat;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/** Étapes (tâches) de chaque poste, avec le format de la valeur à saisir sur le chantier. */
class TacheFixtures extends Fixture implements DependentFixtureInterface
{
    /** clé => [poste, libellé, format] */
    public const TACHES = [
        'releve_cotes'      => ['structure',           'Relevé des cotes effectué',              'booleen'],
        'livraison_bois'    => ['structure',           'Date de livraison du bois',              'date'],
        'nb_poteaux'        => ['structure',           'Nombre de poteaux posés',                'entier'],
        'poutres_posees'    => ['structure',           'Poutres posées',                         'booleen'],
        'surface_plancher'  => ['plancher',            'Surface de plancher posée (m²)',         'decimal'],
        'tremie_ouverte'    => ['plancher',            'Trémie d\'escalier ouverte',             'booleen'],
        'nb_velux'          => ['couverture',          'Nombre de Velux posés',                  'entier'],
        'etancheite'        => ['couverture',          'Étanchéité vérifiée',                    'booleen'],
        'pose_escalier'     => ['escalier',            'Date de pose de l\'escalier',            'date'],
        'modele_escalier'   => ['escalier',            'Modèle d\'escalier posé',                'texte'],
        'surface_isolee'    => ['platrerie_isolation', 'Surface isolée (m²)',                    'decimal'],
        'pare_vapeur'       => ['platrerie_isolation', 'Pare-vapeur posé',                       'booleen'],
        'surface_cloisons'  => ['platrerie_cloison',   'Surface de cloisons (m²)',               'decimal'],
        'bandes_enduits'    => ['platrerie_cloison',   'Bandes et enduits terminés',             'booleen'],
        'peinture'          => ['sols_murs',           'Peinture terminée',                      'booleen'],
        'nb_prises'         => ['electricite',         'Nombre de prises posées',                'entier'],
        'consuel'           => ['electricite',         'Passage du Consuel',                     'date_heure'],
        'raccordement_eu'   => ['plomberie',           'Raccordement des eaux usées fait',       'booleen'],
        'remarque_plomb'    => ['plomberie',           'Remarque plomberie',                     'texte'],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::TACHES as $cle => [$poste, $libelle, $format]) {
            $tache = (new Tache())
                ->setLibelle($libelle)
                ->setPosteId($this->getReference('poste_' . $poste, Poste::class))
                ->setTacheFormat($this->getReference('tache_format_' . $format, TacheFormat::class))
                ->setArchive(0);

            $manager->persist($tache);
            $this->addReference('tache_' . $cle, $tache);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [PosteFixtures::class, TacheFormatFixtures::class];
    }
}
