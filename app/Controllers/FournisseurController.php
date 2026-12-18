<?php namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\FournisseurModel;

class FournisseurController extends BaseController
{
    protected $model;
    protected $userId;

    protected function init()
    {
        $this->model = new FournisseurModel();
        $this->userId = (session()->get('user')['id'] ?? null);
    }

    public function index()
    {
        $this->init();

        $fournisseurs = $this->model->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'       => 'Fournisseurs',
            'active'      => 'fournisseurs',
            'fournisseurs'=> $fournisseurs,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('fournisseur/index', $data);
    }

    public function create()
    {
        $this->init();

        $data = [
            'titre'       => 'Nouveau fournisseur',
            'active'      => 'fournisseurs',
            'four'        => null,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('fournisseur/form', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'nom'         => 'required|max_length[100]',
            'contact'     => 'max_length[100]',
            'email'       => 'valid_email|max_length[100]',
            'telephone'   => 'max_length[20]',
            'adresse'     => 'max_length[255]',
            'delai_paiement_jours' => 'integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $data = [
            'nom'         => $this->request->getVar('nom'),
            'contact'     => $this->request->getVar('contact'),
            'email'       => $this->request->getVar('email'),
            'telephone'   => $this->request->getVar('telephone'),
            'adresse'     => $this->request->getVar('adresse'),
            'delai_paiement_jours' => (int) $this->request->getVar('delai_paiement_jours'),
            'actif'       => $this->request->getVar('actif') ? 1 : 1,
            'date_creation' => date('Y-m-d H:i:s')
        ];

        $this->model->insert($data);

        return $this->respond([
            'status' => 'success',
            'message' => 'Fournisseur créé avec succès.'
        ], 201);
    }

    public function edit($id)
    {
        $this->init();

        $fournisseur = $this->model->find($id);
        if (!$fournisseur) {
            return $this->respond(['status' => 'error', 'message' => 'Fournisseur introuvable.'], 404);
        }

        $data = [
            'titre'       => 'Modifier fournisseur',
            'active'      => 'fournisseurs',
            'four'        => $fournisseur,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('fournisseur/form', $data);
    }

    public function update($id)
    {
        $this->init();

        $rules = [
            'nom'         => 'required|max_length[100]',
            'contact'     => 'max_length[100]',
            'email'       => 'valid_email|max_length[100]',
            'telephone'   => 'max_length[20]',
            'adresse'     => 'max_length[255]',
            'delai_paiement_jours' => 'integer|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $data = [
            'nom'         => $this->request->getVar('nom'),
            'contact'     => $this->request->getVar('contact'),
            'email'       => $this->request->getVar('email'),
            'telephone'   => $this->request->getVar('telephone'),
            'adresse'     => $this->request->getVar('adresse'),
            'delai_paiement_jours' => (int) $this->request->getVar('delai_paiement_jours'),
            'actif'       => $this->request->getVar('actif') ? 1 : 0,
            'updated_at'  => date('Y-m-d H:i:s')
        ];

        $this->model->update($id, $data);

        return $this->respond([
            'status' => 'success',
            'message' => 'Fournisseur mis à jour avec succès.'
        ]);
    }

    public function delete($id)
    {
        $this->init();
        try {
            $this->model->delete((int) $id);
        } catch (\Throwable $e) {
            return redirect()->to(base_url('fournisseur'))
                ->with('error', 'Suppression impossible : ce fournisseur est utilisé par des documents existants.');
        }
        return redirect()->to(base_url('fournisseur'))->with('success', 'Fournisseur supprimé.');
    }
}