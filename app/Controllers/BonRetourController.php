<?php namespace App\Controllers;

use App\Controllers\BaseController;

class BonRetourController extends BaseController
{
    protected $model;
    protected $emailService;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model      = new \App\Models\BonRetourModel();
        $this->emailService = service('email');
        $this->userId     = (session()->get('user')['id'] ?? null);
        $this->userRole   = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    /**
     * Lister tous les retours
     */
    public function index()
    {
        $this->init();
        $retours = $this->model->listerTous();

        $data = [
            'titre'       => 'Retours fournisseur',
            'active'      => 'retours',
            'retours'     => $retours,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('retour/index', $data);
    }

    /**
     * Formulaire de création de retour depuis une réception (lignes refusées)
     */
    public function create($receptionId = null)
    {
        $this->init();

        // Récupérer les lignes refusées de cette réception
        $lignesRefusees = $this->model->db->table('reception_ligne rl')
            ->select('rl.*, bcl.bon_commande_id, bcl.article_id, p.reference, p.designation, p.unite_mesure')
            ->join('bon_commande_ligne bcl', 'bcl.id = rl.bon_commande_ligne_id')
            ->join('article p', 'p.id = bcl.article_id')
            ->where('rl.reception_id', $receptionId)
            ->where('rl.quantite_refusee >', 0)
            ->get()->getResultArray();

        // Infos réception
        $reception = $this->model->db->table('reception r')
            ->select('r.*, bl.fournisseur_id, bl.reference AS bc_reference, f.nom AS fournisseur_nom')
            ->join('bon_commande bl', 'bl.id = r.bon_commande_id')
            ->join('fournisseur f', 'f.id = bl.fournisseur_id')
            ->where('r.id', $receptionId)
            ->get()->getRowArray();

        $data = [
            'titre'           => 'Nouveau retour fournisseur - Réception #' . $receptionId,
            'active'          => 'retours',
            'reception'       => $reception,
            'lignesRefusees'  => $lignesRefusees,
            'receptionId'     => $receptionId,
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('retour/create', $data);
    }

    /**
     * Formulaire de création de retour depuis une réclamation
     */
    public function createFromReclamation($reclamationId)
    {
        $this->init();

        $infos = $this->model->infosDepuisReclamation($reclamationId);
        if (!$infos) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Impossible de créer le retour : réclamation invalide');
        }

        $reclamation = (new \App\Models\ReclamationModel())->detail($reclamationId);

        $data = [
            'titre'           => 'Nouveau retour fournisseur - Réclamation #' . $reclamationId,
            'active'          => 'retours',
            'reclamation'     => $reclamation,
            'infosRetour'     => $infos,
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('retour/create_from_reclamation', $data);
    }

    /**
     * Enregistrer un bon de retour
     */
    public function store()
    {
        $this->init();

        $rules = [
            'fournisseur_id'   => 'integer|required',
            'motif_retour'     => 'required|max_length[255]',
            'lignes'           => 'required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $fournisseurId = (int) $this->request->getVar('fournisseur_id');
        $motif         = $this->request->getVar('motif_retour');
        $lignesVar     = $this->request->getVar('lignes');
        $reclamationId = (int) ($this->request->getVar('reclamation_id') ?? 0);
        $receptionLigneId = (int) ($this->request->getVar('reception_ligne_id') ?? 0);

        // Créer le bon de retour
        if ($reclamationId > 0) {
            $retourId = $this->model->creerDepuisReclamation($reclamationId, $fournisseurId, $motif);
        } elseif ($receptionLigneId > 0) {
            $retourId = $this->model->creerDepuisReceptionLigne($receptionLigneId, $fournisseurId, $motif);
        } else {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Origine du retour non spécifiée (réclamation ou ligne de réception)'
            ], 422);
        }

        // Ajouter les lignes
        foreach ($lignesVar as $l) {
            $articleId = (int) ($l['article_id'] ?? 0);
            $quantite  = (int) ($l['quantite'] ?? 0);
            $motifEtat = $l['motif_etat'] ?? '';
            $etatFinal = $l['etat_final'] ?? 'REPARABLE';

            if ($articleId > 0 && $quantite > 0) {
                $this->model->ajouterLigne($retourId, $articleId, $quantite, $motifEtat, $etatFinal);
            }
        }

        // Envoyer email au fournisseur
        $fournisseur = $this->model->db->table('fournisseur')
            ->where('id', $fournisseurId)
            ->get()->getRow();

        $emailEnvoye = false;
        if ($fournisseur && !empty($fournisseur->email)) {
            try {
                $this->emailService->clear(true);
                $this->emailService->to($fournisseur->email);
                $this->emailService->subject('Bon de retour fournisseur - Réf: ' . $retourId);
                $this->emailService->message("Bonjour,\n\nUn bon de retour n°$retourId a été émis pour le(s) article(s) suivant(s) :\nMotif : $motif\n\nMerci de prendre en charge le retour.\nCordialement,\nService Achats");
                $emailEnvoye = (bool) $this->emailService->send();
            } catch (\Throwable $e) {
                log_message('error', 'Erreur email retour fournisseur: ' . $e->getMessage());
            }
        }

        return $this->respond([
            'status'  => 'success',
            'message' => 'Bon de retour n°' . $retourId . ' créé.' . ($emailEnvoye ? ' Email envoyé au fournisseur.' : ' Email non envoyé.'),
            'retour_id' => $retourId
        ], 201);
    }

    /**
     * Afficher le détail d'un retour
     */
    public function show($retourId)
    {
        $this->init();

        $retour = $this->model->detailAvecLignes($retourId);
        if (!$retour) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Bon de retour introuvable');
        }

        $data = [
            'titre'       => 'Bon de retour #' . $retourId,
            'active'      => 'retours',
            'retour'      => $retour,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('retour/show', $data);
    }

    /**
     * Lier un avoir à un retour
     */
    public function lierAvoir($retourId)
    {
        $this->init();

        $avoirId = (int) $this->request->getVar('avoir_id');
        if ($avoirId <= 0) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'ID avoir invalide'
            ], 422);
        }

        $this->model->lierAvoir($retourId, $avoirId);

        return $this->respond([
            'status'  => 'success',
            'message' => 'Avoir #' . $avoirId . ' lié au retour #' . $retourId
        ]);
    }

    /**
     * Changer le statut d'un retour
     */
    public function changerStatut($retourId)
    {
        $this->init();

        $statut = $this->request->getVar('statut');
        $validStatuses = ['EN_COURS', 'RECU', 'TRAITE'];

        if (!in_array($statut, $validStatuses)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Statut invalide'
            ], 422);
        }

        $this->model->changerStatut($retourId, $statut);

        return $this->respond([
            'status'  => 'success',
            'message' => 'Statut mis à jour : ' . $statut
        ]);
    }
}