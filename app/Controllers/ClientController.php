<?php namespace App\Controllers;

use App\Controllers\BaseController;

class ClientController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\ClientModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    public function index()
    {
        $this->init();

        $filtres = [
            'actif' => $this->request->getGet('actif'),
        ];

        $clients = $this->model->avecEncours();

        $data = [
            'titre'       => 'Clients',
            'active'      => 'client',
            'clients'     => $clients,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('client/index', $data);
    }

    public function creer()
    {
        $this->init();

        $data = [
            'titre'       => 'Nouveau client',
            'active'      => 'client',
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('client/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'nom'                 => 'required|max_length[100]',
            'contact'             => 'max_length[100]',
            'email'               => 'valid_email|max_length[100]',
            'telephone'           => 'max_length[20]',
            'adresse'             => 'max_length[500]',
            'ville'               => 'max_length[100]',
            'code_postal'         => 'max_length[20]',
            'pays'                => 'max_length[50]',
            'tva_intra'           => 'max_length[30]',
            'plafond_credit'      => 'decimal',
            'conditions_paiement' => 'max_length[100]',
            'actif'               => 'in_list[0,1]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond(['status' => 'error', 'message' => $this->validator->getErrors()], 422);
        }

        $data = [
            'nom'                 => $this->request->getVar('nom'),
            'contact'             => $this->request->getVar('contact'),
            'email'               => $this->request->getVar('email'),
            'telephone'           => $this->request->getVar('telephone'),
            'adresse'             => $this->request->getVar('adresse'),
            'ville'               => $this->request->getVar('ville'),
            'code_postal'         => $this->request->getVar('code_postal'),
            'pays'                => $this->request->getVar('pays') ?? 'Madagascar',
            'tva_intra'           => $this->request->getVar('tva_intra'),
            'plafond_credit'      => (float) ($this->request->getVar('plafond_credit') ?? 0),
            'conditions_paiement' => $this->request->getVar('conditions_paiement') ?? '30 jours',
            'actif'               => (int) ($this->request->getVar('actif') ?? 1),
        ];

        $this->model->insert($data);
        $clientId = (int) $this->model->getInsertID();

        return $this->respond([
            'status' => 'success',
            'message' => 'Client #' . $clientId . ' créé.',
            'client_id' => $clientId
        ], 201);
    }

    public function show($clientId)
    {
        $this->init();

        $client = $this->model->find($clientId);
        if (!$client) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Client introuvable');
        }

        // Encours détaillé
        $encours = $this->model->calculerEncours($clientId);

        // Factures à encaisser
        $factureModel = new \App\Models\FactureClientModel();
        $factures = $factureModel->facturesAEncaisser($clientId);

        // Encaissements récents
        $encaissements = model('App\Models\EncaissementModel')->db->table('encaissement')
            ->where('client_id', $clientId)
            ->orderBy('date_encaissement', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        $data = [
            'titre'       => 'Client #' . $clientId,
            'active'      => 'client',
            'client'      => $client,
            'encours'     => $encours,
            'factures'    => $factures,
            'encaissements' => $encaissements,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('client/show', $data);
    }

    public function modifier($clientId)
    {
        $this->init();

        $client = $this->model->find($clientId);
        if (!$client) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Client introuvable');
        }

        $data = [
            'titre'       => 'Modifier client #' . $clientId,
            'active'      => 'client',
            'client'      => $client,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('client/modifier', $data);
    }

    public function update($clientId)
    {
        $this->init();

        $client = $this->model->find($clientId);
        if (!$client) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Client introuvable');
        }

        $rules = [
            'nom'                 => 'required|max_length[100]',
            'contact'             => 'max_length[100]',
            'email'               => 'valid_email|max_length[100]',
            'telephone'           => 'max_length[20]',
            'adresse'             => 'max_length[500]',
            'ville'               => 'max_length[100]',
            'code_postal'         => 'max_length[20]',
            'pays'                => 'max_length[50]',
            'tva_intra'           => 'max_length[30]',
            'plafond_credit'      => 'decimal',
            'conditions_paiement' => 'max_length[100]',
            'actif'               => 'in_list[0,1]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond(['status' => 'error', 'message' => $this->validator->getErrors()], 422);
        }

        $data = [
            'nom'                 => $this->request->getVar('nom'),
            'contact'             => $this->request->getVar('contact'),
            'email'               => $this->request->getVar('email'),
            'telephone'           => $this->request->getVar('telephone'),
            'adresse'             => $this->request->getVar('adresse'),
            'ville'               => $this->request->getVar('ville'),
            'code_postal'         => $this->request->getVar('code_postal'),
            'pays'                => $this->request->getVar('pays'),
            'tva_intra'           => $this->request->getVar('tva_intra'),
            'plafond_credit'      => (float) $this->request->getVar('plafond_credit'),
            'conditions_paiement' => $this->request->getVar('conditions_paiement'),
            'actif'               => (int) $this->request->getVar('actif'),
        ];

        $this->model->update($clientId, $data);

        return $this->respond(['status' => 'success', 'message' => 'Client mis à jour.']);
    }
}