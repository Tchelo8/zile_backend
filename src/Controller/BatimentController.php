<?php

namespace App\Controller;

use App\Entity\Bureau;
use App\Entity\Direction;
use App\Entity\Etage;
use App\Repository\BureauRepository;
use App\Repository\DirectionRepository;
use App\Repository\EtageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('api/batiment', name: 'api_batiment_')]
class BatimentController extends AbstractApiController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EtageRepository        $etageRepository,
        private readonly DirectionRepository    $directionRepository,
        private readonly BureauRepository       $bureauRepository,
    ) {}

    // ─── ÉTAGES ──────────────────────────────────────────────

    #[Route('/etages', name: 'etages_list', methods: ['GET'])]
    
    public function etages(): JsonResponse
    {
        $etages = $this->etageRepository->findAllActifs();
        return $this->success(array_map(fn(Etage $e) => $e->jsonSerialize(), $etages));
    }

    #[Route('/etages/create', name: 'etages_create', methods: ['POST'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function createEtage(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (empty($data['nom'])) {
            return $this->error('Le nom de l\'étage est obligatoire.');
        }

        $etage = new Etage();
        $etage->setNom($data['nom']);
        $etage->setOrdre($data['ordre'] ?? 0);

        $this->em->persist($etage);
        $this->em->flush();

        return $this->success($etage->jsonSerialize(), 'Étage créé.', 201);
    }

    #[Route('/etages/{id}', name: 'etages_update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function updateEtage(int $id, Request $request): JsonResponse
    {
        $etage = $this->etageRepository->find($id);

        if (!$etage) {
            return $this->notFound('Étage introuvable.');
        }

        $data = json_decode($request->getContent(), true) ?? [];

        if (array_key_exists('nom', $data)) {
            if (trim((string) $data['nom']) === '') {
                return $this->error('Le nom de l\'étage est obligatoire.');
            }
            $etage->setNom(trim($data['nom']));
        }

        if (array_key_exists('ordre', $data)) {
            if (!is_numeric($data['ordre'])) {
                return $this->error('L\'ordre doit être un nombre.');
            }
            $etage->setOrdre((int) $data['ordre']);
        }

        $this->em->flush();

        return $this->success($etage->jsonSerialize(), 'Étage mis à jour.');
    }

    #[Route('/etages/{id}', name: 'etages_delete', methods: ['DELETE'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function deleteEtage(int $id): JsonResponse
    {
        $etage = $this->etageRepository->find($id);

        if (!$etage) {
            return $this->notFound('Étage introuvable.');
        }

        $etage->setActif(false);
        $this->em->flush();

        return $this->success(null, 'Étage désactivé.');
    }

    // ─── DIRECTIONS ───────────────────────────────────────────

    #[Route('/directions', name: 'directions_list', methods: ['GET'])]
    
    public function directions(): JsonResponse
    {
        $directions = $this->directionRepository->findAllActives();
        return $this->success(array_map(fn(Direction $d) => $d->jsonSerialize(), $directions));
    }

    #[Route('/directions', name: 'directions_create', methods: ['POST'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function createDirection(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (empty($data['nom'])) {
            return $this->error('Le nom de la direction est obligatoire.');
        }

        $direction = new Direction();
        $direction->setNom($data['nom']);

        // Associer les étages
        if (!empty($data['etageIds'])) {
            foreach ($data['etageIds'] as $etageId) {
                $etage = $this->etageRepository->find($etageId);
                if ($etage) {
                    $direction->addEtage($etage);
                }
            }
        }

        $this->em->persist($direction);
        $this->em->flush();

        return $this->success($direction->jsonSerialize(), 'Direction créée.', 201);
    }

    #[Route('/directions/{id}', name: 'directions_update', methods: ['PUT'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function updateDirection(int $id, Request $request): JsonResponse
    {
        $direction = $this->directionRepository->find($id);

        if (!$direction) {
            return $this->notFound('Direction introuvable.');
        }

        $data = json_decode($request->getContent(), true);

        if (!empty($data['nom'])) {
            $direction->setNom($data['nom']);
        }

        $this->em->flush();

        return $this->success($direction->jsonSerialize(), 'Direction mise à jour.');
    }

    #[Route('/directions/{id}', name: 'directions_delete', methods: ['DELETE'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function deleteDirection(int $id): JsonResponse
    {
        $direction = $this->directionRepository->find($id);

        if (!$direction) {
            return $this->notFound('Direction introuvable.');
        }

        $direction->setActif(false);
        $this->em->flush();

        return $this->success(null, 'Direction désactivée.');
    }

    // ─── BUREAUX ──────────────────────────────────────────────

    #[Route('/directions/{id}/bureaux', name: 'bureaux_list', methods: ['GET'])]
    public function bureaux(int $id): JsonResponse
    {
        $bureaux = $this->bureauRepository->findByDirection($id);
        return $this->success(array_map(fn(Bureau $b) => $b->jsonSerialize(), $bureaux));
    }

    #[Route('/directions/{id}/bureaux', name: 'bureaux_create', methods: ['POST'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function createBureau(int $id, Request $request): JsonResponse
    {
        $direction = $this->directionRepository->find($id);

        if (!$direction) {
            return $this->notFound('Direction introuvable.');
        }

        $data = json_decode($request->getContent(), true);

        foreach (['type', 'libelle', 'etageId'] as $field) {
            if (empty($data[$field])) {
                return $this->error("Le champ '$field' est obligatoire.");
            }
        }

        // Mapping des types frontend vers backend
        $typeMapping = [
            'directeur'    => Bureau::TYPE_BUREAU_DIRECTEUR,
            'adjoint'      => Bureau::TYPE_BUREAU_ADJOINT,
            'chef_service' => Bureau::TYPE_BUREAU_CHEF_SVC,
            'pool'         => Bureau::TYPE_POOL_AGENTS,
            'secretariat'  => Bureau::TYPE_SECRETARIAT,
        ];

        $type = $typeMapping[strtolower($data['type'])] ?? $data['type'];

        if (!array_key_exists($type, Bureau::TYPES)) {
            return $this->error('Type de bureau invalide.');
        }

        $etage = $this->etageRepository->find($data['etageId']);
        if (!$etage) {
            return $this->notFound('Étage introuvable.');
        }

        $bureau = new Bureau();
        $bureau->setDirection($direction);
        $bureau->setEtage($etage);
        $bureau->setType($type);
        $bureau->setLibelle($data['libelle']);
        $bureau->setNumeroPorporte($data['numeroPorporte'] ?? null);

        $this->em->persist($bureau);
        $this->em->flush();

        return $this->success($bureau->jsonSerialize(), 'Bureau créé.', 201);
    }

    #[Route('/bureaux/{id}', name: 'bureaux_update', methods: ['PUT'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function updateBureau(int $id, Request $request): JsonResponse
    {
        $bureau = $this->bureauRepository->find($id);

        if (!$bureau) {
            return $this->notFound('Bureau introuvable.');
        }

        $data = json_decode($request->getContent(), true);

        // Mapping pour type
        if (!empty($data['type'])) {
            $typeMapping = [
                'directeur'    => Bureau::TYPE_BUREAU_DIRECTEUR,
                'adjoint'      => Bureau::TYPE_BUREAU_ADJOINT,
                'chef_service' => Bureau::TYPE_BUREAU_CHEF_SVC,
                'pool'         => Bureau::TYPE_POOL_AGENTS,
                'secretariat'  => Bureau::TYPE_SECRETARIAT,
            ];

            $type = $typeMapping[strtolower($data['type'])] ?? $data['type'];

            if (array_key_exists($type, Bureau::TYPES)) {
                $bureau->setType($type);
            }
        }

        if (!empty($data['libelle'])) {
            $bureau->setLibelle($data['libelle']);
        }

        if (array_key_exists('numeroPorporte', $data)) {
            $bureau->setNumeroPorporte($data['numeroPorporte'] ?: null);
        }

        if (!empty($data['etageId'])) {
            $etage = $this->etageRepository->find($data['etageId']);
            if ($etage) {
                $bureau->setEtage($etage);
            }
        }

        $this->em->flush();

        return $this->success($bureau->jsonSerialize(), 'Bureau mis à jour.');
    }

    #[Route('/bureaux/{id}', name: 'bureaux_delete', methods: ['DELETE'])]
    #[IsGranted('GERER_STRUCTURE')]
    public function deleteBureau(int $id): JsonResponse
    {
        $bureau = $this->bureauRepository->find($id);

        if (!$bureau) {
            return $this->notFound('Bureau introuvable.');
        }

        $bureau->setActif(false);
        $this->em->flush();

        return $this->success(null, 'Bureau désactivé.');
    }

    // ─── IMPORT EXCEL ─────────────────────────────────────────

    #[Route('/import', name: 'batiment_import', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function import(Request $request): JsonResponse
    {
        $lignes = json_decode($request->getContent(), true);

        if (!is_array($lignes) || empty($lignes)) {
            return $this->error('Format invalide : tableau JSON attendu.');
        }

        // ── Précharger les étages et directions existants ──
        $etagesCache = [];
        foreach ($this->etageRepository->findAll() as $etage) {
            $etagesCache[strtolower(trim($etage->getNom()))] = $etage;
        }

        $directionsCache = [];
        foreach ($this->directionRepository->findAll() as $direction) {
            $directionsCache[strtolower(trim($direction->getNom()))] = $direction;
        }

        // ── Passe 1 : créer les étages et directions manquants ──
        foreach ($lignes as $ligne) {
            $etageNom     = trim((string) ($ligne['etage'] ?? ''));
            $directionNom = trim((string) ($ligne['direction'] ?? ''));

            if (!$etageNom || !$directionNom) {
                continue;
            }

            $etageKey = strtolower($etageNom);
            if (!isset($etagesCache[$etageKey])) {
                $etage = new Etage();
                $etage->setNom($etageNom);
                $etage->setOrdre($this->detecterOrdreEtage($etageNom));
                $this->em->persist($etage);
                $etagesCache[$etageKey] = $etage;
            }

            $dirKey = strtolower($directionNom);
            if (!isset($directionsCache[$dirKey])) {
                $direction = new Direction();
                $direction->setNom($directionNom);
                $this->em->persist($direction);
                $directionsCache[$dirKey] = $direction;
            }
        }

        $this->em->flush(); // Les étages/directions ont maintenant des IDs

        // ── Passe 2 : créer les bureaux ──
        $bureauCache = []; // éviter les doublons intra-import
        $crees    = 0;
        $doublons = 0;
        $erreurs  = [];

        foreach ($lignes as $i => $ligne) {
            $etageNom      = trim((string) ($ligne['etage'] ?? ''));
            $directionNom  = trim((string) ($ligne['direction'] ?? ''));
            $bureauLibelle = trim((string) ($ligne['bureau'] ?? ''));
            $numeroPorporte = isset($ligne['numeroPorporte']) ? trim((string) $ligne['numeroPorporte']) : null;

            if (!$etageNom || !$directionNom || !$bureauLibelle) {
                $erreurs[] = 'Ligne ' . ($i + 1) . ' : données incomplètes.';
                continue;
            }

            $etage     = $etagesCache[strtolower($etageNom)] ?? null;
            $direction = $directionsCache[strtolower($directionNom)] ?? null;

            if (!$etage || !$direction) {
                $erreurs[] = 'Ligne ' . ($i + 1) . ' : étage ou direction introuvable.';
                continue;
            }

            // Doublon intra-import
            $bureauKey = strtolower($directionNom . '|' . $bureauLibelle);
            if (isset($bureauCache[$bureauKey])) {
                $doublons++;
                continue;
            }

            // Doublon en base
            $existant = $this->bureauRepository->findOneBy([
                'direction' => $direction,
                'libelle'   => $bureauLibelle,
            ]);
            if ($existant) {
                $doublons++;
                $bureauCache[$bureauKey] = true;
                continue;
            }

            $bureau = new Bureau();
            $bureau->setDirection($direction);
            $bureau->setEtage($etage);
            $bureau->setType($this->detecterTypeBureau($bureauLibelle));
            $bureau->setLibelle($bureauLibelle);
            $bureau->setNumeroPorporte($numeroPorporte ?: null);

            $this->em->persist($bureau);
            $bureauCache[$bureauKey] = true;
            $crees++;
        }

        $this->em->flush();

        return $this->success([
            'crees'    => $crees,
            'doublons' => $doublons,
            'erreurs'  => $erreurs,
        ], "Import terminé : $crees bureau(x) créé(s), $doublons doublon(s) ignoré(s).");
    }

    // ── Helpers ───────────────────────────────────────────────

    private function detecterOrdreEtage(string $nom): int
    {
        $upper = strtoupper(trim($nom));
        if (str_contains($upper, 'REZ') || str_contains($upper, 'RDC')) {
            return 0;
        }
        if (preg_match('/(\d+)/', $upper, $matches)) {
            return (int) $matches[1];
        }
        return 99;
    }

    private function detecterTypeBureau(string $libelle): string
    {
        $upper = strtoupper(trim($libelle));

        if (str_starts_with($upper, 'POOL'))         return Bureau::TYPE_POOL_AGENTS;
        if (str_starts_with($upper, 'CS '))          return Bureau::TYPE_BUREAU_CHEF_SVC;
        if (preg_match('/^DA\d*\s/i', $upper))       return Bureau::TYPE_BUREAU_ADJOINT;
        if (str_starts_with($upper, 'BUREAU'))       return Bureau::TYPE_BUREAU_DIRECTEUR;
        if (str_starts_with($upper, 'SECRETARIAT'))  return Bureau::TYPE_SECRETARIAT;

        return Bureau::TYPE_POOL_AGENTS; // fallback
    }
}
