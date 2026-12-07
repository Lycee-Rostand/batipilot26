<?php

namespace App\Service;

use App\Entity\Client;
use App\Entity\Devis;
use App\Entity\DevisPrestation;
use App\Entity\Maison;
use App\Entity\Poste;
use App\Form\ClientType;
use App\Form\Data\PosteStepData;
use App\Form\DevisPosteType;
use App\Form\MaisonType;
use App\Repository\ClientRepository;
use App\Repository\PosteRepository;
use App\Repository\PrestationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class WizardStepService
{
    public function __construct(
        public readonly FormFactoryInterface $formFactory,
        public readonly PosteRepository $posteRepository,
        public readonly RequestStack $requestStack,
        public readonly PrestationRepository $prestationRepository,
        public readonly ClientRepository $clientRepository,
        public readonly EntityManagerInterface $em,
    ){}

    private function sessionKey(object $entity): string
    {
        return sprintf('wizard_devis_%d_client_id', $entity->getId() ?? 0);
    }

    public function resolve(object $entity, int $step, int $totalStep, array $formOptions = []): array
    {// Étapes classiques (ex: 1 = Client, 2 = Maison)
        $postes = $this->posteRepository->findAll();

        if ($step === 1) {
            $maison = $entity->getMaison();
            if (!$maison) {
                $maison = new Maison();
                $entity->setMaison($maison);
                $this->em->persist($maison);

                $client = $entity->getMaison()->getClient();
                if (!$client) {
                    $client = new Client();
                    $entity->getMaison()->setClient($client);
                    $this->em->persist($client);
                }
            }

            $client = $entity->getMaison()->getClient();

            return [
                'type' => 'classic',
                'form' => $this->formFactory->create(ClientType::class, $client, $formOptions),
                'meta' => [
                    'titre' => 'Informations client',
                    'sousTitre' => 'Renseignez les coordonnées du ou des clients.',
                    'subCard' => true,
                    'subCardTitre' => 'Personne 1',
                ],
                'steps' => $this->buildSteps($postes)
            ];
        }

        if ($step === 2) {
            $maison = $entity->getMaison();

            return [
                'type' => 'classic',
                'form' => $this->formFactory->create(MaisonType::class, $maison, $formOptions),
                'meta' => [
                    'titre' => 'Caractéristiques de la maison',
                    'sousTitre' => 'Renseignez les informations générales du bâtiment.',
                    'subCard' => false,
                    'subCardTitre' => null,
                ],
                'steps' => $this->buildSteps($postes)
            ];
        }

        if ($step === $totalStep) {
            return [
                'type' => 'final',
                'form' => null,
                'meta' => [
                    'titre' => 'Récapitulatif du devis',
                    'sousTitre' => 'Montants calculés par poste, sans TVA ni TTC.',
                    'subCard' => false,
                    'subCardTitre' => null,
                ],
                'steps' => $this->buildSteps($postes)
            ];
        }

        $poste = $this->findPosteForStep($step);

        $lignesDuPoste = $this->getOrInitLignesForPoste($entity, $poste);
        $posteData = new PosteStepData($lignesDuPoste);

        return [
            'type' => 'poste',
            'form' => $this->formFactory->create(DevisPosteType::class, $posteData, $formOptions),
            'meta' => [
                'titre' => $poste->getLibelle(),
                'sousTitre' => 'Cochez les prestations à retenir, puis ajustez les quantités et les prix unitaires.',
                'subCard' => false,
                'subCardTitre' => null,
                'poste' => $poste,
            ],
            'steps' => $this->buildSteps($postes)
        ];
    }

    private function findPosteForStep(int $step): ?Poste
    {
        return $this->posteRepository->findOneBy(['ordre' => $step - 2]);
    }

    /**
     * @param list<Poste> $postes
     * @return list<array{step: int, label: string}>
     */
    public function buildSteps(array $postes = []): array
    {
        $steps = [
            ['step' => 1, 'label' => 'Client'],
            ['step' => 2, 'label' => 'Maison'],
        ];

        $stepNumber = 3;
        foreach ($postes as $poste) {
            $steps[] = [
                'step' => $stepNumber,
                // Adaptez getNom() selon la propriété de PosteTemp (ex. getLibelle() ou getNomPoste())
                'label' => $poste->getLibelle() ?? sprintf('Étape %d', $stepNumber),
            ];
            $stepNumber++;
        }

        // Étape finale (ex. étape 12)
        $steps[] = [
            'step' => $stepNumber,
            'label' => 'Récapitulatif',
        ];

        return $steps;
    }

    /**
     * @return DevisPrestation[]
     */
    private function getOrInitLignesForPoste(object $entity, object $poste): array
    {
        $prestations = $this->prestationRepository->findBy(['poste' => $poste], ['ordre' => 'ASC']);
        $existantes = [];

        foreach ($entity->getDevisPrestations() as $ligne) {
            $prestation = $ligne->getPrestation();
            if ($prestation !== null && $prestation->getPoste() === $poste && $prestation->getId() !== null) {
                $existantes[$prestation->getId()] = $ligne;
            }
        }

        $resultat = [];
        foreach ($prestations as $prestation) {
            if (isset($existantes[$prestation->getId()])) {
                $resultat[] = $existantes[$prestation->getId()];
            } else {
                $nouvelle = (new DevisPrestation())
                    ->setDevis($entity)
                    ->setPrestation($prestation)
                    ->setQuantite(1)
                    ->setMontantHT($prestation->getMontantUnitaire());

                $resultat[] = $nouvelle;
            }
        }

        return $resultat;
    }

    public function syncLignesPoste(Devis $devis, FormInterface $form): void
    {
        if (!$form->has('lignes')) {
            return;
        }

        foreach ($form->get('lignes') as $ligneForm) {
            $estSelectionne = (bool) $ligneForm->get('selectionne')->getData();

            /** @var DevisPrestation|null $ligne */
            $ligne = $ligneForm->getData();
            if (!$ligne) {
                continue;
            }

            if ($estSelectionne) {
                if (!$devis->getDevisPrestations()->contains($ligne)) {
                    $devis->addDevisPrestation($ligne);
                }
                $this->em->persist($ligne);
            } elseif ($ligne->getId() !== null) {
                $devis->removeDevisPrestation($ligne);
                $this->em->remove($ligne);
            }
        }
    }
}
