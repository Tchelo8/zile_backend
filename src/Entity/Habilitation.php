<?php

namespace App\Entity;

use App\Repository\HabilitationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Droit ponctuel attribué par l'administration à un agent
 * (ex. : gérer la structure du bâtiment).
 * Une habilitation est active tant qu'elle n'est pas "terminée".
 */
#[ORM\Entity(repositoryClass: HabilitationRepository::class)]
class Habilitation implements \JsonSerializable
{
    const TYPE_GESTION_STRUCTURE       = 'gestion_structure';
    const TYPE_GESTION_PIECES_OUBLIEES = 'gestion_pieces_oubliees';

    const TYPES = [
        self::TYPE_GESTION_STRUCTURE       => 'Structure bâtiment',
        self::TYPE_GESTION_PIECES_OUBLIEES => 'Pièces oubliées',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $agent = null;

    #[ORM\Column(length: 50)]
    private ?string $type = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateAttribution = null;

    #[ORM\Column]
    private bool $terminee = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateTerminee = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $attribuePar = null;

    public function __construct()
    {
        $this->dateAttribution = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getAgent(): ?User { return $this->agent; }
    public function setAgent(User $agent): static { $this->agent = $agent; return $this; }

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getDateAttribution(): ?\DateTimeImmutable { return $this->dateAttribution; }

    public function isTerminee(): bool { return $this->terminee; }
    public function getDateTerminee(): ?\DateTimeImmutable { return $this->dateTerminee; }

    public function terminer(): void
    {
        $this->terminee = true;
        $this->dateTerminee = new \DateTimeImmutable();
    }

    public function getAttribuePar(): ?User { return $this->attribuePar; }
    public function setAttribuePar(?User $attribuePar): static { $this->attribuePar = $attribuePar; return $this; }

    public function jsonSerialize(): array
    {
        return [
            'id'              => $this->id,
            'agentId'         => $this->agent?->getId(),
            'type'            => $this->type,
            'libelle'         => self::TYPES[$this->type] ?? $this->type,
            'dateAttribution' => $this->dateAttribution?->format('Y-m-d'),
            'terminee'        => $this->terminee,
            'dateTerminee'    => $this->dateTerminee?->format('Y-m-d'),
            'attribueParId'   => $this->attribuePar?->getId(),
        ];
    }
}
