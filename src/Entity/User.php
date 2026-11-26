<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, \JsonSerializable
{
    const ROLE_ADMIN = 'ROLE_ADMIN';
    const ROLE_AGENT = 'ROLE_AGENT';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    private ?string $prenom = null;

    #[ORM\Column(length: 180, nullable: true, unique: true)]
    private ?string $email = null;

    #[ORM\Column(length: 20, nullable: true, unique: true)]
    private ?string $identifiantAcc = null;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 20)]
    private ?string $role = self::ROLE_AGENT;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\OneToMany(mappedBy: 'agent', targetEntity: Visite::class)]
    private Collection $visites;

    #[ORM\OneToMany(mappedBy: 'agent', targetEntity: RappelPiece::class)]
    private Collection $rappelPieces;

    public function __construct()
    {
        $this->visites = new ArrayCollection();
        $this->rappelPieces = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function getPrenom(): ?string { return $this->prenom; }
    public function setPrenom(string $prenom): static { $this->prenom = $prenom; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email; return $this; }

    public function getIdentifiantAcc(): ?string { return $this->identifiantAcc; }
    public function setIdentifiantAcc(?string $identifiantAcc): static { $this->identifiantAcc = $identifiantAcc; return $this; }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(string $password): static { $this->password = $password; return $this; }

    public function getRole(): ?string { return $this->role; }
    public function setRole(string $role): static { $this->role = $role; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }

    public function getVisites(): Collection { return $this->visites; }
    public function getRappelPieces(): Collection { return $this->rappelPieces; }

    public function getRoles(): array { return [$this->role]; }
    public function getUserIdentifier(): string { return $this->email ?? $this->identifiantAcc ?? ''; }
    public function eraseCredentials(): void {}

    public function getNomComplet(): string { return $this->prenom . ' ' . $this->nom; }

    public function jsonSerialize(): array
    {
        return [
            'id'             => $this->id,
            'nom'            => $this->nom,
            'prenom'         => $this->prenom,
            'nomComplet'     => $this->getNomComplet(),
            'email'          => $this->email,
            'identifiantAcc' => $this->identifiantAcc,
            'role'           => $this->role,
            'actif'          => $this->actif,
            'createdAt'      => $this->createdAt?->format('Y-m-d'),
        ];
    }
}