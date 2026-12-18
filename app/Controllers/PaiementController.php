<?php namespace App\Controllers;

use App\Controllers\BaseController;

class PaiementController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\PaiementFournisseurModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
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
            'reference'      => $this->request->getGet('reference'),
        ];

        $paiements = $this->model->lister($filtres);
        $fournisseurs = model('App\Models/FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'         => 'Paiements fournisseurs',
            'active'        => 'paiement',
            'paiements'     => $paiements,
            'fournisseurs'  => $fournisseurs,
            'filtres'       => $filtres,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/index', $data);
    }

    public function show($paiementId)
    {
        $this->init();

        $detail = $this->model->detailAvecAffectations($paiementId);
        if (!$detail) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Paiement introuvable');
        }

        $data = [
            'titre'        => 'Paiement #' . $paiementId,
            'active'       => 'paiement',
            'paiement'     => $detail,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/show', $data);
    }

    // =====================================================================
    // CRÉER PAIEMENT (avec affectation possible)
    // =====================================================================

    public function creer()
    {
        $this->init();

        $fournisseurs = model('App\Models\FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        // Factures payables par fournisseur (pour pré-remplir)
        $facturesParFournisseur = [];
        foreach ($fournisseurs as $f) {
            $factures = $this->model->facturesAPayer($f['id']);
            if (!empty($factures)) {
                $facturesParFournisseur[$f['id']] = $factures;
            }
        }

        $data = [
            'titre'                    => 'Nouveau paiement fournisseur',
            'active'                   => 'paiement',
            'fournisseurs'             => $fournisseurs,
            'facturesParFournisseur'   => $facturesParFournisseur,
            'currentUser'              => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'fournisseur_id'  => 'integer|required',
            'montant'         => 'decimal|required|greater_than[0]',
            'mode_paiement'   => 'required|in_list[VIREMENT,CHEQUE,EMP,CARTE,AUTRE]',
            'reference'       => 'required|max_length[100]',
            'date_paiement'   => 'required|valid_date[Y-m-d]',
            'affectations'    => 'required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $fournisseurId = (int) $this->request->getVar('fournisseur_id');
        $montant = (float) $this->request->getVar('montant');
        $modePaiement = $this->request->getVar('mode_paiement');
        $reference = $this->request->getVar('reference');
        $datePaiement = $this->request->getVar('date_paiement');
        $affectationsVar = $this->request->getVar('affectations') ?? [];

        try {
            $this->model->db->transBegin();

            // 1. Créer le paiement
            $paiementId = $this->model->creerPaiement([
                'fournisseur_id' => $fournisseurId,
                'montant'        => $montant,
                'mode_paiement'  => $modePaiement,
                'reference'      => $reference,
                'date_paiement'  => $datePaiement,
                'utilisateur_id' => $this->userId
            ]);

            // 2. Appliquer les affectations si fournies
            $affectationsFaites = [];
            $montantRestant = $montant;

            foreach ($affectationsVar as $aff) {
                $factureId = (int) ($aff['facture_id'] ?? 0);
                $montantAff = (float) ($aff['montant'] ?? 0);

                if ($factureId <= 0 || $montantAff <= 0) continue;

                if ($montantAff > $montantRestant + 0.01) {
                    throw new \DomainException("Total affectations dépasse le montant du paiement");
                }

                $result = $this->model->affecter($paiementId, $factureId, $montantAff);
                $affectationsFaites[] = $result;
                $montantRestant -= $montantAff;
            }

            $this->model->db->transCommit();

            return $this->respond([
                'status' => 'success',
                'message' => 'Paiement #' . $paiementId . ' enregistré' . ($affectationsFaites ? ' avec ' . count($affectationsFaites) . ' affectation(s)' : '') . '. Montant non affecté: ' . number_format($montantRestant, 2),
                'paiement_id' => $paiementId,
                'affectations' => $affectationsFaites,
                'montant_non_affecte' => $montantRestant
            ], 201);

        } catch (\DomainException $e) {
            $this->model->db->transRollback();
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->model->db->transRollback();
            log_message('error', 'Erreur paiement: ' . $e->getMessage());
            return $this->respond(['status' => 'error', 'message' => 'Erreur serveur'], 500);
        }
    }

    // =====================================================================
    // AFFECTER PAIEMENT EXISTANT (répartition)
    // =====================================================================

    public function affecter($paiementId)
    {
        $this->init();

        $detail = $this->model->detailAvecAffectations($paiementId);
        if (!$detail) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Paiement introuvable');
        }

        // Factures payables du même fournisseur
        $factures = $this->model->facturesAPayer($detail['fournisseur_id']);

        $data = [
            'titre'        => 'Affecter paiement #' . $paiementId,
            'active'       => 'paiement',
            'paiement'     => $detail,
            'factures'     => $factures,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/affecter', $data);
    }

    public function storeAffectation($paiementId)
    {
        $this->init();

        $rules = [
            'facture_id' => 'integer|required',
            'montant'    => 'decimal|required|greater_than[0]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        try {
            $result = $this->model->affecter($paiementId, (int) $this->request->getVar('facture_id'), (float) $this->request->getVar('montant'));
            return $this->respond([
                'status' => 'success',
                'message' => 'Affectation effectuée. Reste à payer sur facture: ' . number_format($result['reste_a_payer'], 2),
                'result' => $result
            ]);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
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
            'active'       => 'paiement',
            'factures'     => $factures,
            'fournisseurs' => $fournisseurs,
            'filtreFournisseur' => $fournisseurId,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/a_payer', $data);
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
            'active'        => 'paiement',
            'echeancier'    => $echeancier,
            'fournisseurs'  => $fournisseurs,
            'filtres'       => $filtres,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/echeancier', $data);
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
            'active'       => 'paiement',
            'factures'     => $factures,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/retards', $data);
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
            'active'       => 'paiement',
            'situations'   => $situations,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/situation', $data);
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
            'date_debut'     => $this->request->getGet('date_debut'),
            'date_fin'       => $this->request->getGet('date_fin'),
        ];

        $avoirs = $this->model->listerAvoirs($filtres);
        $fournisseurs = model('App\Models\FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'        => 'Avoirs fournisseurs',
            'active'       => 'paiement',
            'avoirs'       => $avoirs,
            'fournisseurs' => $fournisseurs,
            'filtres'      => $filtres,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/avoirs', $data);
    }

    public function showAvoir($avoirId)
    {
        $this->init();

        $avoir = $this->model->detailAvoir($avoirId);
        if (!$avoir) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Avoir introuvable');
        }

        $data = [
            'titre'        => 'Avoir #' . $avoirId,
            'active'       => 'paiement',
            'avoir'        => $avoir,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('paiement/avoir_show', $data);
    }

    public function validerAvoir($avoirId)
    {
        $this->init();

        if (!in_array($this->userRole, ['finance', 'dg'])) {
            return $this->respond(['status' => 'error', 'message' => 'Droits insuffisants'], 403);
        }

        try {
            $this->model->validerAvoir($avoirId, $this->userId);
            return $this->respond(['status' => 'success', 'message' => 'Avoir validé']);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }
}