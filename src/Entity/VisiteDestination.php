<?php

namespace App\Entity;

use App\Repository\VisiteDestinationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VisiteDestinationRepository::class)]
class VisiteDestination implements \JsonSerializable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'destinations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Visite $visite = null;

    #[ORM\ManyToOne(inversedBy: 'visiteDestinations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Direction $direction = null;

    #[ORM\ManyToOne(inversedBy: 'visiteDestinations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Bureau $bureau = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Etage $etage = null;

    public function getId(): ?int { return $this->id; }

    public function getVisite(): ?Visite { return $this->visite; }
    public function setVisite(?Visite $visite): static { $this->visite = $visite; return $this; }

    public function getDirection(): ?Direction { return $this->direction; }
    public function setDirection(?Direction $direction): static { $this->direction = $direction; return $this; }

    public function getBureau(): ?Bureau { return $this->bureau; }
    public function setBureau(?Bureau $bureau): static { $this->bureau = $bureau; return $this; }

    public function getEtage(): ?Etage { return $this->etage; }
    public function setEtage(?Etage $etage): static { $this->etage = $etage; return $this; }

    public function getResume(): string
    {
        return sprintf(
            '%s — %s — %s',
            $this->direction?->getNom(),
            $this->etage?->getNom(),
            $this->bureau?->getLibelle()
        );
    }

    public function jsonSerialize(): array
    {
        return [
            'id'        => $this->id,
            'resume'    => $this->getResume(),
            'direction' => [
                'id'  => $this->direction?->getId(),
                'nom' => $this->direction?->getNom(),
            ],
            'etage'     => [
                'id'  => $this->etage?->getId(),
                'nom' => $this->etage?->getNom(),
            ],
            'bureau'    => [
                'id'             => $this->bureau?->getId(),
                'libelle'        => $this->bureau?->getLibelle(),
                'numeroPorporte' => $this->bureau?->getNumeroPorporte(),
                'type'           => $this->bureau?->getType(),
                'typeLibelle'    => $this->bureau?->getTypeLibelle(),
            ],
        ];
    }
}