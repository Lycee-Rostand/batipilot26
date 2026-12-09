<?php

namespace App\DataFixtures;

use App\Entity\Devis;
use App\Entity\DevisDocument;
use App\Entity\EtatDevis;
use App\Entity\LigneDevisSupplementaire;
use App\Entity\Maison;
use App\Entity\TarifStructure;
use App\Entity\TypeDocument;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/** Devis fictifs avec leurs documents (données d'exemple). */
class DevisFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * clé => [maison, état, tranche de tarif structure (1 à 9, selon la surface de combles),
     *         date de RDV client, date de boruillon, date de signature (null si pas signé),
     *         montant de la prime (null si aucune), ligne supplémentaire, montant TTC]
     * La date de validité est calculée : boruillon + 1 mois.
     * Le TTC = structure (surface combles x prix m² de la tranche) + lignes de devis + ligne supplémentaire,
     * TVA 10 % (5,5 % pour l'isolation), prime non déduite.
     */
    private const DEVIS = [
        1  => [1,  'signe',      4, '2026-01-08', '2026-01-15', '2026-02-02', '900.00', 'deplacement', '22665.18'],
        2  => [2,  'signe',      3, '2026-01-28', '2026-02-03', '2026-02-20', null,     'deplacement', '15865.22'],
        3  => [3,  'signe',      6, '2026-03-02', '2026-03-10', '2026-03-30', '750.00', 'echafaud',    '33535.03'],
        4  => [5,  'signe',      5, '2026-04-01', '2026-04-07', '2026-04-25', '900.00', 'deplacement', '26864.93'],
        5  => [7,  'signe',      5, '2026-05-05', '2026-05-12', '2026-06-01', '500.00', 'deplacement', '24265.06'],
        6  => [4,  'en_attente', 3, '2026-09-10', '2026-09-15', null,         null,     'debarras',    '14435.19'],
        7  => [6,  'en_attente', 3, '2026-09-25', '2026-10-02', null,         '750.00', 'deplacement', '17365.24'],
        8  => [10, 'en_attente', 3, '2026-10-14', '2026-10-20', null,         null,     'deplacement', '16665.04'],
        9  => [8,  'brouillon',  3, '2026-11-03', '2026-11-05', null,         null,     'deplacement', '12665.19'],
        10 => [9,  'brouillon',  4, null,         '2026-11-18', null,         null,     'deplacement', '20990.20'],
    ];

    /** [devis, type de document, date d'enregistrement] */
    private const DOCUMENTS = [
        [1, 'carte_identite',    '2026-01-15'],
        [1, 'attestation_assur', '2026-02-02'],
        [2, 'carte_identite',    '2026-02-03'],
        [2, 'titre_propriete',   '2026-02-03'],
        [3, 'avis_imposition',   '2026-03-10'],
        [3, 'rib',               '2026-03-30'],
        [4, 'carte_identite',    '2026-04-07'],
        [5, 'justif_domicile',   '2026-05-12'],
        [5, 'rib',               '2026-06-01'],
        [6, 'permis_conduire',   '2026-09-15'],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::DEVIS as $cle => [$maison, $etat, $tranche, $rdv, $creation, $signature, $prime, $ligne, $ttc]) {
            $devis = (new Devis())
                ->setRefInterne(sprintf('DEV-2026-%03d', $cle))
                ->setMaison($this->getReference('maison_' . $maison, Maison::class))
                ->setEtatDevis($this->getReference('etat_devis_' . $etat, EtatDevis::class))
                ->setTarifStructure($this->getReference('tarif_structure_' . $tranche, TarifStructure::class))
                ->setDateRDVClient($rdv ? new \DateTime($rdv) : null)
                ->setDateCreation(new \DateTime($creation))
                ->setDateValidite((new \DateTime($creation))->modify('+1 months'))
                ->setDateSignature($signature ? new \DateTime($signature) : null)
                ->setMontantPrime($prime)
                ->setMontantTTC($ttc)
                ->setLigneDevisSupplementaire($this->getReference('ligne_devis_' . $ligne, LigneDevisSupplementaire::class))
                ->setArchive(0);

            $manager->persist($devis);
            $this->addReference('devis_' . $cle, $devis);
        }

        foreach (self::DOCUMENTS as [$devis, $type, $date]) {
            $document = (new DevisDocument())
                ->setDevis($this->getReference('devis_' . $devis, Devis::class))
                ->setTypeDocument($this->getReference('type_document_' . $type, TypeDocument::class))
                ->setDateEnregistrement(new \DateTime($date))
                ->setDateModification(new \DateTime($date));

            $manager->persist($document);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [MaisonFixtures::class, EtatDevisFixtures::class, TarifStructureFixtures::class, TypeDocumentFixtures::class,
            LigneDevisSupplementaireFixtures::class];
    }
}