<?php namespace App\Controllers;

use App\Controllers\BaseController;

class ReclamationController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\ReclamationModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    /**
     * Afficher le formulaire de création de réclamation
     * Pré-rempli avec bc_id et bc_ligne_id depuis la ligne de réception
     */
    public function create($receptionLigneId = null)
    {
        $this->init();

        $data = [
            'titre'           => 'Nouvelle réclamation',
            'active'          => 'reclamations',
            'receptionLigneId' => $receptionLigneId,
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        if ($receptionLigneId) {
            $rl = $this->model->db->table('reception_ligne rl')
                ->select('rl.*, bcl.bon_commande_id, bcl.article_id, p.reference, p.designation, bcl.quantite_commandee')
                ->join('bon_commande_ligne bcl', 'bcl.id = rl.bon_commande_ligne_id')
                ->join('article p', 'p.id = bcl.article_id')
                ->where('rl.id', $receptionLigneId)
                ->get()->getRowArray();

            if ($rl) {
                $data['receptionLigne'] = $rl;
            }
        }

        return $this->vue('reclamation/create', $data);
    }

    /**
     * Enregistrer une nouvelle réclamation
     */
    public function store()
    {
        $this->init();

        $rules = [
            'bc_id'              => 'integer|required',
            'bc_ligne_id'        => 'integer|required',
            'reception_ligne_id' => 'integer',
            'type'               => 'required|in_list[MALA_QUALITE,DOMMAGE,RETARD,AUTRE]',
            'commentaire'        => 'required|max_length[1000]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status'  => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $reclamationId = $this->model->creerDepuisReception(
            (int) $this->request->getVar('bc_id'),
            (int) $this->request->getVar('bc_ligne_id'),
            (int) ($this->request->getVar('reception_ligne_id') ?? 0),
            $this->request->getVar('type'),
            $this->request->getVar('commentaire')
        );

        // Envoi de la réclamation par email au fournisseur concerné
        $email = $this->envoyerReclamationEmail((int) $reclamationId);

        return $this->respond([
            'status'  => 'success',
            'message' => 'Réclamation n°' . $reclamationId . ' créée.' . ($email !== '' ? ' ' . $email : ''),
            'reclamation_id' => $reclamationId
        ], 201);
    }

    /**
     * Lister toutes les réclamations
     */
    public function index()
    {
        $this->init();

        $reclamations = $this->model->db->table('reclamation r')
            ->select('r.*, bc.reference AS bc_reference, p.code AS prod_ref, p.libelle AS prod_designation')
            ->join('bon_commande bc', 'bc.id = r.bc_id')
            ->join('bon_commande_ligne bcl', 'bcl.id = r.bc_ligne_id')
            ->join('article p', 'p.id = bcl.article_id')
            ->orderBy('r.date_creation', 'DESC')
            ->get()->getResultArray();

        $data = [
            'titre'          => 'Réclamations',
            'active'         => 'reclamations',
            'reclamations'   => $reclamations,
            'currentUser'    => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('reclamation/index', $data);
    }

    /**
     * Afficher le détail d'une réclamation
     */
    public function show($reclamationId)
    {
        $this->init();

        $reclamation = $this->model->detail($reclamationId);
        if (!$reclamation) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Réclamation introuvable');
        }

        $data = [
            'titre'         => 'Réclamation #' . $reclamationId,
            'active'        => 'reclamations',
            'reclamation'   => $reclamation,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('reclamation/show', $data);
    }

    /**
     * Changer le statut d'une réclamation
     */
    public function changerStatut($reclamationId)
    {
        $this->init();

        $nouveauStatut = $this->request->getVar('statut');
        $validStatuses = ['OUVERTE', 'EN_COURS', 'CLOTUREE'];

        if (!in_array($nouveauStatut, $validStatuses)) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Statut invalide'
            ], 422);
        }

        $this->model->changerStatut($reclamationId, $nouveauStatut, $this->userId);

        return $this->respond([
            'status'  => 'success',
            'message' => 'Statut mis à jour : ' . $nouveauStatut
        ]);
    }

    /**
     * Créer un bon de retour depuis une réclamation (type MALA_QUALITE ou DOMMAGE)
     */
    public function creerBonRetour($reclamationId)
    {
        $this->init();

        $reclamation = $this->model->detail($reclamationId);
        if (!$reclamation) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Réclamation introuvable');
        }

        if (!in_array($reclamation['type'], ['MALA_QUALITE', 'DOMMAGE'])) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Seuls les types "Mauvaise qualité" et "Dommage" peuvent générer un bon de retour.'
            ], 422);
        }

        // Récupérer le fournisseur du BC
        $bc = $this->model->db->table('bon_commande')
            ->select('fournisseur_id')
            ->where('id', $reclamation['bc_id'])
            ->get()->getRowArray();

        if (!$bc) {
            return $this->respond([
                'status'  => 'error',
                'message' => 'Bon de commande introuvable'
            ], 422);
        }

        $data = [
            'titre'           => 'Créer bon de retour - Réclamation #' . $reclamationId,
            'active'          => 'retours',
            'reclamation'     => $reclamation,
            'fournisseurId'   => $bc['fournisseur_id'],
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('retour/create_from_reclamation', $data);
    }
    /** Renvoie la réclamation par email (bouton de la fiche). */
    public function envoyerEmail($id = null)
    {
        $this->init();
        $detail = $this->envoyerReclamationEmail((int) $id);

        return redirect()->to(base_url('reclamation/show/' . (int) $id))
            ->with($detail !== '' && str_starts_with($detail, 'Email envoyé') ? 'success' : 'error', $detail ?: 'Réclamation introuvable.');
    }

    /**
     * Construit et envoie l'email de réclamation au fournisseur.
     * Retourne un message lisible (vide si la réclamation n'existe pas).
     */
    private function envoyerReclamationEmail(int $reclamationId): string
    {
        $db = \Config\Database::connect();
        $recl = $db->table('reclamation r')
            ->select('r.*, bc.reference AS bc_reference, f.nom AS fournisseur_nom, f.email AS fournisseur_email')
            ->join('bon_commande bc', 'bc.id = r.bc_id', 'left')
            ->join('fournisseur f', 'f.id = bc.fournisseur_id', 'left')
            ->where('r.id', $reclamationId)
            ->get()->getRowArray();

        if (! $recl) {
            return '';
        }

        $sujet = 'Réclamation n°' . $recl['id'] . ' - BC ' . ($recl['bc_reference'] ?? '#');
        $corps = "Bonjour,\n\n"
            . "Nous vous adressons une réclamation concernant le bon de commande " . ($recl['bc_reference'] ?? '#') . ".\n\n"
            . "Type : " . $recl['type'] . "\n"
            . "Détail : " . ($recl['commentaire'] ?? '') . "\n\n"
            . "Merci de bien vouloir traiter ce dossier dans les meilleurs délais.\n\n"
            . "Cordialement,\nLe service achats";

        $destinataire = $recl['fournisseur_email'] ?? '';
        if ($destinataire === '' || $destinataire === null) {
            return 'Aucune adresse email renseignée pour le fournisseur.';
        }

        $resultat = (new \App\Services\MailService())->envoyer($destinataire, $sujet, $corps, $this->userId);
        return $resultat['message'];
    }
}
