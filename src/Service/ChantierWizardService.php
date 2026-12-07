<?php

namespace App\Service;

use App\Entity\Chantier;
use App\Entity\StatutChantier;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class ChantierWizardService
{
    public const TOTAL_STEPS = 3;
    private const SESSION_KEY = 'batipilot_chantier_new_wizard';

    public function __construct(
        private readonly RequestStack $requestStack
    ) {}

    public function getCurrentStep(int $requestedStep): int
    {
        return max(1, min(self::TOTAL_STEPS, $requestedStep));
    }

    /**
     * @return list<array{step: int, label: string}>
     */
    public function getSteps(): array
    {
        return [
            ['step' => 1, 'label' => 'Informations générales'],
            ['step' => 2, 'label' => 'Planification & statut'],
            ['step' => 3, 'label' => 'Récapitulatif'],
        ];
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

        $current = $this->getData();
        $session->set(self::SESSION_KEY, array_merge($current, $patch));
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