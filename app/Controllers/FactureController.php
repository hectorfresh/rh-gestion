<?php namespace App\Controllers;

use App\Controllers\BaseController;

class FactureController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\FactureModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    // =====================================================================
    // LISTE & FILTRES
    // =====================================================================

    public function index()
    {
        $this->init();

        $filtres = [
            'statut_validation' => $this->request->getGet('statut_validation'),
            'statut_reglement'  => $this->request->getGet('statut_reglement'),
            'fournisseur_id'    => $this->request->getGet('fournisseur_id'),
            'date_debut'        => $this->request->getGet('date_debut'),
            'date_fin'          => $this->request->getGet('date_fin'),
            'numero_facture'    => $this->request->getGet('numero_facture'),
        ];

        $factures = $this->model->lister($filtres);
        $fournisseurs = model('App\Models/FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $data = [
            'titre'         => 'Factures fournisseurs',
            'active'        => 'facture',
            'factures'      => $factures,
            'fournisseurs'  => $fournisseurs,
            'filtres'       => $filtres,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture/index', $data);
    }

    // =====================================================================
    // CRÉATION FACTURE
    // =====================================================================

    public function create($bcId = null)
    {
        $this->init();

        $fournisseurs = model('App\Models/FournisseurModel')->where('actif', 1)->orderBy('nom')->findAll();

        $bcList = [];
        if ($bcId) {
            $bcList = model('App\Models/BonCommandeModel')
                ->where('id', $bcId)
                ->whereIn('statut', ['VALIDE', 'APPROUVE', 'ENVOYE', 'PARTIELLEMENT_RECU', 'RECU'])
                ->findAll();
        } else {
            $bcList = model('App\Models/BonCommandeModel')
                ->whereIn('statut', ['VALIDE', 'APPROUVE', 'ENVOYE', 'PARTIELLEMENT_RECU', 'RECU'])
                ->orderBy('date_creation', 'DESC')
                ->findAll();
        }

        $data = [
            'titre'         => 'Nouvelle facture fournisseur',
            'active'        => 'facture',
            'bcId'          => $bcId,
            'fournisseurs'  => $fournisseurs,
            'bcList'        => $bcList,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture/create', $data);
    }

    /**
     * Charger les lignes d'un BC pour pré-remplir la facture (AJAX)
     */
    public function getLignesBC($bcId)
    {
        $this->init();

        $lignes = $this->model->getLignesBCAvecPrix($bcId);
        $bc = model('App\Models/BonCommandeModel')->find($bcId);

        // Ajouter quantités acceptées et facturables
        $qtesAcceptees = $this->model->getQuantitesAccepteesCumulees($bcId);
        $qtesDejaFacturees = $this->model->getQuantitesDejaFacturees($bcId);

        foreach ($lignes as &$l) {
            $bclId = $l['id'];
            $l['qte_acceptee'] = $qtesAcceptees[$bclId] ?? 0;
            $l['qte_deja_facturee'] = $qtesDejaFacturees[$bclId] ?? 0;
            $l['qte_facturable'] = max(0, $l['qte_acceptee'] - $l['qte_deja_facturee']);
        }

        return $this->respond([
            'status' => 'success',
            'bc'     => $bc,
            'lignes' => $lignes
        ]);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'fournisseur_id' => 'integer|required',
            'bon_commande_id' => 'integer',
            'numero_facture'  => 'required|max_length[50]',
            'date_facture'    => 'required|valid_date[Y-m-d]',
            'date_echeance'   => 'valid_date[Y-m-d]',
            'lignes'          => 'array|required',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $fournisseurId = (int) $this->request->getVar('fournisseur_id');
        $bcId = (int) $this->request->getVar('bon_commande_id');
        $numeroFacture = $this->request->getVar('numero_facture');
        $dateFacture = $this->request->getVar('date_facture');
        $dateEcheance = $this->request->getVar('date_echeance');
        $lignesVar = $this->request->getVar('lignes');

        // Filtrer et valider les lignes
        $lignes = [];
        foreach ($lignesVar as $l) {
            $qte = (int) ($l['quantite'] ?? 0);
            if ($qte <= 0) continue;

            $lignes[] = [
                'article_id'      => (int) $l['article_id'],
                'quantite'        => $qte,
                'prix_unitaire'   => (float) $l['prix_unitaire'],
                'taux_tva'        => (float) ($l['taux_tva'] ?? 20.0),
                'remise_pourcent' => (float) ($l['remise_pourcent'] ?? 0),
            ];
        }

        if (empty($lignes)) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Aucune ligne valide (quantité > 0)'
            ], 422);
        }

        try {
            $result = $this->model->creerComplete([
                'fournisseur_id'  => $fournisseurId,
                'bon_commande_id' => $bcId ?: null,
                'numero_facture'  => $numeroFacture,
                'date_facture'    => $dateFacture,
                'date_echeance'   => $dateEcheance,
            ], $lignes);

            $msg = 'Facture n°' . $result['facture_id'] . ' créée. ';
            if ($result['resultat_controle']) {
                $rc = $result['resultat_controle'];
                if ($rc['sans_bc']) {
                    $msg .= 'Pas de BC lié, validation manuelle requise.';
                } elseif ($rc['statut_validation'] === 'BLOQUEE') {
                    $msg .= "BLOQUÉE : {$rc['lignes_bloquees']} ligne(s) hors tolérance. {$rc['lignes_payables']} payable(s).";
                } else {
                    $msg .= 'Validée automatiquement (3-voies conforme).';
                }
            }

            return $this->respond([
                'status' => 'success',
                'message' => $msg,
                'facture_id' => $result['facture_id'],
                'resultat_controle' => $result['resultat_controle']
            ], 201);

        } catch (\DomainException $e) {
            return $this->respond([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 422);
        } catch (\Throwable $e) {
            log_message('error', 'Erreur création facture: ' . $e->getMessage());
            return $this->respond([
                'status' => 'error',
                'message' => 'Erreur serveur: ' . $e->getMessage()
            ], 500);
        }
    }

    // =====================================================================
    // DÉTAIL & CONTRÔLE 3-VOIES
    // =====================================================================

    public function show($factureId)
    {
        $this->init();

        $detail = $this->model->detailAvecRapprochement($factureId);
        if (!$detail) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Facture introuvable');
        }

        $data = [
            'titre'         => 'Facture #' . $factureId,
            'active'        => 'facture',
            'detail'        => $detail,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture/show', $data);
    }

    public function controle($factureId)
    {
        $this->init();

        $detail = $this->model->detailAvecRapprochement($factureId);
        if (!$detail) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Facture introuvable');
        }

        $data = [
            'titre'       => 'Contrôle 3-voies – Facture #' . $factureId,
            'active'      => 'facture',
            'detail'      => $detail,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture/control', $data);
    }

    // =====================================================================
    // VALIDATION / DÉBLOCAGE (Finance)
    // =====================================================================

    /**
     * Valider une facture bloquée
     * decision: ACCEPTER, PARTIEL, AVOIR
     */
    public function validerBloquee($factureId)
    {
        $this->init();

        if (!in_array($this->userRole, ['finance', 'dg'])) {
            return $this->respond(['status' => 'error', 'message' => 'Droits insuffisants (finance/DG requis)'], 403);
        }

        $decision = $this->request->getVar('decision');
        $commentaire = $this->request->getVar('commentaire');

        if (!in_array($decision, ['ACCEPTER', 'PARTIEL', 'AVOIR'])) {
            return $this->respond(['status' => 'error', 'message' => 'Décision invalide'], 422);
        }

        if (empty($commentaire)) {
            return $this->respond(['status' => 'error', 'message' => 'Commentaire obligatoire'], 422);
        }

        try {
            $this->model->validerBloquee($factureId, $this->userId, $decision, $commentaire);

            return $this->respond([
                'status' => 'success',
                'message' => "Facture validée (décision: {$decision})"
            ]);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    public function rejeter($factureId)
    {
        $this->init();

        if (!in_array($this->userRole, ['finance', 'dg'])) {
            return $this->respond(['status' => 'error', 'message' => 'Droits insuffisants'], 403);
        }

        $commentaire = $this->request->getVar('commentaire');
        if (empty($commentaire)) {
            return $this->respond(['status' => 'error', 'message' => 'Commentaire obligatoire'], 422);
        }

        try {
            $this->model->rejeter($factureId, $this->userId, $commentaire);
            return $this->respond(['status' => 'success', 'message' => 'Facture rejetée']);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    // =====================================================================
    // RÈGLEMENT (séparé de la validation)
    // =====================================================================

    public function paiement($factureId)
    {
        $this->init();

        $detail = $this->model->detailAvecRapprochement($factureId);
        if (!$detail) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Facture introuvable');
        }

        if ($detail['facture']['statut_validation'] !== 'VALIDEE') {
            return $this->respond(['status' => 'error', 'message' => 'Facture non validée'], 403);
        }

        $data = [
            'titre'         => 'Paiement – Facture #' . $factureId,
            'active'        => 'facture',
            'detail'        => $detail,
            'blocage'       => (new \App\Models\PaiementFournisseurModel())->paiementBloquePourFacture((int) $factureId),
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture/paiement', $data);
    }

    public function storePaiement($factureId)
    {
        $this->init();

        $rules = [
            'montant'        => 'decimal|required|greater_than[0]',
            'mode_paiement'  => 'required|in_list[VIREMENT,CHEQUE,EMP,CARTE,AUTRE]',
            'reference'      => 'required|max_length[100]',
            'date_paiement'  => 'required|valid_date[Y-m-d]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        try {
            $result = $this->model->enregistrerPaiement($factureId, [
                'montant'        => (float) $this->request->getVar('montant'),
                'mode_paiement'  => $this->request->getVar('mode_paiement'),
                'reference'      => $this->request->getVar('reference'),
                'date_paiement'  => $this->request->getVar('date_paiement'),
                'utilisateur_id' => $this->userId
            ]);

            return $this->respond([
                'status' => 'success',
                'message' => 'Paiement enregistré. Statut règlement: ' . $result['statut_reglement'],
                'paiement_id' => $result['paiement_id'],
                'statut_reglement' => $result['statut_reglement'],
                'total_paye' => $result['total_paye'],
                'reste_a_payer' => $result['reste_a_payer']
            ], 201);

        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    // =====================================================================
    // AVOIR FOURNISSEUR
    // =====================================================================

    public function avoir($factureId = null)
    {
        $this->init();

        $factures = $this->model->db->table('facture_fournisseur f')
            ->select('f.*, fo.nom AS fournisseur_nom')
            ->join('fournisseur fo', 'fo.id = f.fournisseur_id', 'left')
            ->where('f.statut_validation', 'VALIDEE')
            ->whereIn('f.statut_reglement', ['À_PAYER', 'PARTIELLEMENT_PAYEE', 'SOLDEE', 'EN_RETARD'])
            ->orderBy('f.date_facture', 'DESC')
            ->get()->getResultArray();

        $data = [
            'titre'         => 'Avoir fournisseur',
            'active'        => 'facture',
            'factures'      => $factures,
            'factureId'     => $factureId,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture/avoir', $data);
    }

    public function storeAvoir()
    {
        $this->init();

        $rules = [
            'facture_fournisseur_id' => 'integer|required',
            'motif'                  => 'required|max_length[255]',
            'lignes'                 => 'array|required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond(['status' => 'error', 'message' => $this->validator->getErrors()], 422);
        }

        $factureId = (int) $this->request->getVar('facture_fournisseur_id');
        $motif = $this->request->getVar('motif');
        $lignesVar = $this->request->getVar('lignes');

        $facture = $this->model->find($factureId);
        if (!$facture) {
            return $this->respond(['status' => 'error', 'message' => 'Facture introuvable'], 404);
        }

        $lignes = [];
        $ht = 0.0;
        foreach ($lignesVar as $l) {
            $qte = (int) ($l['quantite'] ?? 0);
            $prix = (float) ($l['prix_unitaire'] ?? 0);
            $taux = (float) ($l['taux_tva'] ?? $facture['taux_tva']);
            $remise = (float) ($l['remise_pourcent'] ?? 0);

            if ($qte <= 0 || $prix <= 0) continue;

            $htLigne = $qte * $prix * (1 - $remise / 100);
            $ht += $htLigne;

            $lignes[] = [
                'article_id'      => (int) $l['article_id'],
                'quantite'        => $qte,
                'prix_unitaire'   => $prix,
                'taux_tva'        => $taux,
                'remise_pourcent' => $remise,
            ];
        }

        if (empty($lignes)) {
            return $this->respond(['status' => 'error', 'message' => 'Aucune ligne valide'], 422);
        }

        $tva = $ht * $facture['taux_tva'] / 100;
        $ttc = $ht + $tva;

        try {
            $this->model->db->transBegin();

            $this->model->db->table('avoir_fournisseur')->insert([
                'facture_fournisseur_id' => $factureId,
                'fournisseur_id'         => $facture['fournisseur_id'],
                'montant_ht'             => round($ht, 2),
                'taux_tva'               => $facture['taux_tva'],
                'montant_tva'            => round($tva, 2),
                'montant_ttc'            => round($ttc, 2),
                'motif'                  => $motif,
                'statut'                 => 'VALIDE',
                'utilisateur_id'         => $this->userId,
                'date_creation'          => date('Y-m-d H:i:s')
            ]);
            $avoirId = $this->model->db->insertID();

            // Lignes d'avoir
            foreach ($lignes as $ligne) {
                $prix = $ligne['prix_unitaire'];
                $qte = $ligne['quantite'];
                $taux = $ligne['taux_tva'];
                $remise = $ligne['remise_pourcent'];
                $htLigne = $qte * $prix * (1 - $remise / 100);
                $tvaLigne = $htLigne * $taux / 100;

                $this->model->db->table('avoir_ligne')->insert([
                    'avoir_fournisseur_id' => $avoirId,
                    'article_id'           => $ligne['article_id'],
                    'quantite'             => $qte,
                    'prix_unitaire'        => $prix,
                    'remise_pourcent'      => $remise,
                    'montant_ligne'        => $htLigne + $tvaLigne,
                    'taux_tva_fige'        => $taux
                ]);
            }

            $this->model->db->transCommit();

            return $this->respond([
                'status' => 'success',
                'message' => 'Avoir #' . $avoirId . ' créé (' . number_format($ttc, 2) . ' TTC)',
                'avoir_id' => $avoirId
            ], 201);

        } catch (\Throwable $e) {
            $this->model->db->transRollback();
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}