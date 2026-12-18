<?php namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\DemandeAchatModel;
use App\Models\DemandeAchatLigneModel;
use App\Models\ArticleModel;
use App\Models\UtilisateurModel;
use App\Models\NotificationModel;
use App\Models\AuditLogModel;

class DemandeAchatController extends BaseController
{
    protected $model;
    protected $ligneModel;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model = new DemandeAchatModel();
        $this->ligneModel = new DemandeAchatLigneModel();
        $this->userId = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    public function index()
    {
        $this->init();

        // Récupérer selon le rôle
        $role = $this->userRole;

        if ($role === 'employee') {
            $das = $this->model->db->table('demande_achat da')
                ->select('da.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, d.libelle AS departement_libelle, sd.libelle AS statut_libelle')
                ->join('utilisateur u', 'u.id = da.utilisateur_id')
                ->join('departement d', 'd.id = da.departement_id', 'left')
                ->join('statut_da sd', 'sd.id = da.statut_id', 'left')
                ->where('da.utilisateur_id', $this->userId)
                ->orderBy('da.created_at', 'DESC')
                ->get()->getResultArray();
        } elseif ($role === 'chef_hierarchique') {
            // Voir DA de son équipe
            $salarie = $this->model->db->table('salarie s')
                ->where('s.utilisateur_id', $this->userId)
                ->where('s.actif', 1)
                ->first();
            $deptId = $salarie ? (int) $salarie['departement_id'] : 0;

            $das = $this->model->db->table('demande_achat da')
                ->select('da.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, d.libelle AS departement_libelle, sd.libelle AS statut_libelle')
                ->join('utilisateur u', 'u.id = da.utilisateur_id')
                ->join('departement d', 'd.id = da.departement_id', 'left')
                ->join('statut_da sd', 'sd.id = da.statut_id', 'left')
                ->where('da.departement_id', $deptId)
                ->orderBy('da.created_at', 'DESC')
                ->get()->getResultArray();
        } elseif (in_array($role, ['acheteur', 'finance', 'dg'], true)) {
            $das = $this->model->db->table('demande_achat da')
                ->select('da.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, d.libelle AS departement_libelle, sd.libelle AS statut_libelle')
                ->join('utilisateur u', 'u.id = da.utilisateur_id')
                ->join('departement d', 'd.id = da.departement_id', 'left')
                ->join('statut_da sd', 'sd.id = da.statut_id', 'left')
                ->orderBy('da.created_at', 'DESC')
                ->get()->getResultArray();
        } else {
            $das = [];
        }

        $data = [
            'titre'       => 'Demandes d\'achat',
            'active'      => 'demandes_achat',
            'das'         => $das,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('demande_achat/index', $data);
    }

    public function create()
    {
        $this->init();

        // Récupérer les articles pour le formulaire
        $articles = $this->model->db->table('article')
            ->where('actif', 1)
            ->orderBy('code')
            ->get()->getResultArray();

        $departements = $this->model->db->table('departement')
            ->where('actif', 1)
            ->orderBy('libelle')
            ->get()->getResultArray();

        $data = [
            'titre'        => 'Nouvelle demande d\'achat',
            'active'       => 'demandes_achat',
            'articles'     => $articles,
            'departements' => $departements,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('demande_achat/create', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'departement_id' => 'integer|required',
            'justification'  => 'required|max_length[500]',
            'urgence'       => 'in_list[0,1]',
            'lignes'         => 'required',
            'lignes.*.article_id'   => 'integer|required',
            'lignes.*.quantite'   => 'integer|required|greater_than_equal_to[1]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $data = [
            'departement_id' => (int) $this->request->getVar('departement_id'),
            'justification'  => $this->request->getVar('justification'),
            'urgence'       => (int) $this->request->getVar('urgence'),
        ];

        $resultat = (new \App\Services\DemandeAchatService())->creerDemande($data, $this->userId);

        if (!$resultat['ok']) {
            return $this->respond(['status' => 'error', 'message' => $resultat['message']], 422);
        }

        return $this->respond([
            'status' => 'success',
            'message' => $resultat['message'],
            'demande_id' => $resultat['demande_id'],
            'montant_estime' => $resultat['montant_estime']
        ], 201);
    }

    public function detail($id)
    {
        $this->init();

        $resultat = (new \App\Services\DemandeAchatService())->detailDemande($id);

        if (!$resultat['ok']) {
            return $this->respond(['status' => 'error', 'message' => $resultat['message']], 404);
        }

        $data = [
            'titre'       => 'Détail demande #' . $id,
            'active'      => 'demandes_achat',
            'demande'     => $resultat['demande'],
            'etapes'      => $resultat['etapes'],
            'historique'  => $resultat['historique'],
            'montant_estime' => $resultat['montant_estime'],
            'urgente'     => $resultat['urgente'],
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('demande_achat/detail', $data);
    }

    public function mesDA()
    {
        $this->init();

        $das = (new \App\Services\DemandeAchatService())->mesDemandes();

        $data = [
            'titre'       => 'Mes demandes d\'achat',
            'active'      => 'demandes_achat',
            'das'         => $das,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('demande_achat/mes_da', $data);
    }

    public function mesDAValidation()
    {
        $this->init();

        $das = (new \App\Services\DemandeAchatService())->mesDAValidation();

        $data = [
            'titre'       => 'Mes DA en validation',
            'active'      => 'demandes_achat',
            'das'         => $das,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('demande_achat/validation', $data);
    }

    public function valider($id)
    {
        $this->init();

        $resultat = (new \App\Services\DemandeAchatService())->validerDemande(
            $id,
            $this->userId,
            $this->userRole,
            $this->request->getVar('decision') ?? 'approuver',
            $this->request->getVar('motif')
        );

        return $this->respond($resultat);
    }

    public function approuver($id)
    {
        $this->init();

        $resultat = (new \App\Services\DemandeAchatService())->validerDemande(
            $id,
            $this->userId,
            $this->userRole,
            'approuver',
            $this->request->getVar('motif')
        );

        return $this->respond($resultat);
    }

    public function rejeter($id)
    {
        $this->init();

        $resultat = (new \App\Services\DemandeAchatService())->validerDemande(
            $id,
            $this->userId,
            $this->userRole,
            'rejetter',
            $this->request->getVar('motif')
        );

        return $this->respond($resultat);
    }
}