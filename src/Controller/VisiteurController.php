<?php

namespace App\Controller;

use App\Entity\Visiteur;
use App\Repository\VisiteurRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/visiteurs', name: 'api_visiteurs_')]
#[IsGranted('ROLE_AGENT')]
class VisiteurController extends AbstractApiController
{
    public function __construct(
        private readonly VisiteurRepository $visiteurRepository,
    ) {}

    #[Route('/search', name: 'search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $q = trim($request->query->get('q', ''));

        if (strlen($q) < 2) {
            return $this->error('La recherche doit contenir au moins 2 caractères.', 422);
        }

        $visiteurs = $this->visiteurRepository->search($q);

        return $this->success(
            array_map(fn(Visiteur $v) => $v->jsonSerialize(), $visiteurs)
        );
    }
}
