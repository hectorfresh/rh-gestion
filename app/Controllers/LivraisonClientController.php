<?php namespace App\Controllers;

use App\Controllers\BaseController;

class LivraisonClientController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\LivraisonClientModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    public function index()
    {
        $this->init();

        $filtres = [
            'statut'      => $this->request->getGet('statut'),
            'commande_client_id' => $this->request->getGet('commande_client_id'),
            'date_debut'  => $this->request->getGet('date_debut'),
            'date_fin'    => $this->request->getGet('date_fin'),
        ];

        $livraisons = $this->model->lister($filtres);

        $data = [
            'titre'       => 'Livraisons clients',
            'active'      => 'livraison_client',
            'livraisons'  => $livraisons,
            'filtres'     => $filtres,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('livraison_client/index', $data);
    }

    public function creer($commandeClientId)
    {
        $this->init();

        $commandeModel = new \App\Models\CommandeClientModel();
        $commande = $commandeModel->detail($commandeClientId);
        if (!$commande) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Commande introuvable');
        }

        if (!in_array($commande['statut'], ['VALIDEE', 'EN_PREPARATION', 'LIVREE_PARTIELLE'])) {
            throw new \DomainException('Cette commande ne peut pas être livrée (statut: ' . $commande['statut'] . ')');
        }

        $lignes = $commandeModel->getLignesPourLivraison($commandeClientId);

        $data = [
            'titre'           => 'Nouvelle livraison - Commande #' . $commandeClientId,
            'active'          => 'livraison_client',
            'commande'        => $commande,
            'lignes'          => $lignes,
            'commandeClientId'=> $commandeClientId,
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('livraison_client/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'commande_client_id' => 'integer|required',
            'date_livraison'     => 'required|valid_date[Y-m-d]',
            'lignes'             => 'array|required',
            'utilisateur_id'     => 'integer|required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond(['status' => 'error', 'message' => $this->validator->getErrors()], 422);
        }

        $commandeClientId = (int) $this->request->getVar('commande_client_id');
        $dateLivraison = $this->request->getVar('date_livraison');
        $lignesVar = $this->request->getVar('lignes');
        $transporteur = $this->request->getVar('transporteur');
        $referenceTransport = $this->request->getVar('reference_transport');
        $commentaire = $this->request->getVar('commentaire');

        $lignes = [];
        foreach ($lignesVar as $l) {
            $qte = (int) ($l['quantite_livree'] ?? 0);
            if ($qte <= 0) continue;
            $lignes[] = [
                'commande_client_ligne_id' => (int) $l['commande_client_ligne_id'],
                'quantite_livree'          => $qte,
                'etat'                     => $l['etat'] ?? 'CONFORME'
            ];
        }

        if (empty($lignes)) {
            return $this->respond(['status' => 'error', 'message' => 'Aucune ligne avec quantité livrée > 0'], 422);
        }

        try {
            $result = $this->model->creerComplet([
                'commande_client_id' => $commandeClientId,
                'date_livraison'     => $dateLivraison,
                'transporteur'       => $transporteur,
                'reference_transport'=> $referenceTransport,
                'utilisateur_id'     => (int) $this->request->getVar('utilisateur_id'),
                'commentaire'        => $commentaire
            ], $lignes);

            return $this->respond([
                'status' => 'success',
                'message' => 'Livraison #' . $result['livraison_id'] . ' enregistrée. Stock sorti.',
                'livraison_id' => $result['livraison_id']
            ], 201);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            log_message('error', 'Erreur livraison: ' . $e->getMessage());
            return $this->respond(['status' => 'error', 'message' => 'Erreur serveur'], 500);
        }
    }

    public function show($livraisonId)
    {
        $this->init();

        $livraison = $this->model->find($livraisonId);
        if (!$livraison) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Livraison introuvable');
        }

        $lignes = $this->model->getLignes($livraisonId);
        $commandeModel = new \App\Models\CommandeClientModel();
        $commande = $commandeModel->detail($livraison['commande_client_id']);

        $data = [
            'titre'       => 'Livraison #' . $livraisonId,
            'active'      => 'livraison_client',
            'livraison'   => $livraison,
            'lignes'      => $lignes,
            'commande'    => $commande,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('livraison_client/show', $data);
    }

    // Changer statut (expédier, livrer, retour)
    public function changerStatut($livraisonId)
    {
        $this->init();

        $statut = $this->request->getVar('statut');
        $validStatuses = ['EXPEDIEE', 'LIVREE', 'RETOUR'];

        if (!in_array($statut, $validStatuses)) {
            return $this->respond(['status' => 'error', 'message' => 'Statut invalide'], 422);
        }

        $this->model->update($livraisonId, ['statut' => $statut]);

        return $this->respond(['status' => 'success', 'message' => 'Statut mis à jour : ' . $statut]);
    }
}