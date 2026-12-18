<?php namespace App\Controllers;

use App\Controllers\BaseController;

class ProformaController extends BaseController
{
    protected $service;

    protected function init()
    {
        // Injection du service via model() pour bénéficier du conteneur CI4
        $this->service = model('App\Services\ProformaService');
    }

    /**
     * Liste des proformas pour une demande d'achat.
     * Renvoie JSON si AJAX, sinon la vue HTML.
     */
    public function index($demande_achat_id = null)
    {
        $this->init();

        // Récupérer les proformas via le service (qui utilise le model)
        $proformas = $this->service->obtenirOffres((int) $demande_achat_id);

        $data = [
            'titre'       => 'Proformas – Demande #' . $demande_achat_id,
            'active'      => 'proformas',
            'proformas'   => $proformas,
            'demandeId'   => (int) $demande_achat_id,
            'currentUser' => [
                'id'   => (session()->get('user')['id'] ?? null),
                'role' => (session()->get('user')['role'] ?? null) ?? 'employee'
            ]
        ];

        if ($this->request->isAJAX()) {
            return $this->respond($proformas);
        }

        return $this->vue('proforma/index', $data);
    }

    /**
     * Comparatif détaillé des offres proforma.
     * Appelle service->analyserComparatif() (à implémenter dans le service) et passe à la vue.
     * Renvoie JSON si AJAX, sinon la vue HTML.
     */
    public function comparatif($demande_achat_id)
    {
        $this->init();

        $analyse = $this->service->analyserComparatif((int) $demande_achat_id);

        $data = [
            'titre'       => 'Comparatif des offres',
            'active'      => 'proformas',
            'analyse'     => $analyse,
            'demandeId'   => (int) $demande_achat_id,
            'currentUser' => [
                'id'   => (session()->get('user')['id'] ?? null),
                'role' => (session()->get('user')['role'] ?? null) ?? 'employee'
            ]
        ];

        if ($this->request->isAJAX()) {
            return $this->respond($analyse);
        }

        return $this->vue('proforma/comparatif', $data);
    }

    /**
     * Choisir une proforma (sélection de l'offre gagnante).
     * POST seulement. Vérifie : rôle acheteur, utilisateur ≠ demandeur de la DA.
     * Appelle service->validerChoix() (à implémenter dans le service).
     * Renvoie JSON.
     */
    public function choisir($demande_achat_id, $proforma_id)
    {
        // Vérification méthode POST
        if (!$this->request->isAJAX() && !$this->request->getMethod(true) === 'post') {
            return $this->respond([
                'status' => 'error',
                'message' => 'Méthode non autorisée. Utilisez POST.'
            ], 405);
        }

        $this->init();

        $userId = (session()->get('user')['id'] ?? null);
        $userRole = (session()->get('user')['role'] ?? null) ?? 'employee';

        // Vérification serveur : rôle acheteur requis
        if ($userRole !== 'acheteur' && $userRole !== 'dg') {
            return $this->respond([
                'status' => 'error',
                'message' => 'Droits insuffisants : seul un acheteur ou la DG peut sélectionner une offre.'
            ], 403);
        }

        $resultat = $this->service->validerChoix(
            (int) $proforma_id,
            (int) $demande_achat_id,
            $userId,
            $userRole
        );

        return $this->respond($resultat);
    }

    /**
     * Démarrer le circuit d'approbation après choix de la proforma.
     * Lance le workflow : demandeur -> chef hiérarchique -> finance -> DG.
     * Renvoie JSON si AJAX, sinon la vue HTML.
     */
    public function demarrerApprobation($demande_achat_id)
    {
        $this->init();

        $userId = (session()->get('user')['id'] ?? null);
        $userRole = (session()->get('user')['role'] ?? null) ?? 'employee';

        // Récupérer l'état du circuit d'approbation
        $prochain = $this->service->prochainApprover((int) $demande_achat_id, (int) ($userId ?? 0));

        $data = [
            'titre'       => 'Circuit d\'approbation - Demande #' . $demande_achat_id,
            'active'      => 'proformas',
            'prochain'    => $prochain,
            'demandeId'   => (int) $demande_achat_id,
            'currentUser' => ['id' => $userId, 'role' => $userRole]
        ];

        if ($this->request->isAJAX()) {
            return $this->respond($data);
        }

        return $this->vue('proforma/approbation', $data);
    }

    /**
     * Voir l'état du workflow d'approbation pour une demande.
     * Renvoie JSON si AJAX, sinon la vue HTML.
     */
    public function voirApprobation($demande_achat_id)
    {
        $this->init();

        $workflowModel = model('App\Models\WorkflowValidationModel');
        $etapes = $workflowModel->where('objet_type', 'demande_achat')
            ->where('objet_id', (int) $demande_achat_id)
            ->orderBy('id', 'ASC')
            ->findAll();

        $data = [
            'titre'       => 'État approbation - Demande #' . $demande_achat_id,
            'active'      => 'proformas',
            'etapes'      => $etapes,
            'demandeId'   => (int) $demande_achat_id,
            'currentUser' => [
                'id'   => (session()->get('user')['id'] ?? null),
                'role' => (session()->get('user')['role'] ?? null) ?? 'employee'
            ]
        ];

        if ($this->request->isAJAX()) {
            return $this->respond($data);
        }

        return $this->vue('proforma/etat_approbation', $data);
    }
}