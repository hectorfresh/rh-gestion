<?php namespace App\Controllers;

use App\Controllers\BaseController;

class PaiementFournisseurController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model = new \App\Models\PaiementFournisseurModel();
        $this->userId = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    // =====================================================================
    // LISTE DES PAIEMENTS
    // =====================================================================

    public function index()
    {
        $this->init();

        $filtres = [
            'fournisseur_id' => $this->request->getGet('fournisseur_id'),
            'date_debut'     => $this->request->getGet('date_debut'),
            'date_fin'       => $this->request->getGet('date_fin'),
            'mode_paiement'  => $this->request->getGet('mode_paiement'),
        ];

        $paiements = $this->model->lister($filtres);
        $fournisseurs = model('App\Models\FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'        => 'Paiements fournisseurs',
            'active'       => 'paiement_fournisseur',
            'paiements'    => $paiements,
            'fournisseurs' => $fournisseurs,
            'filtres'      => $filtres,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/index', $data);
    }

    public function show($paiementId)
    {
        $this->init();

        $paiement = $this->model->detailAvecAffectations($paiementId);
        if (!$paiement) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Paiement introuvable');
        }

        $data = [
            'titre'        => 'Paiement #' . $paiementId,
            'active'       => 'paiement_fournisseur',
            'paiement'     => $paiement,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/show', $data);
    }

    // =====================================================================
    // CRÉER PAIEMENT AVEC RÉPARTITION
    // =====================================================================

    public function creer()
    {
        $this->init();

        $fournisseurs = model('App\Models\FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        // Factures à payer par fournisseur (pour pré-sélection)
        $facturesParFournisseur = [];
        foreach ($fournisseurs as $f) {
            $factures = $this->model->facturesAPayer($f['id']);
            if (!empty($factures)) {
                $facturesParFournisseur[$f['id']] = $factures;
            }
        }

        $data = [
            'titre'                    => 'Nouveau paiement fournisseur',
            'active'                   => 'paiement_fournisseur',
            'fournisseurs'             => $fournisseurs,
            'facturesParFournisseur'   => $facturesParFournisseur,
            'currentUser'              => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'fournisseur_id'  => 'integer|required',
            'montant'         => 'decimal|required|greater_than[0]',
            'mode_paiement'   => 'required|in_list[VIREMENT,CHEQUE,EMP,CARTE,AUTRE]',
            'reference'       => 'max_length[100]',
            'date_paiement'   => 'required|valid_date[Y-m-d]',
            'affectations'    => 'array|required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $data = [
            'fournisseur_id'  => (int) $this->request->getVar('fournisseur_id'),
            'montant'         => (float) $this->request->getVar('montant'),
            'mode_paiement'   => $this->request->getVar('mode_paiement'),
            'reference'       => $this->request->getVar('reference'),
            'date_paiement'   => $this->request->getVar('date_paiement'),
            'utilisateur_id'  => $this->userId
        ];

        $affectationsVar = $this->request->getVar('affectations');
        $affectations = [];
        foreach ($affectationsVar as $aff) {
            $montant = (float) ($aff['montant'] ?? 0);
            if ($montant > 0) {
                $affectations[] = [
                    'facture_id' => (int) $aff['facture_id'],
                    'montant'    => $montant
                ];
            }
        }

        if (empty($affectations)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Aucune affectation valide'
            ], 422);
        }

        try {
            $result = $this->model->creerAvecAffectations($data, $affectations);
            return $this->respond([
                'status' => 'success',
                'message' => 'Paiement #' . $result['paiement_id'] . ' enregistré avec ' . count($affectations) . ' affectation(s)',
                'paiement_id' => $result['paiement_id']
            ], 201);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            log_message('error', 'Erreur paiement: ' . $e->getMessage());
            return $this->respond(['status' => 'error', 'message' => 'Erreur serveur'], 500);
        }
    }

    // =====================================================================
    // FACTURES À PAYER
    // =====================================================================

    public function aPayer()
    {
        $this->init();

        $fournisseurId = $this->request->getGet('fournisseur_id');
        $factures = $this->model->facturesAPayer($fournisseurId);
        $fournisseurs = model('App\Models\FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'        => 'Factures à payer',
            'active'       => 'paiement_fournisseur',
            'factures'     => $factures,
            'fournisseurs' => $fournisseurs,
            'filtreFournisseur' => $fournisseurId,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/a_payer', $data);
    }

    // =====================================================================
    // ÉCHÉANCIER
    // =====================================================================

    public function echeancier()
    {
        $this->init();

        $filtres = [
            'fournisseur_id' => $this->request->getGet('fournisseur_id'),
            'date_debut'     => $this->request->getGet('date_debut'),
            'date_fin'       => $this->request->getGet('date_fin'),
        ];

        $echeancier = $this->model->echeancier($filtres);
        $fournisseurs = model('App\Models\FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'         => 'Échéancier fournisseurs',
            'active'        => 'paiement_fournisseur',
            'echeancier'    => $echeancier,
            'fournisseurs'  => $fournisseurs,
            'filtres'       => $filtres,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/echeancier', $data);
    }

    // =====================================================================
    // RETARDS
    // =====================================================================

    public function retards()
    {
        $this->init();

        $factures = $this->model->facturesEnRetard();

        $data = [
            'titre'        => 'Factures en retard',
            'active'       => 'paiement_fournisseur',
            'factures'     => $factures,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/retards', $data);
    }

    // =====================================================================
    // SUIVI PAR FOURNISSEUR
    // =====================================================================

    public function situation()
    {
        $this->init();

        $situations = $this->model->situationParFournisseur();

        $data = [
            'titre'        => 'Situation par fournisseur',
            'active'       => 'paiement_fournisseur',
            'situations'   => $situations,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/situation', $data);
    }

    // =====================================================================
    // AVOIRS FOURNISSEURS
    // =====================================================================

    public function avoirs()
    {
        $this->init();

        $filtres = [
            'fournisseur_id' => $this->request->getGet('fournisseur_id'),
            'statut'         => $this->request->getGet('statut'),
        ];

        $avoirs = $this->model->listerAvoirs($filtres);
        $fournisseurs = model('App\Models\FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'        => 'Avoirs fournisseurs',
            'active'       => 'paiement_fournisseur',
            'avoirs'       => $avoirs,
            'fournisseurs' => $fournisseurs,
            'filtres'      => $filtres,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement_fournisseur/avoirs', $data);
    }

    public function validerAvoir($avoirId)
    {
        $this->init();

        try {
            $this->model->validerAvoir($avoirId);
            return $this->respond(['status' => 'success', 'message' => 'Avoir validé']);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    public function marquerUtilise($avoirId)
    {
        $this->init();

        try {
            $this->model->marquerAvoirUtilise($avoirId);
            return $this->respond(['status' => 'success', 'message' => 'Avoir marqué comme utilisé']);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }
}