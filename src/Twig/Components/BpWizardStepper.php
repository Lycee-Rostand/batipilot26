<?php

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class BpWizardStepper
{
    public array $steps = [];

    public array $currentStep;
    public int $totalSteps;
    public ?int $entityId = null;
    public string $routeName = '';

    public function getStepRouteParams(int $step): array
    {
        return [
            'id' => $this->entityId,
            'step' => $step,
        ];
    }
}
