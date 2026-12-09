<?php

namespace App\Service;

use App\Entity\Chantier;
use App\Entity\Poste;
use App\Entity\StatutChantier;
use App\Repository\PosteRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class ChantierWizardService
{
    public const BASE_STEPS_BEFORE_POSTES = 2;
    private const SESSION_KEY = 'batipilot_chantier_new_wizard';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly PosteRepository $posteRepository
    ) {}

    /**
     * Retourne les postes actifs visibles sur le suivi de chantier ('CHA'), triés par ordre.
     *
     * @return list<Poste>
     */
    public function getPostesChantier(): array
    {
        if (method_exists($this->posteRepository, 'findActifsByVisibiliteCode')) {
            /** @var list<Poste> $postes */
            $postes = $this->posteRepository->findActifsByVisibiliteCode('CHA');

            return $postes;
        }

        $qb = $this->posteRepository->createQueryBuilder('p')
            ->innerJoin('p.visibilitePostes', 'vp')
            ->innerJoin('vp.visibilite', 'v')
            ->andWhere('v.code = :code')
            ->andWhere('vp.archive = 0 OR vp.archive IS NULL')
            ->setParameter('code', 'CHA')
            ->orderBy('vp.ordre', 'ASC')
            ->addOrderBy('p.ordre', 'ASC')
            ->addOrderBy('p.id', 'ASC');

        /** @var list<Poste> $postes */
        return $qb->getQuery()->getResult();
    }

    public function getTotalSteps(): int
    {
        return self::BASE_STEPS_BEFORE_POSTES + count($this->getPostesChantier()) + 1;
    }

    public function getCurrentStep(int $requestedStep): int
    {
        return max(1, min($this->getTotalSteps(), $requestedStep));
    }

    public function getPosteForStep(int $step): ?Poste
    {
        $postes = $this->getPostesChantier();
        $index = $step - self::BASE_STEPS_BEFORE_POSTES - 1;

        if ($index < 0 || $index >= count($postes)) {
            return null;
        }

        return $postes[$index];
    }

    /**
     * @return list<array{step: int, label: string, type: string, poste: ?Poste}>
     */
    public function getSteps(): array
    {
        $total = $this->getTotalSteps();
        $steps = [
            ['step' => 1, 'label' => 'Informations générales', 'type' => 'general', 'poste' => null],
            ['step' => 2, 'label' => 'Planification & statut', 'type' => 'planning', 'poste' => null],
        ];

        foreach ($this->getPostesChantier() as $idx => $poste) {
            $stepNum = self::BASE_STEPS_BEFORE_POSTES + $idx + 1;
            $steps[] = [
                'step' => $stepNum,
                'label' => $poste->getLibelle() ?? sprintf('Poste %d', $idx + 1),
                'type' => 'poste',
                'poste' => $poste,
            ];
        }

        $steps[] = [
            'step' => $total,
            'label' => 'Récapitulatif',
            'type' => 'summary',
            'poste' => null,
        ];

        return $steps;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $session = $this->getSession();
        $data = $session?->get(self::SESSION_KEY, []);

        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $patch
     */
    public function mergeData(array $patch): void
    {
        $session = $this->getSession();
        if ($session === null) {
            return;
        }

        $session->set(self::SESSION_KEY, array_merge($this->getData(), $patch));
    }

    /**
     * @param array<string, mixed> $postePayload
     */
    public function setPosteData(int $posteId, array $postePayload): void
    {
        $data = $this->getData();
        $postesData = is_array($data['postes'] ?? null) ? $data['postes'] : [];
        $postesData[(string) $posteId] = $postePayload;

        $this->mergeData(['postes' => $postesData]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getPosteData(int $posteId): array
    {
        $data = $this->getData();
        $postesData = is_array($data['postes'] ?? null) ? $data['postes'] : [];
        $item = $postesData[(string) $posteId] ?? [];

        return is_array($item) ? $item : [];
    }

    public function hydrateChantier(Chantier $chantier): Chantier
    {
        $data = $this->getData();

        if (isset($data['reference']) && is_string($data['reference']) && $data['reference'] !== '') {
            $chantier->setReference($data['reference']);
        }

        if (array_key_exists('commentaire', $data)) {
            $chantier->setCommentaire(
                is_string($data['commentaire']) && $data['commentaire'] !== ''
                    ? $data['commentaire']
                    : null
            );
        }

        if (!empty($data['dateDemarrage']) && is_string($data['dateDemarrage'])) {
            $dt = \DateTime::createFromFormat('Y-m-d', $data['dateDemarrage']);
            if ($dt !== false) {
                $dt->setTime(0, 0, 0);
                $chantier->setDateDemarrage($dt);
            }
        }

        if (!empty($data['dateFinPrevue']) && is_string($data['dateFinPrevue'])) {
            $dt = \DateTime::createFromFormat('Y-m-d', $data['dateFinPrevue']);
            if ($dt !== false) {
                $dt->setTime(0, 0, 0);
                $chantier->setDateFinPrevue($dt);
            }
        }

        return $chantier;
    }

    /**
     * @return array<string, mixed>
     */
    public function extractFromChantier(Chantier $chantier): array
    {
        return [
            'reference' => (string) ($chantier->getReference() ?? ''),
            'commentaire' => $chantier->getCommentaire(),
            'dateDemarrage' => $chantier->getDateDemarrage()?->format('Y-m-d'),
            'dateFinPrevue' => $chantier->getDateFinPrevue()?->format('Y-m-d'),
            'statutId' => $chantier->getStatut()?->getId(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validateStep(Chantier $chantier, ?int $step = null): array
    {
        $errors = [];

        if ($step === null || $step === 1) {
            $ref = trim((string) ($chantier->getReference() ?? ''));
            if ($ref === '') {
                $errors['reference'] = 'La référence du chantier est obligatoire.';
            } elseif (mb_strlen($ref) > 50) {
                $errors['reference'] = 'La référence ne doit pas dépasser 50 caractères.';
            }
        }

        if ($step === null || $step === 2) {
            if (!$chantier->getStatut() instanceof StatutChantier) {
                $errors['statut'] = 'Le statut du chantier est obligatoire.';
            }

            $start = $chantier->getDateDemarrage();
            $end = $chantier->getDateFinPrevue();

            if (!$start instanceof \DateTimeInterface) {
                $errors['dateDemarrage'] = 'La date de démarrage est obligatoire.';
            }

            if (!$end instanceof \DateTimeInterface) {
                $errors['dateFinPrevue'] = 'La date de fin prévue est obligatoire.';
            }

            if ($start instanceof \DateTimeInterface && $end instanceof \DateTimeInterface && $end < $start) {
                $errors['dateFinPrevue'] = 'La date de fin prévue doit être supérieure ou égale à la date de démarrage.';
            }
        }

        return $errors;
    }

    public function canReachStep(Chantier $chantier, int $targetStep): bool
    {
        $target = $this->getCurrentStep($targetStep);

        for ($s = 1; $s < $target; $s++) {
            if ($this->validateStep($chantier, $s) !== []) {
                return false;
            }
        }

        return true;
    }

    public function clear(): void
    {
        $this->getSession()?->remove(self::SESSION_KEY);
    }

    private function getSession(): ?SessionInterface
    {
        $request = $this->requestStack->getCurrentRequest();

        return $request?->hasSession() ? $request->getSession() : null;
    }
}