<?php

namespace App\Entity;

use App\Repository\DirectionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DirectionRepository::class)]
class Direction implements \JsonSerializable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private ?string $nom = null;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\ManyToMany(targetEntity: Etage::class, inversedBy: 'directions')]
    #[ORM\JoinTable(name: 'direction_etage')]
    private Collection $etages;

    #[ORM\OneToMany(mappedBy: 'direction', targetEntity: Bureau::class)]
    private Collection $bureaux;

    #[ORM\OneToMany(mappedBy: 'direction', targetEntity: VisiteDestination::class)]
    private Collection $visiteDestinations;

    public function __construct()
    {
        $this->etages = new ArrayCollection();
        $this->bureaux = new ArrayCollection();
        $this->visiteDestinations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getEtages(): Collection { return $this->etages; }
    public function addEtage(Etage $etage): static
    {
        if (!$this->etages->contains($etage)) {
            $this->etages->add($etage);
        }
        return $this;
    }
    public function removeEtage(Etage $etage): static
    {
        $this->etages->removeElement($etage);
        return $this;
    }

    public function getBureaux(): Collection { return $this->bureaux; }
    public function getVisiteDestinations(): Collection { return $this->visiteDestinations; }

    public function jsonSerialize(): array
    {
        return [
            'id'      => $this->id,
            'nom'     => $this->nom,
            'actif'   => $this->actif,
            'etages'  => $this->etages->map(fn(Etage $e) => $e->jsonSerialize())->toArray(),
            'bureaux' => $this->bureaux->map(fn(Bureau $b) => $b->jsonSerialize())->toArray(),
        ];
    }
}