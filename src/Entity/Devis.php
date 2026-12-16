<?php

namespace App\Entity;

use App\Repository\DevisRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DevisRepository::class)]
class Devis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateCreation = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $dateValidite = null;

    #[ORM\Column(length: 15)]
    private ?string $refInterne = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $dateSignature = null;

    /**
     * @var Collection<int, DevisDocument>
     */
    #[ORM\OneToMany(targetEntity: DevisDocument::class, mappedBy: 'Devis')]
    private Collection $devisDocuments;

    #[ORM\OneToMany(targetEntity: Facture::class, mappedBy: 'devis')]
    private Collection $factures;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $dateRDVClient = null;

    #[ORM\ManyToOne(inversedBy: 'devis')]
    #[ORM\JoinColumn(nullable: false)]
    private ?EtatDevis $etatDevis = null;

    #[ORM\ManyToOne(inversedBy: 'devis')]
    #[ORM\JoinColumn(nullable: true)]
    private ?TarifStructure $tarifStructure = null;

    #[ORM\ManyToOne(inversedBy: 'devis')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Maison $maison = null;

    /**
     * @var Collection<int, DevisModif>
     */
    #[ORM\OneToMany(targetEntity: DevisModif::class, mappedBy: 'devis')]
    #[ORM\OrderBy(['version' => 'ASC'])]
    private Collection $devisModifs;

    #[ORM\Column]
    private ?int $archive = null;

    #[ORM\ManyToOne(inversedBy: 'devis')]
    #[ORM\JoinColumn(nullable: true)]
    private ?LigneDevisSupplementaire $ligneDevisSupplementaire = null;

    /**
     * @var Collection<int, DevisPrestation>
     */
    #[ORM\OneToMany(targetEntity: DevisPrestation::class, mappedBy: 'Devis')]
    private Collection $devisPrestations;

    /**
     * @var Collection<int, LigneDevis>
     */
    #[ORM\OneToMany(targetEntity: LigneDevis::class, mappedBy: 'Devis')]
    private Collection $ligneDevis;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2, nullable: true)]
    private ?string $montantPrime = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2, nullable: true)]
    private ?string $montantTTC = null;

    #[ORM\ManyToOne(inversedBy: 'devis_id')]
    private ?Chantier $Chantier = null;

    public function __construct()
    {
        $this->devisDocuments = new ArrayCollection();
        $this->factures = new ArrayCollection();
        $this->devisPrestations = new ArrayCollection();
        $this->devisModifs = new ArrayCollection();
        $this->ligneDevis = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getDateCreation(): ?\DateTime
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTime $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

        return $this;
    }

    public function getDateValidite(): ?\DateTime
    {
        return $this->dateValidite;
    }

    public function setDateValidite(\DateTime $dateValidite): static
    {
        $this->dateValidite = $dateValidite;

        return $this;
    }

    public function getRefInterne(): ?string
    {
        return $this->refInterne;
    }

    public function setRefInterne(string $refInterne): static
    {
        $this->refInterne = $refInterne;

        return $this;
    }

    public function getDateSignature(): ?\DateTime
    {
        return $this->dateSignature;
    }

    public function setDateSignature(?\DateTime $dateSignature): static
    {
        $this->dateSignature = $dateSignature;

        return $this;
    }

    /**
     * @return Collection<int, DevisDocument>
     */
    public function getDevisDocuments(): Collection
    {
        return $this->devisDocuments;
    }

    public function addDevisDocument(DevisDocument $devisDocument): static
    {
        if (!$this->devisDocuments->contains($devisDocument)) {
            $this->devisDocuments->add($devisDocument);
            $devisDocument->setDevis($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, factures>
     */
    public function getFactures(): Collection
    {
        return $this->factures;
    }

    public function addFacture(Facture $factures): static
    {
        if (!$this->factures->contains($factures)) {
            $this->factures->add($factures);
            $factures->setDevis($this);
        }

        return $this;
    }

    public function removeFacture(Facture $factures): static
    {
        if ($this->factures->removeElement($factures)) {
            // set the owning side to null (unless already changed)
            if ($factures->getDevis() === $this) {
                $factures->setDevis(null);
            }
        }

        return $this;
    }

    public function removeDevisDocument(DevisDocument $devisDocument): static
    {
        if ($this->devisDocuments->removeElement($devisDocument)) {
            // set the owning side to null (unless already changed)
            if ($devisDocument->getDevis() === $this) {
                $devisDocument->setDevis(null);
            }
        }

        return $this;
    }

    public function getDateRDVClient(): ?\DateTime
    {
        return $this->dateRDVClient;
    }

    public function setDateRDVClient(?\DateTime $dateRDVClient): static
    {
        $this->dateRDVClient = $dateRDVClient;

        return $this;
    }

    public function getEtatDevis(): ?EtatDevis
    {
        return $this->etatDevis;
    }

    public function setEtatDevis(?EtatDevis $etatDevis): static
    {
        $this->etatDevis = $etatDevis;

        return $this;
    }

    public function getTarifStructure(): ?TarifStructure
    {
        return $this->tarifStructure;
    }

    public function setTarifStructure(?TarifStructure $tarifStructure): static
    {
        $this->tarifStructure = $tarifStructure;

        return $this;
    }

    public function getMaison(): ?Maison
    {
        return $this->maison;
    }

    public function setMaison(?Maison $maison): static
    {
        $this->maison = $maison;

        return $this;
    }

    public function getLigneDevisSupplementaire(): ?LigneDevisSupplementaire
    {
        return $this->ligneDevisSupplementaire;
    }

    public function setLigneDevisSupplementaire(?LigneDevisSupplementaire $ligneDevisSupplementaire): static
    {
        $this->ligneDevisSupplementaire = $ligneDevisSupplementaire;
        return $this;
    }

    /**
     * @return Collection<int, DevisModif>
     */
    public function getDevisModifs(): Collection
    {
        return $this->devisModifs;
    }

    public function addDevisModif(DevisModif $devisModif): static
    {
        if (!$this->devisModifs->contains($devisModif)) {
            $this->devisModifs->add($devisModif);
            $devisModif->setDevis($this);
        }

        return $this;
    }

    public function removeDevisModif(DevisModif $devisModif): static
    {
        if ($this->devisModifs->removeElement($devisModif)) {
            // set the owning side to null (unless already changed)
            if ($devisModif->getDevis() === $this) {
                $devisModif->setDevis(null);
            }
        }

        return $this;
    }

    public function getArchive(): ?int
    {
        return $this->archive;
    }

    public function setArchive(int $archive): static
    {
        $this->archive = $archive;

        return $this;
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
            $devisPrestation->setDevis($this);
        }

        return $this;
    }

    public function removeDevisPrestation(DevisPrestation $devisPrestation): static
    {
        if ($this->devisPrestations->removeElement($devisPrestation)) {
            // set the owning side to null (unless already changed)
            if ($devisPrestation->getDevis() === $this) {
                $devisPrestation->setDevis(null);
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
            $ligneDevi->setDevis($this);
        }

        return $this;
    }

    public function removeLigneDevi(LigneDevis $ligneDevi): static
    {
        if ($this->ligneDevis->removeElement($ligneDevi)) {
            // set the owning side to null (unless already changed)
            if ($ligneDevi->getDevis() === $this) {
                $ligneDevi->setDevis(null);
            }
        }

        return $this;
    }

    public function getMontantPrime(): ?string
    {
        return $this->montantPrime;
    }

    public function setMontantPrime(?string $montantPrime): static
    {
        $this->montantPrime = $montantPrime;

        return $this;
    }

    public function getMontantTTC(): ?string
    {
        return $this->montantTTC;
    }

    public function setMontantTTC(string $montantTTC): static
    {
        $this->montantTTC = $montantTTC;

        return $this;
    }
    public function getLastVersion(): int {
        if ($this->devisModifs->isEmpty()) {
            return 0;
        }

        return $this->devisModifs->last()->getVersion();
    }

    public function getChantier(): ?Chantier
    {
        return $this->Chantier;
    }

    public function setChantier(?Chantier $Chantier): static
    {
        $this->Chantier = $Chantier;

        return $this;
    }
}
