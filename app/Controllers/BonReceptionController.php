<?php namespace App\Controllers;

use App\Controllers\BaseController;

class BonReceptionController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\BonReceptionModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    /**
     * Formulaire de création de réception pour un BC
     * Affiche les lignes avec quantités cumulées
     */
    public function create($bonCommandeId)
    {
        $this->init();

        // Récupérer les lignes du BC avec cumuls
        $lignesBC = $this->model->getLignesPourSaisie($bonCommandeId);

        // Infos du BC
        $bc = $this->model->db->table('bon_commande bc')
            ->select('bc.*, f.nom AS fournisseur_nom, f.adresse AS fournisseur_adresse')
            ->join('fournisseur f', 'f.id = bc.fournisseur_id')
            ->where('bc.id', $bonCommandeId)
            ->get()->getRowArray();

        $data = [
            'titre'           => 'Nouvelle réception - BC #' . $bonCommandeId,
            'active'          => 'reception',
            'lignesBC'        => $lignesBC,
            'bonCommande'     => $bc,
            'bonCommandeId'   => $bonCommandeId,
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('reception/create', $data);
    }

    /**
     * Enregistrer une réception complète
     */
    public function store()
    {
        $this->init();

        $rules = [
            'bon_commande_id'      => 'integer|required',
            'date_reception'       => 'datetime|required',
            'numero_bl_fournisseur'=> 'max_length[50]',
            'lignes'               => 'array|required',
            'commentaire_reception'=> 'max_length[1000]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $bcId         = (int) $this->request->getVar('bon_commande_id');
        $dateReception = $this->request->getVar('date_reception');
        $numeroBL     = $this->request->getVar('numero_bl_fournisseur');
        $lignesVar    = $this->request->getVar('lignes');
        $commentaire  = $this->request->getVar('commentaire_reception');

        // Préparer les lignes avec infos produit
        $lignes = [];
        foreach ($lignesVar as $bclId => $l) {
            $qteRecue    = (int) ($l['quantite_recue'] ?? 0);
            $qteAcceptee = (int) ($l['quantite_acceptee'] ?? 0);
            $qteRefusee  = (int) ($l['quantite_refusee'] ?? 0);

            if ($qteRecue === 0) {
                continue; // Ignorer les lignes sans réception
            }

            // Récupérer le produit_id pour le mouvement de stock
            $bcl = $this->model->db->table('bon_commande_ligne')
                ->select('article_id, quantite_commandee')
                ->where('id', $bclId)
                ->get()->getRowArray();

            if (!$bcl) {
                return $this->respond([
                    'status'  => 'error',
                    'message' => 'Ligne BC introuvable : ' . $bclId
                ], 422);
            }

            $lignes[] = [
                'bon_commande_ligne_id' => $bclId,
                'produit_id'            => (int) $bcl['article_id'],
                'quantite_recue'        => $qteRecue,
                'quantite_acceptee'     => $qteAcceptee,
                'quantite_refusee'      => $qteRefusee,
                'quantite_commandee'    => (int) $bcl['quantite_commandee'],
                'motif_refus'           => $l['motif_refus'] ?? null
            ];
        }

        // Créer la réception
        $data = [
            'bon_commande_id'       => $bcId,
            'date_reception'        => $dateReception,
            'numero_bl_fournisseur' => $numeroBL,
            'utilisateur_id'        => $this->userId,
            'commentaire_reception' => $commentaire
        ];

        try {
            $result = $this->model->enregistrerReceptionComplete($data, $lignes);

            return $this->respond([
                'status'      => 'success',
                'message'     => 'Réception n°' . $result['reception_id'] . ' enregistrée.',
                'reception_id'=> $result['reception_id'],
                'statut'      => $result['statut'],
                'ral_total'   => $result['ral_total'],
                'anomalies'   => $result['anomalies']
            ], 201);
        } catch (\DomainException $e) {
            return $this->respond([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 422);
        } catch (\Throwable $e) {
            log_message('error', 'Erreur réception : ' . $e->getMessage());
            return $this->respond([
                'status'  => 'error',
                'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lister toutes les réceptions
     */
    public function index()
    {
        $this->init();

        $filtres = [
            'statut'         => $this->request->getGet('statut'),
            'date_debut'     => $this->request->getGet('date_debut'),
            'date_fin'       => $this->request->getGet('date_fin'),
            'fournisseur_id' => $this->request->getGet('fournisseur_id'),
            'numero_bl'      => $this->request->getGet('numero_bl')
        ];

        $receptions = $this->model->listerAvecFiltres($filtres);

        // Fournisseurs pour le filtre
        $fournisseurs = $this->model->db->table('fournisseur')
            ->where('actif', 1)
            ->orderBy('nom')
            ->get()->getResultArray();

        $data = [
            'titre'         => 'Réceptions',
            'active'        => 'reception',
            'receptions'    => $receptions,
            'fournisseurs'  => $fournisseurs,
            'filtres'       => $filtres,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('reception/index', $data);
    }

    /**
     * Afficher le détail d'une réception
     */
    public function show($receptionId)
    {
        $this->init();

        $reception = $this->model->detailReception($receptionId);
        if (!$reception) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Réception introuvable');
        }

        $lignes = $this->model->detailLignes($receptionId);
        $ral    = $this->model->calculerRALGlobal($reception['bon_commande_id']);

        $data = [
            'titre'         => 'Réception #' . $receptionId,
            'active'        => 'reception',
            'reception'     => $reception,
            'lignes'        => $lignes,
            'ral'           => $ral,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('reception/show', $data);
    }

    /**
     * Clôturer manuellement une réception
     */
    public function cloturer($receptionId)
    {
        $this->init();

        $motif = $this->request->getVar('motif');
        if (empty($motif)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Le motif de clôture est obligatoire'
            ], 422);
        }

        try {
            $this->model->cloturerManuellement($receptionId, $this->userId, $motif);

            return $this->respond([
                'status'  => 'success',
                'message' => 'Réception clôturée manuellement.'
            ]);
        } catch (\Throwable $e) {
            return $this->respond([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher le formulaire de création de réclamation depuis une ligne de réception
     */
    public function creerReclamation($receptionLigneId)
    {
        $this->init();

        // Rediriger vers le contrôleur de réclamation avec pré-remplissage
        return redirect()->to('/reclamation/create/' . $receptionLigneId);
    }
}