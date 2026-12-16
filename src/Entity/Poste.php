<?php

namespace App\Entity;

use App\Repository\PosteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PosteRepository::class)]
class Poste
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $libelle = null;

    #[ORM\Column(nullable: true)]
    private ?int $ordre = null;

    /**
     * @var Collection<int, Tache>
     */
    #[ORM\OneToMany(targetEntity: Tache::class, mappedBy: 'PosteId')]
    private Collection $taches;

    /**
     * @var Collection<int, VisibilitePoste>
     */
    #[ORM\OneToMany(targetEntity: VisibilitePoste::class, mappedBy: 'poste')]
    private Collection $visibilitePostes;

    /**
     * @var Collection<int, ChantierPoste>
     */
    #[ORM\OneToMany(targetEntity: ChantierPoste::class, mappedBy: 'poste')]
    private Collection $chantierPostes;

    #[ORM\ManyToOne(inversedBy: 'poste')]
    private ?LigneDevisSupplementaire $ligneDevisSupplementaire = null;

    /**
     * @var Collection<int, InterPrestataire>
     */
    #[ORM\OneToMany(targetEntity: InterPrestataire::class, mappedBy: 'poste')]
    private Collection $interPrestataires;

    /**
     * @var Collection<int, Prestataire>
     */
    #[ORM\OneToMany(targetEntity: Prestataire::class, mappedBy: 'poste')]
    private Collection $Prestataires;

    public function __construct()
    {
        $this->taches = new ArrayCollection();
        $this->visibilitePostes = new ArrayCollection();
        $this->chantierPostes = new ArrayCollection();
        $this->interPrestataires = new ArrayCollection();
        $this->Prestataires = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getOrdre(): ?int
    {
        return $this->ordre;
    }

    public function setOrdre(?int $ordre): static
    {
        $this->ordre = $ordre;

        return $this;
    }

    /**
     * @return Collection<int, Tache>
     */
    public function getTaches(): Collection
    {
        return $this->taches;
    }

    public function addTach(Tache $tach): static
    {
        if (!$this->taches->contains($tach)) {
            $this->taches->add($tach);
            $tach->setPosteId($this);
        }

        return $this;
    }

    public function removeTach(Tache $tach): static
    {
        if ($this->taches->removeElement($tach)) {
            // set the owning side to null (unless already changed)
            if ($tach->getPosteId() === $this) {
                $tach->setPosteId(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, VisibilitePoste>
     */
    public function getVisibilitePostes(): Collection
    {
        return $this->visibilitePostes;
    }

    public function addVisibilitePoste(VisibilitePoste $visibilitePoste): static
    {
        if (!$this->visibilitePostes->contains($visibilitePoste)) {
            $this->visibilitePostes->add($visibilitePoste);
            $visibilitePoste->setPoste($this);
        }

        return $this;
    }

    public function removeVisibilitePoste(VisibilitePoste $visibilitePoste): static
    {
        if ($this->visibilitePostes->removeElement($visibilitePoste)) {
            // set the owning side to null (unless already changed)
            if ($visibilitePoste->getPoste() === $this) {
                $visibilitePoste->setPoste(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ChantierPoste>
     */
    public function getChantierPostes(): Collection
    {
        return $this->chantierPostes;
    }

    public function addChantierPoste(ChantierPoste $chantierPoste): static
    {
        if (!$this->chantierPostes->contains($chantierPoste)) {
            $this->chantierPostes->add($chantierPoste);
            $chantierPoste->setPoste($this);
        }

        return $this;
    }

    public function removeChantierPoste(ChantierPoste $chantierPoste): static
    {
        if ($this->chantierPostes->removeElement($chantierPoste)) {
            // set the owning side to null (unless already changed)
            if ($chantierPoste->getPoste() === $this) {
                $chantierPoste->setPoste(null);
            }
        }

        return $this;
    }

    public function isVisible(string $code): bool
    {
        $normalizedCode = strtoupper(trim($code));
        if ($normalizedCode === '') {
            return false;
        }

        foreach ($this->visibilitePostes as $visibilitePoste) {
            $visibilite = $visibilitePoste->getVisibilite();
            if ($visibilite === null) {
                continue;
            }

            if (
                strtoupper(trim((string) $visibilite->getCode())) === $normalizedCode
                && (int) $visibilitePoste->getArchive() === 0
            ) {
                return true;
            }
        }

        return false;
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
     * @return Collection<int, InterPrestataire>
     */
    public function getInterPrestataires(): Collection
    {
        return $this->interPrestataires;
    }

    public function addInterPrestataire(InterPrestataire $interPrestataire): static
    {
        if (!$this->interPrestataires->contains($interPrestataire)) {
            $this->interPrestataires->add($interPrestataire);
            $interPrestataire->setPoste($this);
        }

        return $this;
    }

    public function removeInterPrestataire(InterPrestataire $interPrestataire): static
    {
        if ($this->interPrestataires->removeElement($interPrestataire)) {
            // set the owning side to null (unless already changed)
            if ($interPrestataire->getPoste() === $this) {
                $interPrestataire->setPoste(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Prestataire>
     */
    public function getPrestataires(): Collection
    {
        return $this->Prestataires;
    }

    public function addPrestataire(Prestataire $Prestataire): static
    {
        if (!$this->Prestataires->contains($Prestataire)) {
            $this->Prestataires->add($Prestataire);
            $Prestataire->setPoste($this);
        }

        return $this;
    }

    public function removePrestataire(Prestataire $Prestataire): static
    {
        if ($this->Prestataires->removeElement($interPrestataire)) {
            // set the owning side to null (unless already changed)
            if ($Prestataire->getPoste() === $this) {
                $Prestataire->setPoste(null);
            }
        }

        return $this;
    }

    public function getLogo(): ?string
    {
        return $this->logo;
    }

    public function setLogo(?string $logo): static
    {
        $this->logo = $logo;

        return $this;
    }
}
