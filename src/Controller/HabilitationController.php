<?php

namespace App\Controller;

use App\Entity\Habilitation;
use App\Entity\User;
use App\Repository\HabilitationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/habilitations', name: 'api_habilitations_')]
class HabilitationController extends AbstractApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly HabilitationRepository $habilitationRepository,
        private readonly UserRepository         $userRepository,
    ) {}

    /**
     * Admin : toutes les habilitations.
     * Agent : uniquement les siennes.
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): JsonResponse
    {
        $habilitations = $this->isGranted('ROLE_ADMIN')
            ? $this->habilitationRepository->findToutes()
            : $this->habilitationRepository->findParAgent($user);

        return $this->success(array_map(fn(Habilitation $h) => $h->jsonSerialize(), $habilitations));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, #[CurrentUser] User $admin): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        if (empty($data['agentId']) || empty($data['type'])) {
            return $this->error("L'agent et le type d'habilitation sont obligatoires.");
        }

        if (!array_key_exists($data['type'], Habilitation::TYPES)) {
            return $this->error("Type d'habilitation invalide.");
        }

        $agent = $this->userRepository->find((int) $data['agentId']);
        if (!$agent || $agent->getRole() !== User::ROLE_AGENT) {
            return $this->notFound('Agent introuvable.');
        }

        if (!$agent->isActif()) {
            return $this->error('Impossible d\'attribuer une habilitation à un agent désactivé.');
        }

        if ($this->habilitationRepository->agentPossede($agent, $data['type'])) {
            return $this->error('Cet agent a déjà cette habilitation.', 409);
        }

        $habilitation = (new Habilitation())
            ->setAgent($agent)
            ->setType($data['type'])
            ->setAttribuePar($admin);

        $this->em->persist($habilitation);
        $this->em->flush();

        return $this->success($habilitation->jsonSerialize(), 'Habilitation attribuée.', 201);
    }

    #[Route('/{id}', name: 'revoquer', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function revoquer(int $id): JsonResponse
    {
        $habilitation = $this->habilitationRepository->find($id);
        if (!$habilitation) {
            return $this->notFound('Habilitation introuvable.');
        }

        $this->em->remove($habilitation);
        $this->em->flush();

        return $this->success(null, 'Habilitation révoquée.');
    }

    /** L'agent signale que la tâche liée à l'habilitation est terminée (l'admin peut aussi le faire). */
    #[Route('/{id}/terminer', name: 'terminer', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function terminer(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $habilitation = $this->habilitationRepository->find($id);
        if (!$habilitation) {
            return $this->notFound('Habilitation introuvable.');
        }

        if (!$this->isGranted('ROLE_ADMIN') && $habilitation->getAgent()?->getId() !== $user->getId()) {
            return $this->unauthorized('Cette habilitation ne vous appartient pas.');
        }

        if ($habilitation->isTerminee()) {
            return $this->error('Cette habilitation est déjà terminée.');
        }

        $habilitation->terminer();
        $this->em->flush();

        return $this->success($habilitation->jsonSerialize(), 'Tâche marquée comme terminée.');
    }
}
