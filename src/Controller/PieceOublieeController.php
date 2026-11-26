<?php

namespace App\Controller;

use App\Entity\PieceOubliee;
use App\Entity\User;
use App\Repository\PieceOublieeRepository;
use App\Service\PieceOublieeService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/api/pieces-oubliees', name: 'api_pieces_oubliees_')]
class PieceOublieeController extends AbstractApiController
{
    public function __construct(
        private readonly PieceOublieeService    $pieceOublieeService,
        private readonly PieceOublieeRepository $pieceOublieeRepository,
        private readonly SluggerInterface       $slugger,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $pieces = $this->pieceOublieeService->listerNonRecuperees();
        return $this->success(array_map(fn(PieceOubliee $p) => $p->jsonSerialize(), $pieces));
    }

    #[Route('/recherche', name: 'search', methods: ['GET'])]
    public function recherche(Request $request): JsonResponse
    {
        $query = $request->query->get('q', '');

        if (strlen($query) < 2) {
            return $this->error('La recherche doit contenir au moins 2 caractères.');
        }

        $pieces = $this->pieceOublieeService->rechercher($query);
        return $this->success(array_map(fn(PieceOubliee $p) => $p->jsonSerialize(), $pieces));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (empty($data['visiteId'])) {
            return $this->error('L\'ID de la visite est obligatoire.');
        }

        try {
            $piece = $this->pieceOublieeService->signalerPieceOubliee($data['visiteId']);
            return $this->success($piece->jsonSerialize(), 'Pièce oubliée signalée avec succès.');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('Erreur lors de la création de la pièce oubliée.');
        }
    }

    #[Route('/{id}/rangement', name: 'rangement', methods: ['PATCH'])]
    public function renseignerRangement(int $id, Request $request): JsonResponse
    {
        $piece = $this->pieceOublieeRepository->find($id);

        if (!$piece) {
            return $this->notFound('Pièce oubliée introuvable.');
        }

        $data = json_decode($request->getContent(), true);

        if (empty($data['carton']) || empty($data['numeroEnveloppe'])) {
            return $this->error('Le carton et le numéro d\'enveloppe sont obligatoires.');
        }

        $this->pieceOublieeService->renseignerRangement($piece, $data['carton'], $data['numeroEnveloppe']);

        return $this->success($piece->jsonSerialize(), 'Rangement mis à jour.');
    }

    #[Route('/{id}/contact', name: 'contact', methods: ['POST'])]
    public function enregistrerContact(int $id, Request $request, #[CurrentUser] User $agent): JsonResponse
    {
        $piece = $this->pieceOublieeRepository->find($id);

        if (!$piece) {
            return $this->notFound('Pièce oubliée introuvable.');
        }

        $data = json_decode($request->getContent(), true);

        if (empty($data['statutContact'])) {
            return $this->error('Le statut de contact est obligatoire.');
        }

        $rappel = $this->pieceOublieeService->enregistrerTentativeContact(
            piece: $piece,
            statutContact: $data['statutContact'],
            agent: $agent,
            note: $data['note'] ?? null,
        );

        return $this->success($piece->jsonSerialize(), 'Tentative de contact enregistrée.');
    }

    #[Route('/{id}/recuperer', name: 'recuperer', methods: ['PUT'])]
    public function marquerRecuperee(int $id, Request $request): JsonResponse
    {
        $piece = $this->pieceOublieeRepository->find($id);

        if (!$piece) {
            return $this->notFound('Pièce oubliée introuvable.');
        }

        if ($piece->isRecuperee()) {
            return $this->error('Cette pièce a déjà été récupérée.');
        }

        $data = json_decode($request->getContent(), true);

        // Validation des données de base
        if (empty($data['recuperePar'])) {
            return $this->error('Le champ "récupéré par" est obligatoire.');
        }

        if (!in_array($data['recuperePar'], ['proprietaire', 'tiers'])) {
            return $this->error('Le champ "récupéré par" doit être "proprietaire" ou "tiers".');
        }

        // Stocker les informations de récupération
        $piece->setRecuperePar($data['recuperePar']);

        if ($data['recuperePar'] === 'tiers') {
            // Validation des données du tiers
            if (empty($data['tiersNom']) || empty($data['tiersPrenom'])) {
                return $this->error('Le nom et prénom du tiers sont obligatoires.');
            }
            if (empty($data['tiersTypePiece']) || empty($data['tiersNumeroPiece'])) {
                return $this->error('Le type et numéro de pièce du tiers sont obligatoires.');
            }

            $piece->setTiersNom($data['tiersNom']);
            $piece->setTiersPrenom($data['tiersPrenom']);
            $piece->setTiersTypePiece($data['tiersTypePiece']);
            $piece->setTiersNumeroPiece($data['tiersNumeroPiece']);
        }

        // Marquer comme récupérée
        $this->pieceOublieeService->marquerRecuperee($piece);

        return $this->success($piece->jsonSerialize(), 'Pièce marquée comme récupérée.');
    }

    #[Route('/{id}/recuperer', name: 'recuperer_procuration', methods: ['POST'])]
    public function marquerRecupereeAvecProcuration(int $id, Request $request): JsonResponse
    {
        $piece = $this->pieceOublieeRepository->find($id);

        if (!$piece) {
            return $this->notFound('Pièce oubliée introuvable.');
        }

        if ($piece->isRecuperee()) {
            return $this->error('Cette pièce a déjà été récupérée.');
        }

        $data = [];
        if ($request->get('data') !== null) {
            $decoded = json_decode($request->get('data'), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        $data = array_merge($data, $request->request->all());

        // Validation des données de base
        if (empty($data['recuperePar']) || $data['recuperePar'] !== 'tiers') {
            return $this->error('Cette méthode est réservée à la récupération par un tiers.');
        }

        // Validation des données du tiers
        if (empty($data['tiersNom']) || empty($data['tiersPrenom'])) {
            return $this->error('Le nom et prénom du tiers sont obligatoires.');
        }
        if (empty($data['tiersTypePiece']) || empty($data['tiersNumeroPiece'])) {
            return $this->error('Le type et numéro de pièce du tiers sont obligatoires.');
        }

        // Gestion de l'upload de la procuration
        $uploadedFile = $request->files->get('procuration');
        $filename = null;

        if ($uploadedFile) {
            // Validation du fichier
            if (!$uploadedFile->isValid()) {
                return $this->error('Le fichier de procuration est invalide.');
            }

            // Générer un nom de fichier unique
            $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = strtolower($this->slugger->slug($originalFilename));
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $uploadedFile->getClientOriginalExtension();

            // Déplacer le fichier vers le répertoire de stockage
            $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/procurations';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            try {
                $uploadedFile->move($uploadDir, $newFilename);
                $filename = $newFilename;
            } catch (\Exception $e) {
                return $this->error('Erreur lors de l\'upload du fichier de procuration.');
            }
        }

        // Stocker les informations
        $piece->setRecuperePar($data['recuperePar']);
        $piece->setTiersNom($data['tiersNom']);
        $piece->setTiersPrenom($data['tiersPrenom']);
        $piece->setTiersTypePiece($data['tiersTypePiece']);
        $piece->setTiersNumeroPiece($data['tiersNumeroPiece']);
        if ($filename) {
            $piece->setProcurationFilename($filename);
        }

        // Marquer comme récupérée
        $this->pieceOublieeService->marquerRecuperee($piece);

        return $this->success($piece->jsonSerialize(), 'Pièce récupérée avec procuration enregistrée.');
    }

    #[Route('/recuperees', name: 'recuperees', methods: ['GET'])]
    public function recuperees(): JsonResponse
    {
        $pieces = $this->pieceOublieeService->listerRecuperees();
        return $this->success(array_map(fn(PieceOubliee $p) => $p->jsonSerialize(), $pieces));
    }

    #[Route('/rappels-jour', name: 'rappels_jour', methods: ['GET'])]
    public function rappelsDuJour(): JsonResponse
    {
        $pieces = $this->pieceOublieeService->getPiecesARappelerAujourdhui();
        return $this->success(array_map(fn(PieceOubliee $p) => $p->jsonSerialize(), $pieces));
    }
}