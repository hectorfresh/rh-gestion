<?php namespace App\Controllers;

use App\Controllers\BaseController;

class EncaissementController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\EncaissementModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    public function index()
    {
        $this->init();

        $filtres = [
            'client_id'    => $this->request->getGet('client_id'),
            'date_debut'   => $this->request->getGet('date_debut'),
            'date_fin'     => $this->request->getGet('date_fin'),
            'mode_paiement'=> $this->request->getGet('mode_paiement'),
        ];

        $encaissements = $this->model->lister($filtres);
        $clients = model('App\Models\ClientModel')->listActif();

        $data = [
            'titre'         => 'Encaissements clients',
            'active'        => 'encaissement',
            'encaissements' => $encaissements,
            'clients'       => $clients,
            'filtres'       => $filtres,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('encaissement/index', $data);
    }

    public function creer($factureId = null)
    {
        $this->init();

        $clients = model('App\Models\ClientModel')->listActif();
        $factures = [];

        if ($factureId) {
            $factureModel = new \App\Models\FactureClientModel();
            $facture = $factureModel->find($factureId);
            if ($facture) {
                $factures = [$facture];
            }
        } else {
            $factureModel = new \App\Models\FactureClientModel();
            $factures = $factureModel->facturesAEncaisser();
        }

        $data = [
            'titre'         => 'Nouvel encaissement',
            'active'        => 'encaissement',
            'clients'       => $clients,
            'factures'      => $factures,
            'factureId'     => $factureId,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('encaissement/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'client_id'         => 'integer|required',
            'montant'           => 'decimal|required|greater_than[0]',
            'mode_paiement'     => 'required|in_list[VIREMENT,CHEQUE,EMP,CARTE,AUTRE]',
            'reference'         => 'max_length[100]',
            'date_encaissement' => 'required|valid_date[Y-m-d]',
            'affectations'      => 'array|required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond(['status' => 'error', 'message' => $this->validator->getErrors()], 422);
        }

        $data = [
            'client_id'         => (int) $this->request->getVar('client_id'),
            'montant'           => (float) $this->request->getVar('montant'),
            'mode_paiement'     => $this->request->getVar('mode_paiement'),
            'reference'         => $this->request->getVar('reference'),
            'date_encaissement' => $this->request->getVar('date_encaissement'),
            'utilisateur_id'    => $this->userId
        ];

        $affectationsVar = $this->request->getVar('affectations');
        $affectations = [];
        foreach ($affectationsVar as $aff) {
            $montant = (float) ($aff['montant'] ?? 0);
            if ($montant > 0) {
                $affectations[] = [
                    'facture_client_id' => (int) $aff['facture_id'],
                    'montant_applique'  => $montant
                ];
            }
        }

        if (empty($affectations)) {
            return $this->respond(['status' => 'error', 'message' => 'Aucune affectation valide'], 422);
        }

        try {
            $result = $this->model->creerAvecAffectations($data, $affectations);
            return $this->respond([
                'status' => 'success',
                'message' => 'Encaissement #' . $result['encaissement_id'] . ' enregistré avec ' . count($affectations) . ' affectation(s)',
                'encaissement_id' => $result['encaissement_id']
            ], 201);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            log_message('error', 'Erreur encaissement: ' . $e->getMessage());
            return $this->respond(['status' => 'error', 'message' => 'Erreur serveur'], 500);
        }
    }

    public function show($encaissementId)
    {
        $this->init();

        $encaissement = $this->model->detailAvecAffectations($encaissementId);
        if (!$encaissement) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Encaissement introuvable');
        }

        $data = [
            'titre'         => 'Encaissement #' . $encaissementId,
            'active'        => 'encaissement',
            'encaissement'  => $encaissement,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('encaissement/show', $data);
    }

    // Situation par client
    public function situation()
    {
        $this->init();

        $situations = $this->model->situationParClient();

        $data = [
            'titre'        => 'Situation encaissements par client',
            'active'       => 'encaissement',
            'situations'   => $situations,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('encaissement/situation', $data);
    }
}