<?php namespace App\Controllers;

use App\Controllers\BaseController;

class DevisController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\DevisModel();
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

        $devis = $this->model->lister($filtres);
        $clients = model('App\Models/ClientModel')->listActif();

        $data = [
            'titre'       => 'Devis clients',
            'active'      => 'devis',
            'devis'       => $devis,
            'clients'     => $clients,
            'filtres'     => $filtres,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('devis/index', $data);
    }

    public function creer()
    {
        $this->init();

        $clients = model('App\Models/ClientModel')->listActif();
        $articles = model('App\Models/ArticleModel')->where('actif', 1)->orderBy('libelle')->findAll();

        $data = [
            'titre'       => 'Nouveau devis',
            'active'      => 'devis',
            'clients'     => $clients,
            'articles'    => $articles,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('devis/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'client_id'    => 'integer|required',
            'date_devis'   => 'required|valid_date[Y-m-d]',
            'date_validite'=> 'required|valid_date[Y-m-d]',
            'lignes'       => 'array|required',
            'utilisateur_id'=> 'integer|required'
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
                'client_id'     => (int) $this->request->getVar('client_id'),
                'date_devis'    => $this->request->getVar('date_devis'),
                'date_validite' => $this->request->getVar('date_validite'),
                'utilisateur_id'=> (int) $this->request->getVar('utilisateur_id'),
                'commentaire'   => $this->request->getVar('commentaire'),
                'statut'        => 'BROUILLON'
            ], $lignes);

            return $this->respond([
                'status' => 'success',
                'message' => 'Devis #' . $result['devis_id'] . ' créé (réf: ' . $result['reference'] . ')',
                'devis_id' => $result['devis_id']
            ], 201);
        } catch (\Throwable $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function show($devisId)
    {
        $this->init();

        $devis = $this->model->find($devisId);
        if (!$devis) throw new \CodeIgniter\Exceptions\PageNotFoundException('Devis introuvable');

        $lignes = $this->model->getLignes($devisId);
        $client = model('App\Models/ClientModel')->find($devis['client_id']);

        $data = [
            'titre'       => 'Devis #' . $devisId,
            'active'      => 'devis',
            'devis'       => $devis,
            'lignes'      => $lignes,
            'client'      => $client,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('devis/show', $data);
    }

    public function envoyer($devisId)
    {
        $this->init();

        $devis = $this->model->find($devisId);
        if (!$devis) throw new \CodeIgniter\Exceptions\PageNotFoundException('Devis introuvable');
        if ($devis['statut'] !== 'BROUILLON') {
            return $this->respond(['status' => 'error', 'message' => 'Seuls les brouillons peuvent être envoyés'], 422);
        }

        $this->model->update($devisId, ['statut' => 'ENVOYE']);
        return $this->respond(['status' => 'success', 'message' => 'Devis envoyé au client']);
    }

    public function accepter($devisId)
    {
        $this->init();

        try {
            $result = $this->model->accepter($devisId, $this->userId);
            return $this->respond([
                'status' => 'success',
                'message' => 'Devis accepté. Commande client #' . $result['commande_id'] . ' créée.',
                'commande_id' => $result['commande_id']
            ]);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    public function refuser($devisId)
    {
        $this->init();

        $devis = $this->model->find($devisId);
        if (!$devis) throw new \CodeIgniter\Exceptions\PageNotFoundException('Devis introuvable');

        $this->model->update($devisId, ['statut' => 'REFUSE']);
        return $this->respond(['status' => 'success', 'message' => 'Devis refusé']);
    }
}