<?php

namespace App\DataFixtures;

use App\Entity\Civilite;
use App\Entity\Client;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/** Clients fictifs (données d'exemple). */
class ClientFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * clé => [civilité, nom, prénom, date de naissance, lieu de naissance, téléphone, mail,
     *         civilité 2, nom 2, prénom 2]  (les 3 derniers = second signataire, null si seul)
     */
    private const CLIENTS = [
        1 => ['m',   'Lefèvre',  'Julien',  '1978-04-12', 'Caen',                  '0612345678', 'julien.lefevre@example.fr',  'mme', 'Lefèvre',  'Claire'],
        2 => ['mme', 'Martin',   'Sophie',  '1985-09-03', 'Bayeux',                '0623456789', 'sophie.martin@example.fr',   null,  null,       null],
        3 => ['m',   'Dubois',   'Thomas',  '1969-01-22', 'Lisieux',               '0634567890', 'thomas.dubois@example.fr',   'mme', 'Dubois',   'Nathalie'],
        4 => ['m',   'Moreau',   'Karim',   '1990-06-30', 'Rouen',                 '0745678901', 'karim.moreau@example.fr',    null,  null,       null],
        5 => ['mme', 'Laurent',  'Émilie',  '1982-11-15', 'Vire',                  '0656789012', 'emilie.laurent@example.fr',  null,  null,       null],
        6 => ['m',   'Girard',   'Patrick', '1958-03-08', 'Falaise',               '0231678901', 'patrick.girard@example.fr',  'mme', 'Girard',   'Monique'],
        7 => ['mme', 'Roux',     'Camille', '1993-07-19', 'Caen',                  '0778901234', 'camille.roux@example.fr',    null,  null,       null],
        8 => ['m',   'Fontaine', 'Hugo',    '1987-02-25', 'Cherbourg-en-Cotentin', '0689012345', 'hugo.fontaine@example.fr',   'mme', 'Fontaine', 'Léa'],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::CLIENTS as $cle => [$civ, $nom, $prenom, $naissance, $lieu, $tel, $mail, $civ2, $nom2, $prenom2]) {
            $client = (new Client())
                ->setCivilite1($this->getReference('civilite_' . $civ, Civilite::class))
                ->setNom1($nom)
                ->setPrenom1($prenom)
                ->setDateNaissance1(new \DateTime($naissance))
                ->setLieuNaissance1($lieu)
                ->setTelephone1($tel)
                ->setMail1($mail)
                ->setCivilite2($civ2 ? $this->getReference('civilite_' . $civ2, Civilite::class) : null)
                ->setNom2($nom2)
                ->setPrenom2($prenom2);

            $manager->persist($client);
            $this->addReference('client_' . $cle, $client);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [CiviliteFixtures::class];
    }
}
