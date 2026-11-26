<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AgentService;
use Symfony\Component\HttpFoundation\Request;

#[Route('/api/auth', name: 'api_auth_')]
class AuthController extends AbstractApiController
{

    public function __construct(
        private readonly AgentService   $agentService,
        private readonly UserRepository $userRepository,
    ) {}
    #[Route('/me', name: 'me', methods: ['GET'])]
    public function me(#[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->unauthorized('Non authentifié');
        }

        return $this->success($user->jsonSerialize());
    }

    #[Route('/agents/{id}/mot-de-passe', name: 'agent_mot_de_passe', methods: ['PATCH'])]
    public function changerMotDePasse(int $id, Request $request): JsonResponse
    {
        $agent = $this->userRepository->find($id);
        if (!$agent) {
            return $this->notFound('Agent introuvable.');
        }
        $data = json_decode($request->getContent(), true);
        if (empty($data['motDePasse']) || empty($data['motDePasseActuel'])) {
            return $this->error('Les deux mots de passe sont obligatoires.');
        }
        try {
            $this->agentService->modifierMotDePasse($agent, $data['motDePasseActuel'], $data['motDePasse']);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        }
        return $this->success(null, 'Mot de passe mis à jour.');
    }

    // La route /api/auth/login est gérée automatiquement
    // par le security.yaml via json_login
    // La route /api/auth/logout est gérée via security.yaml
}
