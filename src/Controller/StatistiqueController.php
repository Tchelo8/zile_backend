<?php

namespace App\Controller;

use App\Service\StatistiqueService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/statistiques', name: 'api_statistiques_')]
#[IsGranted('ROLE_ADMIN')]
class StatistiqueController extends AbstractApiController
{
    public function __construct(
        private readonly StatistiqueService $statistiqueService,
    ) {}

    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function dashboard(): JsonResponse
    {
        return $this->success($this->statistiqueService->getDashboardData());
    }
}