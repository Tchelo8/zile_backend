<?php

namespace App\Entity;

use App\Repository\VisiteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VisiteRepository::class)]
class Visite implements \JsonSerializable
{
    const STATUT_EN_COURS          = 'EN_COURS';
    const STATUT_REPARTI           = 'REPARTI';
    const STATUT_REPARTI_SANS_PIECE = 'REPARTI_SANS_PIECE';

    const STATUTS = [
        self::STATUT_EN_COURS           => 'En cours de visite',
        self::STATUT_REPARTI            => 'Reparti',
        self::STATUT_REPARTI_SANS_PIECE => 'Reparti sans pièce',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'visites')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Visiteur $visiteur = null;

    #[ORM\ManyToOne(inversedBy: 'visites')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $agent = null;

    #[ORM\Column(length: 255)]
    private ?string $motif = null;

    #[ORM\Column(length: 20, unique: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_EN_COURS;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateDepart = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isDeleted = false;

    #[ORM\OneToMany(mappedBy: 'visite', targetEntity: VisiteDestination::class, cascade: ['persist', 'remove'])]
    private Collection $destinations;

    #[ORM\OneToOne(mappedBy: 'visite', targetEntity: PieceOubliee::class, cascade: ['persist', 'remove'])]
    private ?PieceOubliee $pieceOubliee = null;

    public function __construct()
    {
        $this->destinations = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getVisiteur(): ?Visiteur { return $this->visiteur; }
    public function setVisiteur(?Visiteur $visiteur): static { $this->visiteur = $visiteur; return $this; }

    public function getAgent(): ?User { return $this->agent; }
    public function setAgent(?User $agent): static { $this->agent = $agent; return $this; }

    public function getMotif(): ?string { return $this->motif; }
    public function setMotif(string $motif): static { $this->motif = $motif; return $this; }

    public function getReference(): ?string { return $this->reference; }
    public function setReference(string $reference): static { $this->reference = $reference; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }

    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }

    public function getDateDepart(): ?\DateTimeImmutable { return $this->dateDepart; }
    public function setDateDepart(?\DateTimeImmutable $dateDepart): static { $this->dateDepart = $dateDepart; return $this; }

    public function getDestinations(): Collection { return $this->destinations; }
    public function addDestination(VisiteDestination $destination): static
    {
        if (!$this->destinations->contains($destination)) {
            $this->destinations->add($destination);
            $destination->setVisite($this);
        }
        return $this;
    }
    public function removeDestination(VisiteDestination $destination): static
    {
        if ($this->destinations->removeElement($destination)) {
            if ($destination->getVisite() === $this) {
                $destination->setVisite(null);
            }
        }
        return $this;
    }

    public function getPieceOubliee(): ?PieceOubliee { return $this->pieceOubliee; }
    public function setPieceOubliee(?PieceOubliee $pieceOubliee): static { $this->pieceOubliee = $pieceOubliee; return $this; }

    public function isDeleted(): bool { return $this->isDeleted; }
    public function setIsDeleted(bool $isDeleted): static { $this->isDeleted = $isDeleted; return $this; }

    public function hasPieceOubliee(): bool
    {
        return $this->pieceOubliee !== null && !$this->pieceOubliee->isRecuperee();
    }

    public function jsonSerialize(): array
    {
        return [
            'id'           => $this->id,
            'reference'    => $this->reference,
            'motif'        => $this->motif,
            'statut'       => $this->statut,
            'statutLibelle'=> $this->getStatutLibelle(),
            'createdAt'    => $this->createdAt?->format('Y-m-d H:i'),
            'dateDepart'   => $this->dateDepart?->format('Y-m-d H:i'),
            'visiteur'     => $this->visiteur?->jsonSerialize(),
            'agent'        => [
                'id'         => $this->agent?->getId(),
                'nomComplet' => $this->agent?->getNomComplet(),
            ],
            'destinations'  => $this->destinations->map(
                fn(VisiteDestination $d) => $d->jsonSerialize()
            )->toArray(),
            'pieceOubliee'  => $this->pieceOubliee?->jsonSerialize(),
            'hasPieceOubliee' => $this->hasPieceOubliee(),
        ];
    }
}