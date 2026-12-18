<?php namespace App\Controllers;

use App\Controllers\BaseController;

class InventaireController extends BaseController
{
    protected $inventaireModel;
    protected $ligneModel;
    protected $stockService;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->inventaireModel = new \App\Models\InventaireModel();
        $this->ligneModel = new \App\Models\InventaireLigneModel();
        $this->stockService = new \App\Services\StockService();
        $this->userId = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    /**
     * Liste des inventaires
     */
    public function index()
    {
        $this->init();

        $filtres = [
            'statut'      => $this->request->getGet('statut'),
            'magasin_id'  => $this->request->getGet('magasin_id'),
            'date_debut'  => $this->request->getGet('date_debut'),
            'date_fin'    => $this->request->getGet('date_fin')
        ];

        $inventaires = $this->inventaireModel->lister($filtres);
        $magasins = (new \App\Models\MagasinModel())->listActif();

        $data = [
            'titre'        => 'Inventaires',
            'active'       => 'inventaire',
            'inventaires'  => $inventaires,
            'magasins'     => $magasins,
            'filtres'      => $filtres,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('inventaire/index', $data);
    }

    /**
     * Créer un nouvel inventaire
     */
    public function creer()
    {
        $this->init();

        $magasins = (new \App\Models\MagasinModel())->listActif();

        $data = [
            'titre'       => 'Nouvel inventaire',
            'active'      => 'inventaire',
            'magasins'    => $magasins,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('inventaire/creer', $data);
    }

    /**
     * Enregistrer un inventaire
     */
    public function store()
    {
        $this->init();

        $rules = [
            'magasin_id'     => 'integer|required',
            'date_inventaire'=> 'required|valid_date',
            'aveugle'        => 'in_list[0,1]',
            'commentaire'    => 'max_length[1000]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $inventaireId = $this->inventaireModel->creer([
            'magasin_id'      => (int) $this->request->getVar('magasin_id'),
            'date_inventaire' => $this->request->getVar('date_inventaire'),
            'aveugle'         => (bool) $this->request->getVar('aveugle'),
            'commentaire'     => $this->request->getVar('commentaire'),
            'cree_par'        => $this->userId
        ]);

        // Pré-remplir les lignes avec le stock théorique (si pas aveugle)
        if (!$this->request->getVar('aveugle')) {
            $this->preRemplirLignes($inventaireId, (int) $this->request->getVar('magasin_id'));
        }

        return $this->respond([
            'status'       => 'success',
            'message'      => 'Inventaire #' . $inventaireId . ' créé.',
            'inventaire_id'=> $inventaireId
        ], 201);
    }

    /**
     * Pré-remplir les lignes d'inventaire avec le stock théorique actuel
     */
    private function preRemplirLignes(int $inventaireId, int $magasinId): void
    {
        $stockService = $this->stockService;
        $articles = $stockService->stockParMagasin(0); // Tous les articles du magasin

        // Récupérer tous les articles qui ont du stock dans ce magasin
        $lots = $stockService->stockLotModel->db->table('stock_lot sl')
            ->select('sl.article_id, a.code, a.libelle AS designation, a.unite_mesure, SUM(sl.quantite) as theorique')
            ->join('article a', 'a.id = sl.article_id')
            ->where('sl.magasin_id', $magasinId)
            ->whereIn('sl.statut', ['DISPONIBLE', 'QUARANTaine'])
            ->groupBy('sl.article_id, a.code, a.libelle, a.unite_mesure')
            ->having('theorique >', 0)
            ->findAll();

        foreach ($lots as $lot) {
            $this->ligneModel->enregistrerComptage(
                $inventaireId,
                $magasinId,
                (int) $lot['article_id'],
                (int) $lot['theorique'], // Physique = théorique par défaut
                (int) $lot['theorique']
            );
        }
    }

    /**
     * Afficher l'inventaire pour comptage
     */
    public function comptage($inventaireId)
    {
        $this->init();

        $inventaire = $this->inventaireModel->detailAvecLignes($inventaireId);
        if (!$inventaire) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Inventaire introuvable');
        }

        // Recalculer théorique à la volée
        $lignes = $this->ligneModel->lignesAvecTheorique($inventaireId, $inventaire['aveugle']);

        $data = [
            'titre'        => 'Comptage - Inventaire #' . $inventaireId,
            'active'       => 'inventaire',
            'inventaire'   => $inventaire,
            'lignes'       => $lignes,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('inventaire/comptage', $data);
    }

    /**
     * Enregistrer un comptage (AJAX)
     */
    public function enregistrerComptage()
    {
        $this->init();

        $rules = [
            'inventaire_id' => 'integer|required',
            'article_id'    => 'integer|required',
            'magasin_id'    => 'integer|required',
            'quantite_physique' => 'integer|required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $inventaireId = (int) $this->request->getVar('inventaire_id');
        $articleId    = (int) $this->request->getVar('article_id');
        $magasinId    = (int) $this->request->getVar('magasin_id');
        $physique     = (int) $this->request->getVar('quantite_physique');

        $inventaire = $this->inventaireModel->find($inventaireId);
        $theorique = 0;

        if (!$inventaire['aveugle']) {
            // Calculer théorique à partir des lots
            $row = $this->stockService->stockLotModel->db->table('stock_lot')
                ->selectSum('quantite')
                ->where('article_id', $articleId)
                ->where('magasin_id', $magasinId)
                ->whereIn('statut', ['DISPONIBLE', 'QUARANTaine'])
                ->get()->getRowArray();
            $theorique = (int) ($row['quantite'] ?? 0);
        }

        $ligneId = $this->ligneModel->enregistrerComptage($inventaireId, $magasinId, $articleId, $physique, $theorique);

        return $this->respond([
            'status'     => 'success',
            'message'    => 'Comptage enregistré',
            'ligne_id'   => $ligneId,
            'ecart'      => $physique - $theorique
        ]);
    }

    /**
     * Rapprochement : afficher les écarts pour approbation
     */
    public function rapprochement($inventaireId)
    {
        $this->init();

        $inventaire = $this->inventaireModel->detailAvecLignes($inventaireId);
        if (!$inventaire) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Inventaire introuvable');
        }

        $lignes = $this->ligneModel->lignesAvecTheorique($inventaireId, $inventaire['aveugle']);
        $lignesEcart = array_filter($lignes, function($l) { return (int) $l['ecart'] !== 0; });

        $data = [
            'titre'          => 'Rapprochement - Inventaire #' . $inventaireId,
            'active'         => 'inventaire',
            'inventaire'     => $inventaire,
            'lignes'         => $lignes,
            'lignes_ecart'   => $lignesEcart,
            'currentUser'    => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('inventaire/rapprochement', $data);
    }

    /**
     * Approuver l'inventaire (déclenche les ajustements via StockService)
     */
    public function approuver($inventaireId)
    {
        $this->init();

        $inventaire = $this->inventaireModel->find($inventaireId);
        if (!$inventaire) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Inventaire introuvable');
        }

        if ($inventaire['statut'] !== 'EN_COURS') {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Inventaire déjà traité'
            ], 422);
        }

        // Récupérer les lignes avec écart
        $lignesEcart = $this->ligneModel->lignesAvecEcart($inventaireId);

        // Pour chaque ligne, vérifier si approbation nécessaire
        $seuilApprobation = $this->getSeuilApprobationInventaire();

        $ajustements = [];
        $erreurs = [];

        foreach ($lignesEcart as $ligne) {
            $ecart = (int) $ligne['ecart'];
            $valeurEcart = abs($ecart) * (float) ($this->getPrixReference($ligne['article_id']) ?? 1);

            // Déterminer l'action sur la quarantaine si applicable
            $actionQuarantaine = $ligne['action_quarantaine'] ?? null;
            $motifEcart = $ligne['motif_ecart'] ?? 'Inventaire';

            try {
                if ($valeurEcart > $seuilApprobation && empty($ligne['valide_par'])) {
                    // Nécessite approbation - on ne fait pas l'ajustement maintenant
                    $erreurs[] = "Ligne {$ligne['code']} - {$ligne['designation']} : écart de {$ecart} (valeur: " . number_format($valeurEcart, 2) . ") nécessite approbation";
                    continue;
                }

                // Effectuer l'ajustement via StockService
                $result = $this->stockService->ajusterInventaire([
                    'article_id'          => $ligne['article_id'],
                    'magasin_id'          => $ligne['magasin_id'],
                    'ecart'               => $ecart,
                    'inventaire_id'       => $inventaireId,
                    'inventaire_ligne_id' => $ligne['id'],
                    'approbation_id'      => $ligne['valide_par'] ?? 0,
                    'utilisateur_id'      => $this->userId
                ]);

                $ajustements[] = $result;

                // Marquer la ligne comme validée
                $this->ligneModel->validerLigne($ligne['id'], $this->userId, $actionQuarantaine, $motifEcart);

                // Traiter la quarantaine si action demandée
                if ($actionQuarantaine) {
                    $this->traiterActionQuarantaine($ligne, $actionQuarantaine, $motifEcart);
                }

            } catch (\Throwable $e) {
                $erreurs[] = "Erreur sur {$ligne['designation']}: " . $e->getMessage();
            }
        }

        // Si pas d'erreurs bloquantes, approuver l'inventaire
        if (empty($erreurs)) {
            $this->inventaireModel->changerStatut($inventaireId, 'APPROUVE', $this->userId);

            return $this->respond([
                'status'      => 'success',
                'message'     => 'Inventaire approuvé. ' . count($ajustements) . ' ajustement(s) effectué(s).',
                'ajustements' => $ajustements
            ]);
        } else {
            return $this->respond([
                'status'  => 'partial',
                'message' => 'Approbation partielle - certaines lignes nécessitent une approbation',
                'erreurs' => $erreurs,
                'ajustements' => $ajustements
            ], 200);
        }
    }

    /**
     * Traiter une action sur la quarantaine (libérer, retour fournisseur, rebut)
     */
    private function traiterActionQuarantaine(array $ligne, string $action, string $motif): void
    {
        // Trouver le lot en quarantaine pour cet article/magasin
        $lot = $this->stockService->stockLotModel->db->table('stock_lot')
            ->where('article_id', $ligne['article_id'])
            ->where('magasin_id', $ligne['magasin_id'])
            ->where('statut', 'QUARANTaine')
            ->get()->getRowArray();

        if (!$lot) return;

        switch ($action) {
            case 'LIBERER':
                $this->stockService->libererQuarantaine([
                    'lot_id'       => $lot['id'],
                    'utilisateur_id' => $this->userId,
                    'decision_id'  => 0 // Inventaire
                ]);
                break;

            case 'RETOUR_FOURNISSEUR':
                // Nécessite un retour fournisseur déjà créé
                // On signale juste qu'il faut le faire
                break;

            case 'REBUT':
                // Nécessite approbation - sera géré séparément
                break;
        }
    }

    private function getSeuilApprobationInventaire(): float
    {
        // À configurer - par défaut 10000 Ar
        $row = $this->inventaireModel->db->table('parametre')
            ->where('cle', 'seuil_approbation_inventaire')
            ->get()->getRowArray();
        return $row ? (float) $row['valeur'] : 10000.0;
    }

    private function getPrixReference(int $articleId): ?float
    {
        $row = $this->stockService->articleModel->find($articleId);
        return $row ? (float) ($row['prix_reference'] ?? 0) : null;
    }
}