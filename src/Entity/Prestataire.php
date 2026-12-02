<?php

namespace App\Entity;

use App\Repository\PrestataireRepository;
use BcMath\Number;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PrestataireRepository::class)]
class Prestataire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $nom = null;

    #[ORM\Column(length: 50)]
    private ?string $prenom = null;

    #[ORM\ManyToOne(inversedBy: 'prestataires')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Poste $poste = null;

    #[ORM\Column]
    private ?int $Archive = 0;

    /**
     * @var Collection<int, InterPrestataire>
     */
    #[ORM\OneToMany(targetEntity: InterPrestataire::class, mappedBy: 'prestataire')]
    private Collection $interPrestataires;

    public function __construct()
    {
        $this->interPrestataires = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(Number $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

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

    public function getArchive(): ?int
    {
        return $this->Archive;
    }

    public function setArchive(int $Archive): static
    {
        $this->Archive = $Archive;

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
            $interPrestataire->setPrestataire($this);
        }

        return $this;
    }

    public function removeInterPrestataire(InterPrestataire $interPrestataire): static
    {
        if ($this->interPrestataires->removeElement($interPrestataire)) {
            // set the owning side to null (unless already changed)
            if ($interPrestataire->getPrestataire() === $this) {
                $interPrestataire->setPrestataire(null);
            }
        }

        return $this;
    }
}
