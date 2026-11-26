<?php

namespace App\Entity;

use App\Repository\PieceOublieeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PieceOublieeRepository::class)]
class PieceOubliee implements \JsonSerializable
{
    const STATUT_NON_CONTACTE = 'NON_CONTACTE';
    const STATUT_SUCCES       = 'SUCCES';
    const STATUT_ECHEC        = 'ECHEC';
    const STATUT_RAPPEL_RECU  = 'RAPPEL_RECU';

    const STATUTS_CONTACT = [
        self::STATUT_NON_CONTACTE => 'Non contacté',
        self::STATUT_SUCCES       => 'Contacté avec succès',
        self::STATUT_ECHEC        => 'Échec de contact',
        self::STATUT_RAPPEL_RECU  => 'Rappel reçu',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'pieceOubliee')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Visite $visite = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateOubli = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $carton = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $numeroEnveloppe = null;

    #[ORM\Column(length: 20)]
    private string $statutContact = self::STATUT_NON_CONTACTE;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateProchainRappel = null;

    #[ORM\Column]
    private bool $recuperee = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateRecuperation = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $recuperePar = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $tiersNom = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $tiersPrenom = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $tiersTypePiece = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $tiersNumeroPiece = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $procurationFilename = null;

    #[ORM\OneToMany(mappedBy: 'pieceOubliee', targetEntity: RappelPiece::class, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['dateRappel' => 'DESC'])]
    private Collection $rappels;

    public function __construct()
    {
        $this->rappels = new ArrayCollection();
        $this->dateOubli = new \DateTimeImmutable();
        $this->dateProchainRappel = new \DateTimeImmutable('+3 days');
    }

    public function getId(): ?int { return $this->id; }

    public function getVisite(): ?Visite { return $this->visite; }
    public function setVisite(?Visite $visite): static { $this->visite = $visite; return $this; }

    public function getDateOubli(): ?\DateTimeImmutable { return $this->dateOubli; }
    public function setDateOubli(\DateTimeImmutable $dateOubli): static { $this->dateOubli = $dateOubli; return $this; }

    public function getCarton(): ?string { return $this->carton; }
    public function setCarton(?string $carton): static { $this->carton = $carton; return $this; }

    public function getNumeroEnveloppe(): ?string { return $this->numeroEnveloppe; }
    public function setNumeroEnveloppe(?string $numeroEnveloppe): static { $this->numeroEnveloppe = $numeroEnveloppe; return $this; }

    public function getStatutContact(): string { return $this->statutContact; }
    public function setStatutContact(string $statutContact): static { $this->statutContact = $statutContact; return $this; }

    public function getStatutContactLibelle(): string { return self::STATUTS_CONTACT[$this->statutContact] ?? $this->statutContact; }

    public function getDateProchainRappel(): ?\DateTimeImmutable { return $this->dateProchainRappel; }
    public function setDateProchainRappel(?\DateTimeImmutable $date): static { $this->dateProchainRappel = $date; return $this; }

    public function isRecuperee(): bool { return $this->recuperee; }
    public function setRecuperee(bool $recuperee): static { $this->recuperee = $recuperee; return $this; }

    public function getDateRecuperation(): ?\DateTimeImmutable { return $this->dateRecuperation; }
    public function setDateRecuperation(?\DateTimeImmutable $date): static { $this->dateRecuperation = $date; return $this; }

    public function getRappels(): Collection { return $this->rappels; }
    public function addRappel(RappelPiece $rappel): static
    {
        if (!$this->rappels->contains($rappel)) {
            $this->rappels->add($rappel);
            $rappel->setPieceOubliee($this);
        }
        return $this;
    }

    public function getRecuperePar(): ?string { return $this->recuperePar; }
    public function setRecuperePar(?string $recuperePar): static { $this->recuperePar = $recuperePar; return $this; }

    public function getTiersNom(): ?string { return $this->tiersNom; }
    public function setTiersNom(?string $tiersNom): static { $this->tiersNom = $tiersNom; return $this; }

    public function getTiersPrenom(): ?string { return $this->tiersPrenom; }
    public function setTiersPrenom(?string $tiersPrenom): static { $this->tiersPrenom = $tiersPrenom; return $this; }

    public function getTiersTypePiece(): ?string { return $this->tiersTypePiece; }
    public function setTiersTypePiece(?string $tiersTypePiece): static { $this->tiersTypePiece = $tiersTypePiece; return $this; }

    public function getTiersNumeroPiece(): ?string { return $this->tiersNumeroPiece; }
    public function setTiersNumeroPiece(?string $tiersNumeroPiece): static { $this->tiersNumeroPiece = $tiersNumeroPiece; return $this; }

    public function getProcurationFilename(): ?string { return $this->procurationFilename; }
    public function setProcurationFilename(?string $procurationFilename): static { $this->procurationFilename = $procurationFilename; return $this; }

    public function getNbJoursDepuisOubli(): int
    {
        return (new \DateTimeImmutable())->diff($this->dateOubli)->days;
    }

    public function marquerRecuperee(): void
    {
        $this->recuperee = true;
        $this->dateRecuperation = new \DateTimeImmutable();
        $this->dateProchainRappel = null;
    }

    public function planifierProchainRappel(): void
    {
        $this->dateProchainRappel = new \DateTimeImmutable('+3 days');
    }

    public function jsonSerialize(): array
    {
        return [
            'id'                   => $this->id,
            'dateOubli'            => $this->dateOubli?->format('Y-m-d'),
            'carton'               => $this->carton,
            'numeroEnveloppe'      => $this->numeroEnveloppe,
            'statutContact'        => $this->statutContact,
            'statutContactLibelle' => $this->getStatutContactLibelle(),
            'dateProchainRappel'   => $this->dateProchainRappel?->format('Y-m-d'),
            'recuperee'            => $this->recuperee,
            'dateRecuperation'     => $this->dateRecuperation?->format('Y-m-d H:i'),
            'recuperePar'          => $this->recuperePar,
            'tiersNom'             => $this->tiersNom,
            'tiersPrenom'          => $this->tiersPrenom,
            'tiersTypePiece'       => $this->tiersTypePiece,
            'tiersNumeroPiece'     => $this->tiersNumeroPiece,
            'procurationFilename'  => $this->procurationFilename,
            'nbJoursDepuisOubli'   => $this->getNbJoursDepuisOubli(),
            'visiteId'             => $this->visite?->getId(),
            'visiteur'             => [
                'id'              => $this->visite?->getVisiteur()?->getId(),
                'nomComplet'      => $this->visite?->getVisiteur()?->getNomComplet(),
                'numeroTelephone' => $this->visite?->getVisiteur()?->getNumeroTelephone(),
                'typePiece'       => $this->visite?->getVisiteur()?->getTypePieceLibelle(),
                'numeroPiece'     => $this->visite?->getVisiteur()?->getNumeroPiece(),
            ],
            'visiteReference'      => $this->visite?->getReference(),
            'rappels'              => $this->rappels->map(
                fn(RappelPiece $r) => $r->jsonSerialize()
            )->toArray(),
        ];
    }
}