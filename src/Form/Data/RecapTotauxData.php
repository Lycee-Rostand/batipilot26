<?php

namespace App\Form\Data;

use App\Entity\MontantPosteDevis;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final class RecapTotauxData
{
    /** @var Collection<int, MontantPosteDevis> */
    public Collection $montants;

    /**
     * @param iterable<MontantPosteDevis> $montants
     */
    public function __construct(iterable $montants = [])
    {
        $this->montants = new ArrayCollection(
            $montants instanceof \Traversable ? iterator_to_array($montants) : (array) $montants
        );
    }

    public function getTotalGeneralHT(): string
    {
        $total = 0.0;
        foreach ($this->montants as $item) {
            $total += (float) ($item->getMontantCalculeHT() ?? 0);
        }

        return number_format($total, 2, '.', '');
    }
}
