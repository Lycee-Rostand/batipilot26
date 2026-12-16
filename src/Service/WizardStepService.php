<?php

namespace App\Service;

use App\Entity\Client;
use App\Entity\Devis;
use App\Entity\DevisPrestation;
use App\Entity\Maison;
use App\Entity\Poste;
use App\Form\ClientType;
use App\Form\Data\PosteStepData;
use App\Form\Data\RecapTotauxData;
use App\Form\DevisPosteType;
use App\Form\FormPosteType;
use App\Form\MaisonType;
use App\Form\RecapDevisType;
use App\Form\RecapTotauxHTType;
use App\Repository\ClientRepository;
use App\Repository\MontantPosteDevisRepository;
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
        public readonly MontantPosteDevisRepository $montantPosteDevisRepository,
    ){}

    public function resolve(object $entity, int $currentStep, int $totalStep, array $formOptions = [], bool $forChantier = false): array
    {
        $steps = $this->buildSteps($forChantier);

        foreach ($steps as $step) {
            if ($step['num'] !== $currentStep) {
                continue;
            }

            if ($step['type'] === 'classic' && $step['label'] === 'Maison') {
                $maison = $entity->getMaison();
                if ($maison === null) {
                    $maison = new Maison();
                    $entity->setMaison($maison);
                    $this->em->persist($maison);
                }

                return [
                    'stepType' => $step['type'],
                    'form' => $this->formFactory->create(MaisonType::class, $maison, $formOptions),
                    'meta' => [
                        'titre' => 'Caractéristiques de la maison',
                        'sousTitre' => 'Renseignez les informations générales du bâtiment.',
                        'subCard' => false,
                        'subCardTitre' => null,
                    ],
                    'steps' => $steps,
                    'currentStep' => $step,
                ];
            }

            if ($step['type'] === 'classic' && $step['label'] === 'Client') {
                $maison = $entity->getMaison();
                if ($maison === null) {
                    $maison = new Maison();
                    $this->em->persist($maison);
                    $entity->setMaison($maison);
                    $this->em->persist($entity);
                }

                $client = $maison->getClient();
                if ($client === null) {
                    $client = new Client();
                    $this->em->persist($client);
                    $maison->setClient($client);
                    $this->em->persist($maison);
                    $entity->getMaison()->setClient($client);
                    $this->em->persist($entity);
                }

                return [
                    'stepType' => $step['type'],
                    'form' => $this->formFactory->create(ClientType::class, $client, $formOptions),
                    'meta' => [
                        'titre' => 'Informations client',
                        'sousTitre' => 'Renseignez les coordonnées du ou des clients.',
                        'subCard' => true,
                        'subCardTitre' => 'Personne 1',
                    ],
                    'steps' => $steps,
                    'currentStep' => $step,
                ];
            }

            if ($step['type'] === 'final') {
                $montants = $this->montantPosteDevisRepository->findBy(['devis' => $entity]);
                $recapData = new RecapTotauxData($montants);

                return [
                    'stepType' => $step['type'],
                    'form' => $this->formFactory->create(RecapTotauxHTType::class, $recapData, $formOptions),
                    'meta' => [
                        'titre' => 'Récapitulatif',
                        'sousTitre' => 'Vérifiez les informations avant validation.',
                        'subCard' => false,
                        'subCardTitre' => null,
                    ],
                    'steps' => $steps,
                    'currentStep' => $step,
                ];
            }

            if ($step['type'] === 'poste' && isset($step['poste'])) {
                $lignesDuPoste = $this->getOrInitLignesForPoste($entity, $step['poste']);
                $posteData = new PosteStepData($lignesDuPoste);

                return [
                    'stepType' => $step['type'],
                    'form' => $this->formFactory->create(FormPosteType::class, $posteData, $formOptions),
                    'meta' => [
                        'titre' => $step['label'],
                        'sousTitre' => 'Cochez les prestations à retenir, puis ajustez les quantités et les prix unitaires.',
                        'subCard' => false,
                        'subCardTitre' => null,
                        'poste' => $step['poste'],
                    ],
                    'steps' => $steps,
                    'currentStep' => $step,
                ];
            }
        }

        return [];
    }

    /**
     * @return list<array{num: int, label: string, type: string, poste?: Poste}>
     */
    public function buildSteps(bool $forChantier = false): array
    {
        $steps = [];

        if ($forChantier) {
            $postes = $this->posteRepository->findNonArchivedPostesByVisibiltyCode('CHA');
            if (empty($postes)) {
                throw new \LogicException('Aucun poste trouvé');
            }
            $stepNumber = 1;
        } else {
            $postes = $this->posteRepository->findNonArchivedPostesByVisibiltyCode('DEV');
            if (empty($postes)) {
                throw new \LogicException('Aucun poste trouvé');
            }
            $steps[] = [
                'num' => 1,
                'label' => 'Maison',
                'type' => 'classic',
            ];
            $steps[] = [
                'num' => 2,
                'label' => 'Client',
                'type' => 'classic',
            ];
            $stepNumber = 3;
        }

        foreach ($postes as $poste) {
            $steps[] = [
                'num' => $stepNumber,
                'label' => $poste->getLibelle() ?? sprintf('Étape %d', $stepNumber),
                'type' => 'poste',
                'poste' => $poste,
            ];
            $stepNumber++;
        }

        $steps[] = [
            'num' => $stepNumber,
            'label' => 'Récapitulatif',
            'type' => 'final',
        ];

        return $steps;
    }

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
