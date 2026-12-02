<?php

namespace App\Entity;

use App\Repository\EmployeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmployeRepository::class)]
class Employe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    #[ORM\Column]
    private ?float $coutHrHT = null;

    #[ORM\Column]
    private ?int $archive = null;

    #[ORM\ManyToOne(inversedBy: 'employes')]
    #[ORM\JoinColumn(nullable: true)]
    private ?TypeCharpente $type_charpente = null;

    /**
     * @var Collection<int, InterEmploye>
     */
    #[ORM\OneToMany(targetEntity: InterEmploye::class, mappedBy: 'employe')]
    private Collection $interEmployes;

    public function __construct()
    {
        $this->interEmployes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getCoutHrHT(): ?float
    {
        return $this->coutHrHT;
    }

    public function setCoutHrHT(float $coutHrHT): static
    {
        $this->coutHrHT = $coutHrHT;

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

    public function getTypeCharpente(): ?TypeCharpente
    {
        return $this->type_charpente;
    }

    public function setTypeCharpente(?TypeCharpente $type_charpente): static
    {
        $this->type_charpente = $type_charpente;

        return $this;
    }

    /**
     * @return Collection<int, InterEmploye>
     */
    public function getInterEmployes(): Collection
    {
        return $this->interEmployes;
    }

    public function addInterEmploye(InterEmploye $interEmploye): static
    {
        if (!$this->interEmployes->contains($interEmploye)) {
            $this->interEmployes->add($interEmploye);
            $interEmploye->setEmploye($this);
        }

        return $this;
    }

    public function removeInterEmploye(InterEmploye $interEmploye): static
    {
        if ($this->interEmployes->removeElement($interEmploye)) {
            // set the owning side to null (unless already changed)
            if ($interEmploye->getEmploye() === $this) {
                $interEmploye->setEmploye(null);
            }
        }

        return $this;
    }
}
