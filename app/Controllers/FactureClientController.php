<?php namespace App\Controllers;

use App\Controllers\BaseController;

class FactureClientController extends BaseController
{
    protected $model;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model   = new \App\Models\FactureClientModel();
        $this->userId  = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    public function index()
    {
        $this->init();

        $filtres = [
            'statut'      => $this->request->getGet('statut'),
            'client_id'   => $this->request->getGet('client_id'),
            'date_debut'  => $this->request->getGet('date_debut'),
            'date_fin'    => $this->request->getGet('date_fin'),
        ];

        $factures = $this->model->lister($filtres);
        $clients = model('App\Models\ClientModel')->listActif();

        $data = [
            'titre'       => 'Factures clients',
            'active'      => 'facture_client',
            'factures'    => $factures,
            'clients'     => $clients,
            'filtres'     => $filtres,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture_client/index', $data);
    }

    public function creer($commandeClientId = null)
    {
        $this->init();

        $clients = model('App\Models\ClientModel')->listActif();
        $commandes = [];

        if ($commandeClientId) {
            $commandeModel = new \App\Models\CommandeClientModel();
            $commande = $commandeModel->detail($commandeClientId);
            if ($commande) {
                $commandes = [$commande];
            }
        } else {
            $commandeModel = new \App\Models\CommandeClientModel();
            $commandes = $commandeModel->db->table('commande_client')
                ->whereIn('statut', ['LIVREE', 'LIVREE_PARTIELLE'])
                ->orderBy('date_commande', 'DESC')
                ->get()->getResultArray();
        }

        $data = [
            'titre'           => 'Nouvelle facture client',
            'active'          => 'facture_client',
            'clients'         => $clients,
            'commandes'       => $commandes,
            'commandeClientId'=> $commandeClientId,
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        if ($commandeClientId) {
            $commandeModel = new \App\Models\CommandeClientModel();
            $commande = $commandeModel->detail($commandeClientId);
            if ($commande) {
                $data['commande'] = $commande;
                $data['lignesFacturables'] = $commandeModel->getLignesPourFacturation($commandeClientId);
            }
        }

        return $this->vue('facture_client/creer', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'client_id'             => 'integer|required',
            'commande_client_id'    => 'integer',
            'livraison_client_id'   => 'integer',
            'date_facture'          => 'required|valid_date[Y-m-d]',
            'date_echeance'         => 'required|valid_date[Y-m-d]',
            'lignes'                => 'array|required',
            'utilisateur_id'        => 'integer|required'
        ];

        if (!$this->validate($rules)) {
            return $this->respond(['status' => 'error', 'message' => $this->validator->getErrors()], 422);
        }

        $lignesVar = $this->request->getVar('lignes');
        $lignes = [];
        foreach ($lignesVar as $l) {
            $qte = (int) ($l['quantite'] ?? 0);
            if ($qte <= 0) continue;
            $lignes[] = [
                'article_id'            => (int) $l['article_id'],
                'quantite'              => $qte,
                'prix_unitaire'         => (float) $l['prix_unitaire'],
                'remise_pourcent'       => (float) ($l['remise_pourcent'] ?? 0),
                'taux_tva'              => (float) ($l['taux_tva'] ?? 20.0),
                'commande_client_ligne_id' => (int) ($l['commande_client_ligne_id'] ?? 0)
            ];
        }

        if (empty($lignes)) {
            return $this->respond(['status' => 'error', 'message' => 'Aucune ligne valide'], 422);
        }

        try {
            $result = null;
            $commandeClientId = (int) $this->request->getVar('commande_client_id');
            $livraisonClientId = (int) $this->request->getVar('livraison_client_id');

            if ($livraisonClientId) {
                // Créer depuis livraison
                $result = $this->model->creerDepuisLivraison($livraisonClientId, (int) $this->request->getVar('utilisateur_id'));
            } else {
                // Créer manuelle
                $result = $this->model->creerComplet([
                    'client_id'             => (int) $this->request->getVar('client_id'),
                    'commande_client_id'    => $commandeClientId ?: null,
                    'livraison_client_id'   => $livraisonClientId ?: null,
                    'date_facture'          => $this->request->getVar('date_facture'),
                    'date_echeance'         => $this->request->getVar('date_echeance'),
                    'utilisateur_id'        => (int) $this->request->getVar('utilisateur_id'),
                    'commentaire'           => $this->request->getVar('commentaire')
                ], $lignes);
            }

            return $this->respond([
                'status' => 'success',
                'message' => 'Facture #' . $result['facture_id'] . ' créée' . ($result['reference'] ? ' (réf: ' . $result['reference'] . ')' : ''),
                'facture_id' => $result['facture_id']
            ], 201);
        } catch (\DomainException $e) {
            return $this->respond(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            log_message('error', 'Erreur facture client: ' . $e->getMessage());
            return $this->respond(['status' => 'error', 'message' => 'Erreur serveur'], 500);
        }
    }

    public function show($factureId)
    {
        $this->init();

        $facture = $this->model->find($factureId);
        if (!$facture) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Facture introuvable');
        }

        $lignes = $this->model->getLignes($factureId);
        $encaissements = $this->model->getEncaissements($factureId);
        $totalEncaisse = $this->model->totalEncaisse($factureId);
        $resteAEncaisser = max(0, (float) $facture['montant_ttc'] - $totalEncaisse);

        $data = [
            'titre'           => 'Facture #' . $factureId,
            'active'          => 'facture_client',
            'facture'         => $facture,
            'lignes'          => $lignes,
            'encaissements'   => $encaissements,
            'total_encaisse'  => $totalEncaisse,
            'reste_a_encaisser'=> $resteAEncaisser,
            'currentUser'     => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture_client/show', $data);
    }

    // API pour lignes facturables depuis commande
    public function getLignesPourFacturation($commandeId)
    {
        $this->init();
        $commandeModel = new \App\Models\CommandeClientModel();
        $lignes = $commandeModel->getLignesPourFacturation($commandeId);
        return $this->respond(['status' => 'success', 'lignes' => $lignes]);
    }

    // Échéancier
    public function echeancier()
    {
        $this->init();

        $filtres = [
            'client_id'   => $this->request->getGet('client_id'),
            'date_debut'  => $this->request->getGet('date_debut'),
            'date_fin'    => $this->request->getGet('date_fin'),
        ];

        $echeancier = $this->model->echeancier($filtres);
        $clients = model('App\Models\ClientModel')->listActif();

        $data = [
            'titre'         => 'Échéancier factures clients',
            'active'        => 'facture_client',
            'echeancier'    => $echeancier,
            'clients'       => $clients,
            'filtres'       => $filtres,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture_client/echeancier', $data);
    }

    // Factures à encaisser
    public function aEncaisser()
    {
        $this->init();

        $clientId = $this->request->getGet('client_id');
        $factures = $this->model->facturesAEncaisser($clientId);
        $clients = model('App\Models\ClientModel')->listActif();

        $data = [
            'titre'        => 'Factures à encaisser',
            'active'       => 'facture_client',
            'factures'     => $factures,
            'clients'      => $clients,
            'filtreClient' => $clientId,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture_client/a_encaisser', $data);
    }

    // Retards
    public function retards()
    {
        $this->init();

        // Utiliser l'échéancier et filtrer les retards
        $echeancier = $this->model->echeancier([]);
        $facturesRetard = [];
        foreach ($echeancier as $periode) {
            foreach ($periode['factures'] as $f) {
                if ($f['en_retard']) {
                    $facturesRetard[] = $f;
                }
            }
        }

        $data = [
            'titre'       => 'Factures clients en retard',
            'active'      => 'facture_client',
            'factures'    => $facturesRetard,
            'currentUser' => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('facture_client/retards', $data);
    }
    /** Émettre une facture brouillon. */
    public function emettre($factureId)
    {
        $this->init();
        $facture = $this->model->find((int) $factureId);
        if (! $facture) {
            return $this->respond(['status' => 'error', 'message' => 'Facture introuvable.'], 404);
        }
        $this->model->update((int) $factureId, ['statut' => 'EMITTEE']);
        return $this->respond(['status' => 'success', 'message' => 'Facture émise.']);
    }

    /** Annuler une facture (motif obligatoire). */
    public function annuler($factureId)
    {
        $this->init();
        $motif = trim((string) $this->request->getPost('motif'));
        $facture = $this->model->find((int) $factureId);
        if (! $facture) {
            return redirect()->to(base_url('facture_client'))->with('error', 'Facture introuvable.');
        }
        if ($motif === '') {
            return redirect()->back()->with('error', 'Le motif d\'annulation est obligatoire.');
        }
        $this->model->update((int) $factureId, ['statut' => 'ANNULEE', 'commentaire' => $motif]);
        return redirect()->to(base_url('facture_client/show/' . (int) $factureId))->with('success', 'Facture annulée.');
    }
}
