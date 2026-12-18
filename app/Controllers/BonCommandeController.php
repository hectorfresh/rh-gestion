<?php namespace App\Controllers;

use App\Controllers\BaseController;

class BonCommandeController extends BaseController
{
    protected $model;
    protected $userId;

    protected function init()
    {
        $this->model = new \App\Models\BonCommandeModel();
        $this->userId = (session()->get('user')['id'] ?? null);
    }

    public function index()
    {
        $this->init();

        $bcList = $this->model->db->table('bon_commande bc')
            ->select('bc.*, f.nom AS fournisseur_nom, CONCAT("DA-", da.id) AS da_ref, da.utilisateur_id')
            ->join('fournisseur f', 'f.id = bc.fournisseur_id')
            ->join('demande_achat da', 'da.id = bc.demande_achat_id')
            ->orderBy('bc.date_creation', 'DESC')
            ->get()
            ->getResultArray();

        $data = [
            'titre'       => 'Bons de commande',
            'active'      => 'bon_commande',
            'bcList'      => $bcList,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('bon_commande/index', $data);
    }

    public function show($id)
    {
        $this->init();

        $bc = $this->model->detail($id);
        if (!$bc) {
            return $this->respond(['status' => 'error', 'message' => 'BC introuvable.'], 404);
        }

        $data = [
            'titre'       => 'Bon de commande #' . $id,
            'active'      => 'bon_commande',
            'bc'          => $bc,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('bon_commande/show', $data);
    }

    public function pdf($id)
    {
        $this->init();

        $bc = $this->model->detail($id);
        if (!$bc) {
            return $this->respond(['status' => 'error', 'message' => 'BC introuvable.'], 404);
        }

        $data = [
            'titre'       => 'Bon de commande #' . $id,
            'active'      => 'bon_commande',
            'bc'          => $bc,
            'lignes'      => $bc['lignes'],
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('bon_commande/pdf', $data);
    }

    public function updateStatut($id, $nouveauStatut)
    {
        $this->init();

        $statutsValides = ['BROUILLON', 'VALIDE', 'RECU_PARTIAL', 'CLOTURE'];
        if (!in_array($nouveauStatut, $statutsValides, true)) {
            return $this->respond(['status' => 'error', 'message' => 'Statut invalide.'], 422);
        }

        $this->model->update($id, ['statut' => $nouveauStatut]);

        // Audit
        model('App\Models/AuditLogModel')->insert([
            'utilisateur_id' => $this->userId,
            'action'         => 'bon_commande.statut',
            'entite'         => 'bon_commande',
            'entite_id'      => $id,
            'details_json'   => json_encode(['nouveau_statut' => $nouveauStatut], JSON_UNESCAPED_UNICODE),
            'ip'             => $this->request->getIPAddress(),
            'created_at'     => date('Y-m-d H:i:s')
        ]);

        return $this->respond(['status' => 'success', 'message' => 'Statut mis à jour.']);
    }

    public function creerReception($id)
    {
        $this->init();

        $bc = $this->model->find($id);
        if (!$bc) {
            return $this->respond(['status' => 'error', 'message' => 'BC introuvable.'], 404);
        }

        $lignesBC = $this->model->getLignes($id);

        $data = [
            'titre'         => 'Nouvelle réception – BC #' . $id,
            'active'        => 'reception',
            'bonCommandeId' => (int) $id,
            'bonCommande'   => $bc,
            'bc'            => $bc,
            'lignesBC'      => $lignesBC,
            'currentUser'   => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('reception/create', $data);
    }
}