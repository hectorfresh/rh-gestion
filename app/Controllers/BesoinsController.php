<?php namespace App\Controllers;

use App\Controllers\BaseController;

class BesoinsController extends BaseController
{
    protected $model;
    protected $ligneModel;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->model       = new \App\Models\BesoinsModel();
        $this->ligneModel  = new \App\Models\BesoinsLigneModel();
        $this->userId      = (session()->get('user')['id'] ?? null);
        $this->userRole    = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    public function create()
    {
        $this->init();
        $produits = model('App\Models/ProduitModel')
            ->select('id, reference, designation, unite_mesure')
            ->orderBy('reference')
            ->findAll();

        $data = [
            'titre'       => 'Nouveau besoin',
            'active'      => 'besoins',
            'produits'    => $produits,
            'currentUser' => [
                'id'   => $this->userId,
                'role' => $this->userRole
            ]
        ];

        return $this->vue('besoins/create', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'utilisateur_id' => 'integer|required',
            'departement_id' => 'integer',
            'date_besoin'    => 'valid_date|required',
            'lignes'         => 'required',
            'lignes.*.produit_id'   => 'integer|required',
            'lignes.*.quantite_demandee' => 'integer|required|greater_than_equal_to[1]'
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $data = [
            'utilisateur_id' => (int)$this->request->getVar('utilisateur_id'),
            'departement_id' => $this->request->getVar('departement_id') ?? null,
            'date_besoin'    => $this->request->getVar('date_besoin'),
            'statut'         => 'EN_ATTENTE_MANAGER'
        ];

        $besoinId = $this->model->insertBesoon($data);

        $lignesVar = $this->request->getVar('lignes');
        $stockOk   = true;

        foreach ($lignesVar as $l) {
            $prodId = (int)$l['produit_id'];
            $qDem   = (int)$l['quantite_demandee'];

            $stock = $this->db->query(
                "SELECT SUM(
                        CASE WHEN type_mouvement = 'Entrée'  THEN quantite
                             WHEN type_mouvement = 'Sortie' THEN -quantite
                             ELSE 0 END
                     ) AS solde
                   FROM mouvement_stock
                   WHERE produit_id = ?",
                [$prodId]
            )->getRow()['solde'] ?? 0;

            if ($stock < $qDem) {
                $stockOk = false;
            }

            $this->ligneModel->insertLigne([
                'besoin_id'       => $besoinId,
                'produit_id'      => $prodId,
                'quantite_demandee' => $qDem,
                'quantite_servie' => 0
            ]);
        }

        if ($stockOk) {
            $this->model->update($besoinId, ['statut' => 'VALIDE_STOCK']);
            foreach ($lignesVar as $l) {
                $prodId = (int)$l['produit_id'];
                $qDem   = (int)$l['quantite_demandee'];
                $this->db->table('mouvement_stock')->insert([
                    'produit_id'        => $prodId,
                    'entrepot_id'       => 1,
                    'type_mouvement'    => 'Sortie',
                    'quantite'          => $qDem,
                    'reference_doc'     => 'BESOIN-' . $besoinId,
                    'date_mouvement'    => date('Y-m-d H:i:s')
                ]);
            }
        } else {
            $this->model->update($besoinId, ['statut' => 'A_ACHETER']);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Besoin n°' . $besoinId . ' créé avec statut «' . $this->model->find($besoinId)['statut'] . '».',
            'besoin_id' => $besoinId
        ], 201);
    }

    public function valider($id)
    {
        $this->init();

        if ($this->userRole !== 'manager') {
            return $this->respond([
                'status' => 'error',
                'message' => 'Seuls les managers peuvent valider un besoin.'
            ], 403);
        }

        $besoin = $this->model->avecLignes($id);
        if (!$besoin) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Besoin introuvable.'
            ], 404);
        }

        if (in_array($besoin['statut'], ['VALIDE_STOCK', 'A_ACHETER', 'REJETE'])) {
            return $this->respond([
                'status' => 'info',
                'message' => 'Le besoin est déjà dans l\'état «' . $besoin['statut'] . '».'
            ]);
        }

        $stockOk = true;
        foreach ($besoin['lignes'] as $l) {
            $prodId = $l['produit_id'];
            $qDem   = $l['quantite_demandee'];

            $stock = $this->db->query(
                "SELECT SUM(
                        CASE WHEN type_mouvement = 'Entrée'  THEN quantite
                             WHEN type_mouvement = 'Sortie' THEN -quantite
                             ELSE 0 END
                     ) AS solde
                   FROM mouvement_stock
                   WHERE produit_id = ?",
                [$prodId]
            )->getRow()['solde'] ?? 0;

            if ($stock < $qDem) {
                $stockOk = false;
                break;
            }
        }

        if ($stockOk) {
            $this->model->update($id, ['statut' => 'VALIDE_STOCK']);
            foreach ($besoin['lignes'] as $l) {
                $this->db->table('mouvement_stock')->insert([
                    'produit_id'        => $l['produit_id'],
                    'entrepot_id'       => 1,
                    'type_mouvement'    => 'Sortie',
                    'quantite'          => $l['quantite_demandee'],
                    'reference_doc'     => 'BESOIN-VALID-' . $id,
                    'date_mouvement'    => date('Y-m-d H:i:s')
                ]);
            }
            $nouveauStatut = 'VALIDE_STOCK';
        } else {
            $this->model->update($id, ['statut' => 'A_ACHETER']);
            $nouveauStatut = 'A_ACHETER';
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'Besoin n°' . $id . ' passé en «' . $nouveauStatut . '».',
            'besoin_id' => $id,
            'statut'    => $nouveauStatut
        ]);
    }
}
    