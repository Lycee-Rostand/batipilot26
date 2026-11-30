<?php

namespace App\Entity;

use App\Repository\ClientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert; // https://wiki.sio.bts/doku.php?id=form  méthode du wiki 

#[ORM\Entity(repositoryClass: ClientRepository::class)]
class Client
{
    
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;



    #[ORM\Column(name: 'nom1', length: 50)]
    //https://symfony.com/doc/current/reference/constraints/NotBlank.html
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')] 
    //https://symfony.com/doc/current/reference/constraints/Regex.html 
    #[Assert\Regex( 
        pattern: '/^[\p{L}\s\'-]+$/u', 
        message: 'Le nom ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.'
    )]
    private ?string $nom = null;



    #[ORM\Column(name: 'prenom1', length: 50)]
    //https://symfony.com/doc/current/reference/constraints/NotBlank.html
    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')] 
    //https://symfony.com/doc/current/reference/constraints/Regex.html 
    #[Assert\Regex(
        pattern: '/^[\p{L}\s\'-]+$/u',
        message: 'Le prénom ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.'
    )]
    private ?string $prenom = null;


    
    #[ORM\Column(name: 'lieuNaissance1', length: 150)]
    //https://symfony.com/doc/current/reference/constraints/NotBlank.html
    #[Assert\NotBlank(message: 'Le lieu de naissance est obligatoire.')] 
    //https://symfony.com/doc/current/reference/constraints/Regex.html 
    #[Assert\Regex(
        pattern: '/^[\p{L}\s\'-]+$/u',
        message: 'Le lieu de naissance ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.'
    )]
    private ?string $lieu_naissance = null;



    #[ORM\Column(length: 50)]
    //https://symfony.com/doc/current/reference/constraints/NotBlank.html
    #[Assert\NotBlank(message: 'Le numero de téléphone est obligatoire.')] 
    //https://symfony.com/doc/current/reference/constraints/Length.html
    #[Assert\Length(
        min: 10,
        max: 10,
        minMessage: 'Le numéro de téléphone doit contenir exactement 10 chiffres.',
        maxMessage: 'Le numéro de téléphone doit contenir exactement 10 chiffres.',
    )]

    //https://symfony.com/doc/current/reference/constraints/Regex.html 
    #[Assert\Regex(
        pattern: '/^[0-9]+$/',
        message: 'Le numéro de téléphone ne doit contenir que des chiffres.'
    )]
    private ?string $telephone1 = null;


    #[ORM\Column(length: 50)]
    //https://symfony.com/doc/current/reference/constraints/NotBlank.html
    #[Assert\NotBlank(message: 'Le mail est obligatoire.')]
    //https://symfony.com/doc/current/reference/constraints/Email.html
    #[Assert\Email(
        message: 'L\'adresse e-mail "{{ value }}" n\'est pas valide.'
    )]
    private ?string $mail1 = null;



    #[ORM\Column(length: 50, nullable: true)]
    //symfony.com/doc/current/reference/constraints/Regex.html 
    #[Assert\Regex(
        pattern: '/^[\p{L}\s\'-]+$/u',
        message: 'Le nom 2 ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.'
    )]
    private ?string $nom2 = null;




    #[ORM\Column(length: 50, nullable: true)]
    //symfony.com/doc/current/reference/constraints/Regex.html 
    #[Assert\Regex(
        pattern: '/^[\p{L}\s\'-]+$/u',
        message: 'Le prénom 2 ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.'
    )]
    private ?string $prenom2 = null;


    #[ORM\Column(type: Types::DATE_MUTABLE)]
    //https://symfony.com/doc/current/reference/constraints/NotBlank.html
    #[Assert\NotBlank(message: 'La date est obligatoire.')]
    //https://symfony.com/doc/current/reference/constraints/LessThanOrEqual.html
    #[Assert\LessThanOrEqual(
        value: '-18 years',
        message: 'Le client doit être majeur (au moins 18 ans).'
    )]
    //https://symfony.com/doc/current/reference/constraints/GreaterThan.html
    #[Assert\GreaterThan(
        value: '-125 years',
        message: 'Le client est plus agé que 125 ans cela me parait étrange.'
    )]
    
    private ?\DateTime $dateNaissance1 = null;

    #[ORM\ManyToOne]
    private ?Civilite $civilite1 = null;

    #[ORM\ManyToOne]
    private ?Civilite $civilite2 = null;

    /**
     * @var Collection<int, Maison>
     */
    #[ORM\OneToMany(targetEntity: Maison::class, mappedBy: 'client')]
    private Collection $maisons;

    public function __construct()
    {
        $this->maisons = new ArrayCollection();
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

    public function getLieuNaissance(): ?string
    {
        return $this->lieu_naissance;
    }

    public function setLieuNaissance(string $lieu_naissance): static
    {
        $this->lieu_naissance = $lieu_naissance;

        return $this;
    }

    public function getTelephone1(): ?string
    {
        return $this->telephone1;
    }

    public function setTelephone1(string $telephone1): static
    {
        $this->telephone1 = $telephone1;

        return $this;
    }

    public function getMail1(): ?string
    {
        return $this->mail1;
    }

    public function setMail1(string $mail1): static
    {
        $this->mail1 = $mail1;

        return $this;
    }

    public function getNom2(): ?string
    {
        return $this->nom2;
    }

    public function setNom2(?string $nom2): static
    {
        $this->nom2 = $nom2;

        return $this;
    }

    public function getPrenom2(): ?string
    {
        return $this->prenom2;
    }

    public function setPrenom2(?string $prenom2): static
    {
        $this->prenom2 = $prenom2;

        return $this;
    }

    public function getDateNaissance1(): ?\DateTime
    {
        return $this->dateNaissance1;
    }

    public function setDateNaissance1(?\DateTime $dateNaissance1): static
    {
        $this->dateNaissance1 = $dateNaissance1;

        return $this;
    }

    public function getCivilite1(): ?Civilite
    {
        return $this->civilite1;
    }

    public function setCivilite1(?Civilite $civilite1): static
    {
        $this->civilite1 = $civilite1;

        return $this;
    }

    public function getCivilite2(): ?Civilite
    {
        return $this->civilite2;
    }

    public function setCivilite2(?Civilite $civilite2): static
    {
        $this->civilite2 = $civilite2;

        return $this;
    }

    /**
     * @return Collection<int, Maison>
     */
    public function getMaisons(): Collection
    {
        return $this->maisons;
    }

    public function addMaison(Maison $maison): static
    {
        if (!$this->maisons->contains($maison)) {
            $this->maisons->add($maison);
            $maison->setClient($this);
        }

        return $this;
    }

    public function removeMaison(Maison $maison): static
    {
        if ($this->maisons->removeElement($maison)) {
            if ($maison->getClient() === $this) {
                $maison->setClient(null);
            }
        }

        return $this;
    }
}