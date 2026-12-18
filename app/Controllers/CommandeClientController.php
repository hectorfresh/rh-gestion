<?php namespace App\Controllers;

use App\Controllers\BaseController;

class CommandeClientController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\CommandeClientModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    public function index()
    {
        $this->init();

        $filtres = [
            'statut'      => $this->request->getGet('statut'),
            'client_id'   => $this->request->getGet('client_id'),
            'date_debut'  => $this->request->getGet('date_debut'),
            'date_fin'    => $this->request->getGet('date_fin'),
        ];

        $commandes = $this->model->lister($filtres);
        $clients = model('App\Models/ClientModel')->listActif();

        $data = [
            'titre'       => 'Commandes clients',
            'active'      => 'commande_client',
            'commandes'   => $commandes,
            'clients'     => $clients,
            'filtres'     => $filtres,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('commande_client/index', $data);
    }

    public function creer($devisId = null)
    {
        $this->init();

        $clients = model('App\Models\ClientModel')->listActif();
        $articles = model('App\Models\ArticleModel')->where('actif', 1)->orderBy('libelle')->findAll();

        $data = [
            'titre'       => 'Nouvelle commande client',
            'active'      => 'commande_client',
            'clients'     => $clients,
            'articles'    => $articles,
            'devisId'     => $devisId,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        if ($devisId) {
            $devisModel = new \App\Models\DevisModel();
            $devis = $devisModel->find($devisId);
            if ($devis) {
                $data['devis'] = $devis;
                $data['lignesDevis'] = $devisModel->getLignes($devisId);
            }
        }

        return $this->vue('commande_client/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'client_id'               => 'integer|required',
            'date_commande'           => 'required|valid_date[Y-m-d]',
            'date_livraison_souhaitee'=> 'valid_date[Y-m-d]',
            'lignes'                  => 'array|required',
            'utilisateur_id'          => 'integer|required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond(['status' => 'error', 'message' => $this->validator->getErrors()], 422);
        }

        $lignesVar = $this->request->getVar('lignes');
        $lignes = [];
        foreach ($lignesVar as $l) {
            $qte = (int) ($l['quantite'] ?? 0);
            if ($qte <= 0) continue;
            $lignes[] = [
                'article_id'      => (int) $l['article_id'],
                'quantite'        => $qte,
                'prix_unitaire'   => (float) $l['prix_unitaire'],
                'remise_pourcent' => (float) ($l['remise_pourcent'] ?? 0),
                'taux_tva'        => (float) ($l['taux_tva'] ?? 20.0)
            ];
        }

        if (empty($lignes)) {
            return $this->respond(['status' => 'error', 'message' => 'Aucune ligne valide'], 422);
        }

        try {
            $result = $this->model->creerComplet([
                'client_id'               => (int) $this->request->getVar('client_id'),
                'devis_id'                => (int) ($this->request->getVar('devis_id') ?? 0) ?: null,
                'date_commande'           => $this->request->getVar('date_commande'),
                'date_livraison_souhaitee'=> $this->request->getVar('date_livraison_souhaitee'),
                'utilisateur_id'          => (int) $this->request->getVar('utilisateur_id'),
                'commentaire'             => $this->request->getVar('commentaire')
            ], $lignes);

            return $this->respond([
                'status' => 'success',
                'message' => 'Commande client #' . $result['commande_id'] . ' créée avec réservation stock.',
                'commande_id' => $result['commande_id']
            ], 201);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            log_message('error', 'Erreur commande client: ' . $e->getMessage());
            return $this->respond(['status' => 'error', 'message' => 'Erreur serveur'], 500);
        }
    }

    public function show($commandeId)
    {
        $this->init();

        $commande = $this->model->detail($commandeId);
        if (!$commande) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Commande introuvable');
        }

        $data = [
            'titre'       => 'Commande #' . $commandeId,
            'active'      => 'commande_client',
            'commande'    => $commande,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('commande_client/show', $data);
    }

    public function annuler($commandeId)
    {
        $this->init();

        $motif = $this->request->getVar('motif');
        if (empty($motif)) {
            return $this->respond(['status' => 'error', 'message' => 'Motif obligatoire'], 422);
        }

        try {
            $this->model->annuler($commandeId, $this->userId, $motif);
            return $this->respond(['status' => 'success', 'message' => 'Commande annulée, stock libéré']);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    // API pour créer livraison
    public function getLignesPourLivraison($commandeId)
    {
        $this->init();
        $lignes = $this->model->getLignesPourLivraison($commandeId);
        return $this->respond(['status' => 'success', 'lignes' => $lignes]);
    }

    // API pour créer facture
    public function getLignesPourFacturation($commandeId)
    {
        $this->init();
        $lignes = $this->model->getLignesPourFacturation($commandeId);
        return $this->respond(['status' => 'success', 'lignes' => $lignes]);
    }
}