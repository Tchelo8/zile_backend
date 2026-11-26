<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Visite;
use App\Repository\VisiteRepository;
use App\Service\VisiteService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/visites', name: 'api_visites_')]
class VisiteController extends AbstractApiController
{
    public function __construct(
        private readonly VisiteService    $visiteService,
        private readonly VisiteRepository $visiteRepository,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $visites = $this->visiteService->getTodayVisites();
        return $this->success(array_map(fn(Visite $v) => $v->jsonSerialize(), $visites));
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] User $agent): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $required = ['nom', 'prenom', 'typePiece', 'numeroPiece', 'numeroTelephone', 'motif', 'destinations'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->error("Le champ '$field' est obligatoire.");
            }
        }

        if (empty($data['destinations']) || !is_array($data['destinations'])) {
            return $this->error('Au moins une destination est requise.');
        }

        try {
            $visite = $this->visiteService->enregistrerVisite(
                visiteurData: [
                    'nom'             => $data['nom'],
                    'prenom'          => $data['prenom'],
                    'typePiece'       => $data['typePiece'],
                    'numeroPiece'     => $data['numeroPiece'],
                    'numeroTelephone' => $data['numeroTelephone'],
                ],
                visiteData: [
                    'motif' => $data['motif'],
                ],
                destinations: $data['destinations'],
                agent: $agent
            );

            return $this->success($visite->jsonSerialize(), 'Visite enregistrée avec succès.', 201);

        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    #[Route('/all', name: 'all', methods: ['GET'])]
    public function all(): JsonResponse
    {
        $visites = $this->visiteService->getAllVisites();
        return $this->success(array_map(fn(Visite $v) => $v->jsonSerialize(), $visites));
    }

    #[Route('/en-cours', name: 'en_cours', methods: ['GET'])]
    public function enCours(): JsonResponse
    {
        $visites = $this->visiteService->getVisitesEnCours();
        return $this->success(array_map(fn(Visite $v) => $v->jsonSerialize(), $visites));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $visite = $this->visiteRepository->find($id);

        if (!$visite) {
            return $this->notFound('Visite introuvable.');
        }

        return $this->success($visite->jsonSerialize());
    }

    #[Route('/{id}/destinations', name: 'modifier_destinations', methods: ['PATCH'])]
    public function modifierDestinations(int $id, Request $request): JsonResponse
    {
        $visite = $this->visiteRepository->find($id);

        if (!$visite) {
            return $this->notFound('Visite introuvable.');
        }

        $data = json_decode($request->getContent(), true);

        if (empty($data['destinations']) || !is_array($data['destinations'])) {
            return $this->error('Au moins une destination est requise.');
        }

        try {
            $visite = $this->visiteService->modifierDestinations($visite, $data['destinations']);
            return $this->success($visite->jsonSerialize(), 'Destinations mises à jour avec succès.');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    #[Route('/{id}/reparti', name: 'reparti', methods: ['PATCH'])]
    public function marquerReparti(int $id): JsonResponse
    {
        $visite = $this->visiteRepository->find($id);

        if (!$visite) {
            return $this->notFound('Visite introuvable.');
        }

        $this->visiteService->marquerReparti($visite);

        return $this->success($visite->jsonSerialize(), 'Visiteur marqué comme reparti.');
    }

    #[Route('/{id}', name: 'supprimer', methods: ['DELETE'])]
    public function supprimer(int $id): JsonResponse
    {
        $visite = $this->visiteRepository->find($id);

        if (!$visite) {
            return $this->notFound('Visite introuvable.');
        }

        try {
            $this->visiteService->supprimerVisite($visite);
            return $this->success(null, 'Visite supprimée.', 200);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    #[Route('/marquer-tous-repartis', name: 'marquer_tous_repartis', methods: ['POST'])]
    #[IsGranted('ROLE_AGENT')]
    public function marquerTousRepartis(): JsonResponse
    {
        $count = $this->visiteService->marquerTousRepartis();

        return $this->success(
            ['visitesMarquees' => $count],
            $count === 0
                ? 'Aucune visite en cours à marquer.'
                : sprintf('%d visite(s) marquée(s) comme reparties.', $count)
        );
    }

    #[Route('/cloture-journee', name: 'cloture_journee', methods: ['POST'])]
    #[IsGranted('ROLE_AGENT')]
    public function clotureJournee(): JsonResponse
    {
        $count = $this->visiteService->clotureJournee();

        return $this->success(
            ['visitesClosees' => $count],
            $count === 0
                ? 'Aucune visite en cours à clôturer.'
                : sprintf('%d visite(s) clôturée(s) automatiquement.', $count)
        );
    }
}