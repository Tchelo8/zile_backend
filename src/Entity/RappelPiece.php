<?php

namespace App\Entity;

use App\Repository\RappelPieceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RappelPieceRepository::class)]
class RappelPiece implements \JsonSerializable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'rappels')]
    #[ORM\JoinColumn(nullable: false)]
    private ?PieceOubliee $pieceOubliee = null;

    #[ORM\ManyToOne(inversedBy: 'rappelPieces')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $agent = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateRappel = null;

    #[ORM\Column(length: 20)]
    private ?string $statutContact = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $note = null;

    public function __construct()
    {
        $this->dateRappel = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getPieceOubliee(): ?PieceOubliee { return $this->pieceOubliee; }
    public function setPieceOubliee(?PieceOubliee $pieceOubliee): static { $this->pieceOubliee = $pieceOubliee; return $this; }

    public function getAgent(): ?User { return $this->agent; }
    public function setAgent(?User $agent): static { $this->agent = $agent; return $this; }

    public function getDateRappel(): ?\DateTimeImmutable { return $this->dateRappel; }
    public function setDateRappel(\DateTimeImmutable $dateRappel): static { $this->dateRappel = $dateRappel; return $this; }

    public function getStatutContact(): ?string { return $this->statutContact; }
    public function setStatutContact(string $statutContact): static { $this->statutContact = $statutContact; return $this; }

    public function getStatutContactLibelle(): string
    {
        return PieceOubliee::STATUTS_CONTACT[$this->statutContact] ?? $this->statutContact;
    }

    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $note): static { $this->note = $note; return $this; }

    public function jsonSerialize(): array
    {
        return [
            'id'                   => $this->id,
            'dateRappel'           => $this->dateRappel?->format('d/m/Y H:i'),
            'statutContact'        => $this->statutContact,
            'statutContactLibelle' => $this->getStatutContactLibelle(),
            'note'                 => $this->note,
            'agent'                => [
                'id'         => $this->agent?->getId(),
                'nomComplet' => $this->agent?->getNomComplet(),
            ],
        ];
    }
}