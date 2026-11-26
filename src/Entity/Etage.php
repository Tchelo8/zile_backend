<?php

namespace App\Entity;

use App\Repository\EtageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EtageRepository::class)]
class Etage implements \JsonSerializable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column]
    private int $ordre = 0;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\ManyToMany(mappedBy: 'etages', targetEntity: Direction::class)]
    private Collection $directions;

    #[ORM\OneToMany(mappedBy: 'etage', targetEntity: Bureau::class)]
    private Collection $bureaux;

    public function __construct()
    {
        $this->directions = new ArrayCollection();
        $this->bureaux = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $ordre): static { $this->ordre = $ordre; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getDirections(): Collection { return $this->directions; }
    public function getBureaux(): Collection { return $this->bureaux; }

    public function jsonSerialize(): array
    {
        return [
            'id'    => $this->id,
            'nom'   => $this->nom,
            'ordre' => $this->ordre,
            'actif' => $this->actif,
        ];
    }
}