<?php

namespace App\Form\Data;

use App\Entity\DevisPrestation;

final class PosteStepData
{
    /**
     * @param DevisPrestation[] $lignes
     */
    public function __construct(
        public array $lignes = [],
    ) {}
}
