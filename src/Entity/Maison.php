<?php

namespace App\Entity;

use App\Repository\MaisonRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: MaisonRepository::class)]
class Maison
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La rue est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'La rue ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $rue = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La ville est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'La ville ne peut pas dépasser {{ limit }} caractères.')]
    #[Assert\Regex( 
        pattern: '/^[\p{L}\s\'-]+$/u', 
        message: 'La ville ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.'
    )]
    private ?string $ville = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le type de charpente est obligatoire.')]
    private ?TypeCharpente $typeCharpente = null;

    #[ORM\Column(length: 5)]
    #[Assert\NotBlank(message: 'Le code postal est obligatoire.')]
    #[Assert\Regex(pattern: '/^\d{5}$/', message: 'Le code postal doit contenir 5 chiffres.')]
    private ?string $copos = null;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotBlank(message: "L'année de construction est obligatoire.")]
    #[Assert\GreaterThanOrEqual(
        value: 1850,
        message: "L'année de construction ne peut pas être en dessous de l'an 1850."
    )]
    private ?int $anneeConstruction = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La section cadastrale est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'La section cadastrale ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $sectionCadastrale = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'La superficie de la section cadastrale ne peut pas être négative.')]
    #[Assert\LessThanOrEqual(
        value: 10000,
        message: 'La superficie de la section cadastrale ne peut pas dépasser {{ compared_value }}.'
    )]
    private ?int $superficieSectionCadastrale = null;

    #[ORM\Column(nullable: true)]
    private ?bool $maisonPhenix = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'La distance au dépôt est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'La distance au dépôt ne peut pas être négative.')]
    #[Assert\LessThanOrEqual(value: 500, message: 'La distance au dépôt ne peut pas dépasser {{ compared_value }} km.')]
    private ?int $distanceDepot = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le temps de trajet ne peut pas être négatif.')]
    #[Assert\LessThanOrEqual(value: 240, message: 'Le temps de trajet ne peut pas dépasser {{ compared_value }} minutes.')]
    private ?int $tempsTrajet = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'La surface habitable est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'La surface habitable ne peut pas être négative.')]
    #[Assert\LessThanOrEqual(value: 500, message: 'La surface habitable ne peut pas dépasser {{ compared_value }} m².')]
    private ?int $surfaceHabitable = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'La surface des combles créée est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'La surface des combles ne peut pas être négative.')]
    #[Assert\LessThanOrEqual(value: 500, message: 'La surface des combles ne peut pas dépasser {{ compared_value }} m².')]
    private ?int $surfaceComblesCree = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Les remarques sont obligatoires.')]
    #[Assert\Length(max: 255, maxMessage: 'Les remarques ne peuvent pas dépasser {{ limit }} caractères.')]
    private ?string $remarques = null;

    #[ORM\ManyToOne(inversedBy: 'maisons')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Client $client = null;

    /**
     * @var Collection<int, Devis>
     */
    #[ORM\OneToMany(targetEntity: Devis::class, mappedBy: 'maison')]
    private Collection $devis;

    public function __construct()
    {
        $this->devis = new ArrayCollection();
    }


    #[Assert\Callback]
    public function validateAnneeConstruction(ExecutionContextInterface $context): void
    {
        if ($this->anneeConstruction === null) {
            return;
        }

        if ($this->anneeConstruction > (int) date('Y')) {
            $context->buildViolation("L'année ne peut pas être une année future.")
                ->atPath('anneeConstruction')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRue(): ?string
    {
        return $this->rue;
    }

    public function setRue(?string $rue): static
    {
        $this->rue = $rue;
        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;
        return $this;
    }

    public function getTypeCharpente(): ?TypeCharpente
    {
        return $this->typeCharpente;
    }

    public function setTypeCharpente(?TypeCharpente $typeCharpente): static
    {
        $this->typeCharpente = $typeCharpente;
        return $this;
    }

    public function getCopos(): ?string
    {
        return $this->copos;
    }

    public function setCopos(?string $copos): static
    {
        $this->copos = $copos;
        return $this;
    }

    public function getAnneeConstruction(): ?int
    {
        return $this->anneeConstruction;
    }

    public function setAnneeConstruction(?int $anneeConstruction): static
    {
        $this->anneeConstruction = $anneeConstruction;
        return $this;
    }

    public function getSectionCadastrale(): ?string
    {
        return $this->sectionCadastrale;
    }

    public function setSectionCadastrale(?string $sectionCadastrale): static
    {
        $this->sectionCadastrale = $sectionCadastrale;
        return $this;
    }

    public function getSuperficieSectionCadastrale(): ?int
    {
        return $this->superficieSectionCadastrale;
    }

    public function setSuperficieSectionCadastrale(?int $superficieSectionCadastrale): static
    {
        $this->superficieSectionCadastrale = $superficieSectionCadastrale;
        return $this;
    }

    public function isMaisonPhenix(): ?bool
    {
        return $this->maisonPhenix;
    }

    public function setMaisonPhenix(?bool $maisonPhenix): static
    {
        $this->maisonPhenix = $maisonPhenix;
        return $this;
    }

    public function getDistanceDepot(): ?int
    {
        return $this->distanceDepot;
    }

    public function setDistanceDepot(?int $distanceDepot): static
    {
        $this->distanceDepot = $distanceDepot;
        return $this;
    }

    public function getTempsTrajet(): ?int
    {
        return $this->tempsTrajet;
    }

    public function setTempsTrajet(?int $tempsTrajet): static
    {
        $this->tempsTrajet = $tempsTrajet;
        return $this;
    }

    public function getSurfaceHabitable(): ?int
    {
        return $this->surfaceHabitable;
    }

    public function setSurfaceHabitable(?int $surfaceHabitable): static
    {
        $this->surfaceHabitable = $surfaceHabitable;
        return $this;
    }

    public function getSurfaceComblesCree(): ?int
    {
        return $this->surfaceComblesCree;
    }

    public function setSurfaceComblesCree(?int $surfaceComblesCree): static
    {
        $this->surfaceComblesCree = $surfaceComblesCree;
        return $this;
    }

    public function getRemarques(): ?string
    {
        return $this->remarques;
    }

    public function setRemarques(?string $remarques): static
    {
        $this->remarques = $remarques;
        return $this;
    }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(?Client $client): static
    {
        $this->client = $client;
        return $this;
    }

    /**
     * @return Collection<int, Devis>
     */
    public function getDevis(): Collection
    {
        return $this->devis;
    }

    public function addDevi(Devis $devi): static
    {
        if (!$this->devis->contains($devi)) {
            $this->devis->add($devi);
            $devi->setMaison($this);
        }

        return $this;
    }

    public function removeDevi(Devis $devi): static
    {
        if ($this->devis->removeElement($devi)) {
            if ($devi->getMaison() === $this) {
                $devi->setMaison(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SectionPanne>
     */
    public function getSectionPanne(): Collection
    {
        return $this->sectionPanne;
    }

    public function addSectionPanne(SectionPanne $sectionPanne): static
    {
        if (!$this->sectionPanne->contains($sectionPanne)) {
            $this->sectionPanne->add($sectionPanne);
            $sectionPanne->setMaison($this);
        }

        return $this;
    }

    public function removeSectionPanne(SectionPanne $sectionPanne): static
    {
        if ($this->sectionPanne->removeElement($sectionPanne)) {
            // set the owning side to null (unless already changed)
            if ($sectionPanne->getMaison() === $this) {
                $sectionPanne->setMaison(null);
            }
        }

        return $this;
    }
}
