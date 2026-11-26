<?php

namespace App\Entity;

use App\Repository\BureauRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BureauRepository::class)]
class Bureau implements \JsonSerializable
{
    const TYPE_BUREAU_DIRECTEUR = 'BUREAU_DIRECTEUR';
    const TYPE_BUREAU_ADJOINT   = 'BUREAU_ADJOINT';
    const TYPE_BUREAU_CHEF_SVC  = 'BUREAU_CHEF_SERVICE';
    const TYPE_POOL_AGENTS      = 'POOL_AGENTS';
    const TYPE_SECRETARIAT      = 'SECRETARIAT';

    const TYPES = [
        self::TYPE_BUREAU_DIRECTEUR => 'Bureau du Directeur',
        self::TYPE_BUREAU_ADJOINT   => 'Bureau de l\'Adjoint',
        self::TYPE_BUREAU_CHEF_SVC  => 'Bureau Chef de service',
        self::TYPE_POOL_AGENTS      => 'Pool des agents',
        self::TYPE_SECRETARIAT      => 'Secrétariat',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'bureaux')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Direction $direction = null;

    #[ORM\ManyToOne(inversedBy: 'bureaux')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Etage $etage = null;

    #[ORM\Column(length: 50)]
    private ?string $type = null;

    #[ORM\Column(length: 150)]
    private ?string $libelle = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $numeroPorporte = null;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\OneToMany(mappedBy: 'bureau', targetEntity: VisiteDestination::class)]
    private Collection $visiteDestinations;

    public function __construct()
    {
        $this->visiteDestinations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getDirection(): ?Direction { return $this->direction; }
    public function setDirection(?Direction $direction): static { $this->direction = $direction; return $this; }

    public function getEtage(): ?Etage { return $this->etage; }
    public function setEtage(?Etage $etage): static { $this->etage = $etage; return $this; }

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getTypeLibelle(): string { return self::TYPES[$this->type] ?? $this->type; }

    public function getLibelle(): ?string { return $this->libelle; }
    public function setLibelle(string $libelle): static { $this->libelle = $libelle; return $this; }

    public function getNumeroPorporte(): ?string { return $this->numeroPorporte; }
    public function setNumeroPorporte(?string $numeroPorporte): static { $this->numeroPorporte = $numeroPorporte; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getVisiteDestinations(): Collection { return $this->visiteDestinations; }

    public function jsonSerialize(): array
    {
        return [
            'id'              => $this->id,
            'type'            => $this->type,
            'typeLibelle'     => $this->getTypeLibelle(),
            'libelle'         => $this->libelle,
            'numeroPorporte'  => $this->numeroPorporte,
            'actif'           => $this->actif,
            'direction'       => [
                'id'  => $this->direction?->getId(),
                'nom' => $this->direction?->getNom(),
            ],
            'etage'           => [
                'id'  => $this->etage?->getId(),
                'nom' => $this->etage?->getNom(),
            ],
        ];
    }
}