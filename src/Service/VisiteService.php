<?php

namespace App\Service;

use App\Entity\Bureau;
use App\Entity\Direction;
use App\Entity\Etage;
use App\Entity\PieceOubliee;
use App\Entity\User;
use App\Entity\Visite;
use App\Entity\VisiteDestination;
use App\Entity\Visiteur;
use App\Repository\BureauRepository;
use App\Repository\DirectionRepository;
use App\Repository\EtageRepository;
use App\Repository\VisiteRepository;
use App\Repository\VisiteurRepository;
use Doctrine\ORM\EntityManagerInterface;

class VisiteService
{
    public function __construct(
        private readonly EntityManagerInterface    $em,
        private readonly ReferenceGeneratorService $referenceGenerator,
        private readonly VisiteurRepository        $visiteurRepository,
        private readonly VisiteRepository          $visiteRepository,
        private readonly DirectionRepository       $directionRepository,
        private readonly BureauRepository          $bureauRepository,
        private readonly EtageRepository           $etageRepository,
    ) {}

    /**
     * Enregistre une nouvelle visite complète
     *
     * @param array $visiteurData   ['nom', 'prenom', 'typePiece', 'numeroPiece', 'numeroTelephone']
     * @param array $visiteData     ['motif']
     * @param array $destinations   [['directionId', 'bureauId', 'etageId'], ...]
     */
    public function enregistrerVisite(
        array $visiteurData,
        array $visiteData,
        array $destinations,
        User  $agent
    ): Visite {
        // Création ou récupération du visiteur
        $visiteur = $this->visiteurRepository->findByNumeroPiece($visiteurData['numeroPiece']);

        if (!$visiteur) {
            $visiteur = new Visiteur();
        }

        $visiteur->setNom(strtoupper($visiteurData['nom']));
        $visiteur->setPrenom(ucfirst(strtolower($visiteurData['prenom'])));
        $visiteur->setTypePiece($visiteurData['typePiece']);
        $visiteur->setNumeroPiece($visiteurData['numeroPiece']);
        $visiteur->setNumeroTelephone($visiteurData['numeroTelephone']);

        $this->em->persist($visiteur);

        // Création de la visite
        $visite = new Visite();
        $visite->setVisiteur($visiteur);
        $visite->setAgent($agent);
        $visite->setMotif($visiteData['motif']);
        $visite->setReference($this->referenceGenerator->generateVisiteReference());
        $visite->setStatut(Visite::STATUT_EN_COURS);

        $this->em->persist($visite);

        // Ajout des destinations
        foreach ($destinations as $dest) {
            $direction = $this->directionRepository->find($dest['directionId']);
            $bureau    = $this->bureauRepository->find($dest['bureauId']);
            $etage     = $this->etageRepository->find($dest['etageId']);

            if (!$direction || !$bureau || !$etage) {
                throw new \InvalidArgumentException('Destination invalide : direction, bureau ou étage introuvable.');
            }

            $destination = new VisiteDestination();
            $destination->setDirection($direction);
            $destination->setBureau($bureau);
            $destination->setEtage($etage);

            $visite->addDestination($destination);

            $this->em->persist($destination);
        }

        $this->em->flush();

        return $visite;
    }

    public function modifierDestinations(Visite $visite, array $destinations): Visite
    {
        foreach ($visite->getDestinations()->toArray() as $ancienne) {
            $visite->removeDestination($ancienne);
            $this->em->remove($ancienne);
        }

        foreach ($destinations as $dest) {
            $direction = $this->directionRepository->find($dest['directionId']);
            $bureau    = $this->bureauRepository->find($dest['bureauId']);
            $etage     = $this->etageRepository->find($dest['etageId']);

            if (!$direction || !$bureau || !$etage) {
                throw new \InvalidArgumentException('Destination invalide : direction, bureau ou étage introuvable.');
            }

            $destination = new VisiteDestination();
            $destination->setDirection($direction);
            $destination->setBureau($bureau);
            $destination->setEtage($etage);

            $visite->addDestination($destination);
            $this->em->persist($destination);
        }

        $this->em->flush();

        return $visite;
    }

    public function marquerReparti(Visite $visite): void
    {
        $visite->setStatut(Visite::STATUT_REPARTI);
        $visite->setDateDepart(new \DateTimeImmutable());
        $this->em->flush();
    }

    /**
     * Clôture la journée à 16h00 : marque toutes les visites EN_COURS
     * comme REPARTI_SANS_PIECE. Appelé via le frontend à 16h00.
     */
    public function clotureJournee(): int
    {
        $visites = $this->visiteRepository->findVisitesEnCoursNonCloturees();
        $count = 0;

        foreach ($visites as $visite) {
            $pieceOubliee = new PieceOubliee();
            $pieceOubliee->setVisite($visite);
            $pieceOubliee->setDateOubli(new \DateTimeImmutable());
            $pieceOubliee->planifierProchainRappel();
            $visite->setStatut(Visite::STATUT_REPARTI_SANS_PIECE);
            $this->em->persist($pieceOubliee);
            $count++;
        }

        $this->em->flush();
        return $count;
    }

    /**
     * Marque toutes les visites EN_COURS comme REPARTI.
     * Réservé à l'administration via Postman ou interface admin.
     */
    public function marquerTousRepartis(): int
    {
        $visites = $this->visiteRepository->findVisitesEnCours();
        $count = 0;

        foreach ($visites as $visite) {
            $visite->setStatut(Visite::STATUT_REPARTI);
            $visite->setDateDepart(new \DateTimeImmutable());
            $count++;
        }

        $this->em->flush();
        return $count;
    }

    public function supprimerVisite(Visite $visite): void
    {
        if ($visite->getStatut() !== Visite::STATUT_EN_COURS) {
            throw new \InvalidArgumentException('Seules les visites en cours peuvent être supprimées.');
        }

        $visite->setIsDeleted(true);
        $this->em->flush();
    }

    public function getTodayVisites(): array
    {
        return $this->visiteRepository->findTodayVisites();
    }

    public function getAllVisites(): array
    {
        return $this->visiteRepository->findAllVisites();
    }

    public function getVisitesEnCours(): array
    {
        return $this->visiteRepository->findVisitesEnCours();
    }
}