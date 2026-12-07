<?php

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class BpWizardStepper
{
    public array $steps = [];
    public array $completedSteps = [];

    public int $currentStep = 1;
    public int $totalSteps = 1;
    public ?int $entityId = null;
    public string $routeName = '';

    public function getResolvedSteps(): array
    {
        if ($this->steps !== []) {
            return $this->steps;
        }

        $generated = [];
        for ($i = 1; $i <= $this->totalSteps; $i++) {
            $generated[] = [
                'step' => $i,
                'label' => sprintf('Étape %d', $i),
            ];
        }

        return $generated;
    }

    public function isCompleted(int $step): bool
    {
        return in_array($step, $this->completedSteps, true);
    }

    public function getStepRouteParams(int $step): array
    {
        return [
            'id' => $this->entityId,
            'step' => $step,
        ];
    }
}
