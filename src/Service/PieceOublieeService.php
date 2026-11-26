<?php

namespace App\Service;

use App\Entity\PieceOubliee;
use App\Entity\RappelPiece;
use App\Entity\User;
use App\Entity\Visite;
use App\Repository\PieceOublieeRepository;
use App\Repository\VisiteRepository;
use Doctrine\ORM\EntityManagerInterface;

class PieceOublieeService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PieceOublieeRepository $pieceOublieeRepository,
        private readonly VisiteRepository       $visiteRepository,
    ) {}

    /**
     * Déclenché en fin de journée via une commande Symfony
     * Marque comme oubliées toutes les pièces non récupérées
     */
    public function cloturerJournee(): int
    {
        $visites = $this->visiteRepository->findVisitesEnCoursNonCloturees();
        $count = 0;

        foreach ($visites as $visite) {
            $pieceOubliee = new PieceOubliee();
            $pieceOubliee->setVisite($visite);
            $pieceOubliee->setDateOubli(new \DateTimeImmutable());
            $pieceOubliee->planifierProchainRappel();

            $visite->setStatut(\App\Entity\Visite::STATUT_REPARTI_SANS_PIECE);

            $this->em->persist($pieceOubliee);
            $count++;
        }

        $this->em->flush();
        return $count;
    }

    /**
     * Renseigne le rangement physique du document
     */
    public function renseignerRangement(
        PieceOubliee $piece,
        string       $carton,
        string       $numeroEnveloppe
    ): void {
        $piece->setCarton($carton);
        $piece->setNumeroEnveloppe($numeroEnveloppe);
        $this->em->flush();
    }

    /**
     * Enregistre une tentative de contact
     */
    public function enregistrerTentativeContact(
        PieceOubliee $piece,
        string       $statutContact,
        User         $agent,
        ?string      $note = null
    ): RappelPiece {
        $rappel = new RappelPiece();
        $rappel->setPieceOubliee($piece);
        $rappel->setAgent($agent);
        $rappel->setStatutContact($statutContact);
        $rappel->setNote($note);

        // Mise à jour du statut global de la pièce
        $piece->setStatutContact($statutContact);

        // Planification du prochain rappel dans 3 jours
        $piece->planifierProchainRappel();

        $this->em->persist($rappel);
        $this->em->flush();

        return $rappel;
    }

    /**
     * Marque la pièce comme récupérée
     */
    public function marquerRecuperee(PieceOubliee $piece): void
    {
        $piece->marquerRecuperee();
        $piece->getVisite()?->setStatut(\App\Entity\Visite::STATUT_REPARTI);
        $this->em->flush();
    }

    /**
     * Recherche une pièce oubliée par critères
     */
    public function rechercher(string $query): array
    {
        return $this->pieceOublieeRepository->search($query);
    }

    public function listerNonRecuperees(): array
    {
        return $this->pieceOublieeRepository->findNonRecuperees();
    }

    public function listerRecuperees(): array
    {
        return $this->pieceOublieeRepository->findRecuperees();
    }

    public function getPiecesARappelerAujourdhui(): array
    {
        return $this->pieceOublieeRepository->findPiecesARappelerAujourdhui();
    }

    public function countNonRecuperees(): int
    {
        return $this->pieceOublieeRepository->countNonRecuperees();
    }

    /**
     * Signale manuellement une pièce oubliée pour une visite
     */
    public function signalerPieceOubliee(int $visiteId): PieceOubliee
    {
        $visite = $this->visiteRepository->find($visiteId);

        if (!$visite) {
            throw new \InvalidArgumentException('Visite introuvable.');
        }

        // Vérifier si une pièce oubliée existe déjà pour cette visite
        $existingPiece = $this->pieceOublieeRepository->findOneBy(['visite' => $visite]);
        if ($existingPiece) {
            throw new \InvalidArgumentException('Une pièce oubliée existe déjà pour cette visite.');
        }

        $pieceOubliee = new PieceOubliee();
        $pieceOubliee->setVisite($visite);
        $pieceOubliee->setDateOubli(new \DateTimeImmutable());
        $visite->setStatut(Visite::STATUT_REPARTI_SANS_PIECE);

        // Planifier le premier rappel dans 3 jours
        $pieceOubliee->planifierProchainRappel();

        $visite->setStatut(\App\Entity\Visite::STATUT_REPARTI_SANS_PIECE);

        $this->em->persist($pieceOubliee);
        $this->em->flush();

        return $pieceOubliee;
    }
}