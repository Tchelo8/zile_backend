<?php

namespace App\Entity;

use App\Repository\VisiteurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VisiteurRepository::class)]
class Visiteur implements \JsonSerializable
{
    const TYPE_CNI                  = 'CNI';
    const TYPE_PASSEPORT            = 'PASSEPORT';
    const TYPE_PERMIS               = 'PERMIS';
    const TYPE_RECEPISSE            = 'RECEPISSE';
    const TYPE_NIP                  = 'NIP';
    const TYPE_CARTE_ETUDIANT       = 'CARTE_ETUDIANT';
    const TYPE_CARTE_PROFESSIONNELLE = 'CARTE_PROFESSIONNELLE';
    const TYPE_CARTE_SEJOUR         = 'CARTE_SEJOUR';
    const TYPE_CARTE_VISITE         = 'CARTE_VISITE';
    const TYPE_AUTRE                = 'AUTRE';

    const TYPES_PIECE = [
        self::TYPE_CNI                   => 'Carte nationale d\'identité',
        self::TYPE_PASSEPORT             => 'Passeport',
        self::TYPE_PERMIS                => 'Permis de conduire',
        self::TYPE_RECEPISSE             => 'Récépissé',
        self::TYPE_NIP                   => 'NIP',
        self::TYPE_CARTE_ETUDIANT        => 'Carte étudiant',
        self::TYPE_CARTE_PROFESSIONNELLE => 'Carte professionnelle',
        self::TYPE_CARTE_SEJOUR          => 'Carte de séjour',
        self::TYPE_CARTE_VISITE          => 'Carte de visite',
        self::TYPE_AUTRE                 => 'Autre',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    private ?string $prenom = null;

    #[ORM\Column(length: 50)]
    private ?string $numeroPiece = null;

    #[ORM\Column(length: 30)]
    private ?string $typePiece = null;

    #[ORM\Column(length: 20)]
    private ?string $numeroTelephone = null;

    #[ORM\OneToMany(mappedBy: 'visiteur', targetEntity: Visite::class)]
    private Collection $visites;

    public function __construct()
    {
        $this->visites = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function getPrenom(): ?string { return $this->prenom; }
    public function setPrenom(string $prenom): static { $this->prenom = $prenom; return $this; }

    public function getNumeroPiece(): ?string { return $this->numeroPiece; }
    public function setNumeroPiece(string $numeroPiece): static { $this->numeroPiece = $numeroPiece; return $this; }

    public function getTypePiece(): ?string { return $this->typePiece; }
    public function setTypePiece(string $typePiece): static { $this->typePiece = $typePiece; return $this; }

    public function getTypePieceLibelle(): string { return self::TYPES_PIECE[$this->typePiece] ?? $this->typePiece; }

    public function getNumeroTelephone(): ?string { return $this->numeroTelephone; }
    public function setNumeroTelephone(string $numeroTelephone): static { $this->numeroTelephone = $numeroTelephone; return $this; }

    public function getVisites(): Collection { return $this->visites; }

    public function getNomComplet(): string { return $this->prenom . ' ' . $this->nom; }

    public function jsonSerialize(): array
    {
        return [
            'id'               => $this->id,
            'nom'              => $this->nom,
            'prenom'           => $this->prenom,
            'nomComplet'       => $this->getNomComplet(),
            'typePiece'        => $this->typePiece,
            'typePieceLibelle' => $this->getTypePieceLibelle(),
            'numeroPiece'      => $this->numeroPiece,
            'numeroTelephone'  => $this->numeroTelephone,
        ];
    }
}