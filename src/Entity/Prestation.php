<?php

namespace App\Entity;

use App\Repository\PrestationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PrestationRepository::class)]
class Prestation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $ordre = 0;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 30)]
    private ?string $code = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $description = null;

    // Facultatif : certaines lignes du catalogue n'ont pas de prix (en-têtes "comprenant :", CH...)
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    private ?string $montantUnitaire = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $dateDebutValidite = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Assert\GreaterThanOrEqual(propertyPath: 'dateDebutValidite', message: 'La date de fin doit être après la date de début.')]
    private ?\DateTimeInterface $dateFinValidite = null;

    #[ORM\Column]
    private bool $archive = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Poste $poste = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Tva $tva = null;

    // cif11 : Prestation 0,1 — Unite 0,n (facultatif : toutes les prestations n'ont pas d'unité)
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Unite $unite = null;

    /**
     * @var Collection<int, DevisPrestation>
     */
    #[ORM\OneToMany(targetEntity: DevisPrestation::class, mappedBy: 'prestation')]
    private Collection $devisPrestations;

    /**
     * @var Collection<int, LigneDevis>
     */
    #[ORM\OneToMany(targetEntity: LigneDevis::class, mappedBy: 'Prestation')]
    private Collection $ligneDevis;

    public function __construct()
    {
        $this->devisPrestations = new ArrayCollection();
        $this->ligneDevis = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrdre(): ?int
    {
        return $this->ordre;
    }

    public function setOrdre(int $ordre): static
    {
        $this->ordre = $ordre;
        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getMontantUnitaire(): ?string
    {
        return $this->montantUnitaire;
    }

    public function setMontantUnitaire(?string $montantUnitaire): static
    {
        $this->montantUnitaire = $montantUnitaire;
        return $this;
    }

    public function getDateDebutValidite(): ?\DateTimeInterface
    {
        return $this->dateDebutValidite;
    }

    public function setDateDebutValidite(\DateTimeInterface $dateDebutValidite): static
    {
        $this->dateDebutValidite = $dateDebutValidite;
        return $this;
    }

    public function getDateFinValidite(): ?\DateTimeInterface
    {
        return $this->dateFinValidite;
    }

    public function setDateFinValidite(?\DateTimeInterface $dateFinValidite): static
    {
        $this->dateFinValidite = $dateFinValidite;
        return $this;
    }

    public function isArchive(): bool
    {
        return $this->archive;
    }

    public function setArchive(bool $archive): static
    {
        $this->archive = $archive;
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

    public function getTva(): ?Tva
    {
        return $this->tva;
    }

    public function setTva(?Tva $tva): static
    {
        $this->tva = $tva;
        return $this;
    }

    public function getUnite(): ?Unite
    {
        return $this->unite;
    }

    public function setUnite(?Unite $unite): static
    {
        $this->unite = $unite;
        return $this;
    }

    /** Vrai si le tarif est utilisable à la date donnée (non archivé + dans la période de validité). */
    public function estValideAu(\DateTimeInterface $date): bool
    {
        return !$this->archive
            && $this->dateDebutValidite <= $date
            && ($this->dateFinValidite === null || $this->dateFinValidite >= $date);
    }

    public function __toString(): string
    {
        return $this->code . ' - ' . mb_strimwidth($this->description ?? '', 0, 60, '…');
    }

    /**
     * @return Collection<int, DevisPrestation>
     */
    public function getDevisPrestations(): Collection
    {
        return $this->devisPrestations;
    }

    public function addDevisPrestation(DevisPrestation $devisPrestation): static
    {
        if (!$this->devisPrestations->contains($devisPrestation)) {
            $this->devisPrestations->add($devisPrestation);
            $devisPrestation->setPrestation($this);
        }

        return $this;
    }

    public function removeDevisPrestation(DevisPrestation $devisPrestation): static
    {
        if ($this->devisPrestations->removeElement($devisPrestation)) {
            // set the owning side to null (unless already changed)
            if ($devisPrestation->getPrestation() === $this) {
                $devisPrestation->setPrestation(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, LigneDevis>
     */
    public function getLigneDevis(): Collection
    {
        return $this->ligneDevis;
    }

    public function addLigneDevi(LigneDevis $ligneDevi): static
    {
        if (!$this->ligneDevis->contains($ligneDevi)) {
            $this->ligneDevis->add($ligneDevi);
            $ligneDevi->setPrestation($this);
        }

        return $this;
    }

    public function removeLigneDevi(LigneDevis $ligneDevi): static
    {
        if ($this->ligneDevis->removeElement($ligneDevi)) {
            // set the owning side to null (unless already changed)
            if ($ligneDevi->getPrestation() === $this) {
                $ligneDevi->setPrestation(null);
            }
        }

        return $this;
    }
}