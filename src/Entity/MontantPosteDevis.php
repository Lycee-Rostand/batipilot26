<?php

namespace App\Entity;

use App\Repository\MontantPosteDevisRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MontantPosteDevisRepository::class)]
class MontantPosteDevis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantCalculeHT = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $montantCalculeTTC = null;

    #[ORM\ManyToOne(inversedBy: 'montantPosteDevis')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Poste $poste = null;

    #[ORM\ManyToOne(inversedBy: 'montantPosteDevis')]
    #[ORM\JoinColumn(nullable: false)]
    private ?devis $devis = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMontantCalculeHT(): ?string
    {
        return $this->montantCalculeHT;
    }

    public function setMontantCalculeHT(string $montantCalculeHT): static
    {
        $this->montantCalculeHT = $montantCalculeHT;

        return $this;
    }

    public function getMontantCalculeTTC(): ?string
    {
        return $this->montantCalculeTTC;
    }

    public function setMontantCalculeTTC(string $montantCalculeTTC): static
    {
        $this->montantCalculeTTC = $montantCalculeTTC;

        return $this;
    }

    public function getPoste(): ?Poste
    {
        return $this->poste;
    }

    public function setPoste(?Poste $poste): static
    {
        $this->poste = $poste;

        return $this;
    }

    public function getDevis(): ?devis
    {
        return $this->devis;
    }

    public function setDevis(?devis $devis): static
    {
        $this->devis = $devis;

        return $this;
    }
}
