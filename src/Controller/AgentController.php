<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AgentService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/agents', name: 'api_agents_')]
#[IsGranted('ROLE_ADMIN')]
class AgentController extends AbstractApiController
{
    public function __construct(
        private readonly AgentService    $agentService,
        private readonly UserRepository  $userRepository,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $agents = $this->agentService->listerAgents();
        return $this->success(array_map(fn(User $a) => $a->jsonSerialize(), $agents));
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        foreach (['nom', 'prenom', 'motDePasse'] as $field) {
            if (empty($data[$field])) {
                return $this->error("Le champ '$field' est obligatoire.");
            }
        }

        $agent = $this->agentService->creerAgent(
            nom: $data['nom'],
            prenom: $data['prenom'],
            motDePasse: $data['motDePasse'],
        );

        return $this->success($agent->jsonSerialize(), 'Agent créé avec succès.', 201);
    }

    #[Route('/{id}/desactiver', name: 'desactiver', methods: ['PATCH'])]
    public function desactiver(int $id): JsonResponse
    {
        $agent = $this->userRepository->find($id);

        if (!$agent || $agent->getRole() !== User::ROLE_AGENT) {
            return $this->notFound('Agent introuvable.');
        }

        $this->agentService->desactiverAgent($agent);

        return $this->success(null, 'Agent désactivé.');
    }

    #[Route('/{id}/activer', name: 'activer', methods: ['PATCH'])]
    public function activer(int $id): JsonResponse
    {
        $agent = $this->userRepository->find($id);
        if (!$agent || $agent->getRole() !== User::ROLE_AGENT) {
            return $this->notFound('Agent introuvable.');
        }
        $this->agentService->activerAgent($agent);
        return $this->success(null, 'Agent activé.');
    }

    #[Route('/{id}/mot-de-passe', name: 'mot_de_passe', methods: ['PATCH'])]
    public function changerMotDePasse(int $id, Request $request): JsonResponse
    {
        $agent = $this->userRepository->find($id);
        if (!$agent || $agent->getRole() !== User::ROLE_AGENT) {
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

    /** Réinitialisation par l'administration, sans l'ancien mot de passe. */
    #[Route('/{id}/reinitialiser-mot-de-passe', name: 'reinitialiser_mot_de_passe', methods: ['PATCH'])]
    public function reinitialiserMotDePasse(int $id, Request $request): JsonResponse
    {
        $agent = $this->userRepository->find($id);
        if (!$agent || $agent->getRole() !== User::ROLE_AGENT) {
            return $this->notFound('Agent introuvable.');
        }
        $data = json_decode($request->getContent(), true) ?? [];
        if (empty($data['motDePasse'])) {
            return $this->error('Le nouveau mot de passe est obligatoire.');
        }
        try {
            $this->agentService->reinitialiserMotDePasse($agent, $data['motDePasse']);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        }
        return $this->success(null, 'Mot de passe réinitialisé.');
    }
}
