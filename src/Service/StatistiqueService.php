<?php

namespace App\Service;

use App\Repository\DirectionRepository;
use App\Repository\PieceOublieeRepository;
use App\Repository\VisiteRepository;
use App\Repository\VisiteurRepository;

class StatistiqueService
{
    public function __construct(
        private readonly VisiteRepository       $visiteRepository,
        private readonly DirectionRepository    $directionRepository,
        private readonly PieceOublieeRepository $pieceOublieeRepository,
        private readonly VisiteurRepository     $visiteurRepository,
    ) {}

    /**
     * Données complètes pour le dashboard chef de service
     */
    public function getDashboardData(): array
    {
        $topDirections = $this->directionRepository->findTopDirections(5);
        $topDirection = $topDirections[0] ?? null;

        return [
            'totalVisiteurs'           => $this->visiteurRepository->countAllVisiteurs(),
            'totalPiecesOubliees'      => $this->pieceOublieeRepository->countNonRecuperees(),
            'directionPlusVisitee'     => $topDirection['nom'] ?? null,
            'directionPlusVisiteeCount'=> isset($topDirection['nbVisites']) ? (int) $topDirection['nbVisites'] : null,
            'topDirections'            => $topDirections,
        ];
    }
}