<?php namespace App\Models;

use CodeIgniter\Model;

class CommandeClientModel extends Model
{
    protected $table            = 'commande_client';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'client_id',
        'devis_id',
        'reference',
        'date_commande',
        'date_livraison_souhaitee',
        'montant_ht',
        'taux_tva',
        'montant_tva',
        'montant_ttc',
        'statut',
        'utilisateur_id',
        'commentaire'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function creerDepuisDevis(int $devisId, int $utilisateurId): int
    {
        $devisModel = new \App\Models\DevisModel();
        $devis = $devisModel->find($devisId);
        if (!$devis) throw new \DomainException('Devis introuvable');

        $lignesDevis = $devisModel->getLignes($devisId);

        // Vérifier stock disponible pour chaque ligne
        $stockService = new \App\Services\StockService();
        foreach ($lignesDevis as $ligne) {
            $dispo = $stockService->stockDisponible($ligne['article_id']);
            if ($dispo < $ligne['quantite']) {
                throw new \DomainException("Stock insuffisant pour {$ligne['designation']} : disponible $dispo, commandé {$ligne['quantite']}");
            }
        }

        $this->db->transBegin();
        try {
            // Créer la commande
            $reference = 'CC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $this->insert([
                'client_id'             => $devis['client_id'],
                'devis_id'              => $devisId,
                'reference'             => $reference,
                'date_commande'         => date('Y-m-d'),
                'date_livraison_souhaitee' => $devis['date_validite'],
                'montant_ht'            => $devis['montant_ht'],
                'taux_tva'              => $devis['taux_tva'],
                'montant_tva'           => $devis['montant_tva'],
                'montant_ttc'           => $devis['montant_ttc'],
                'statut'                => 'VALIDEE',
                'utilisateur_id'        => $utilisateurId,
                'commentaire'           => 'Créée depuis devis #' . $devisId
            ]);
            $commandeId = (int) $this->getInsertID();

            // Créer les lignes + réserver le stock
            foreach ($lignesDevis as $ligne) {
                $this->db->table('commande_client_ligne')->insert([
                    'commande_client_id' => $commandeId,
                    'article_id'         => $ligne['article_id'],
                    'quantite_commandee' => $ligne['quantite'],
                    'quantite_livree'    => 0,
                    'quantite_facturee'  => 0,
                    'prix_unitaire'      => $ligne['prix_unitaire'],
                    'remise_pourcent'    => $ligne['remise_pourcent']
                ]);

                // RÉSERVER LE STOCK (réduit le disponible mais pas le physique)
                $stockService->reserver($ligne['article_id'], $ligne['quantite'], $commandeId, 'COMMANDE_CLIENT');
            }

            // Mettre à jour le devis
            $devisModel->update($devisId, ['statut' => 'ACCEPTE']);

            $this->db->transCommit();
            return $commandeId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function creerComplet(array $data, array $lignes): array
    {
        $this->db->transBegin();
        try {
            // Vérifier stock
            $stockService = new \App\Services\StockService();
            foreach ($lignes as $ligne) {
                $dispo = $stockService->stockDisponible($ligne['article_id']);
                if ($dispo < $ligne['quantite']) {
                    throw new \DomainException("Stock insuffisant : disponible $dispo, demandé {$ligne['quantite']}");
                }
            }

            $totaux = $this->calculerTotaux($lignes);
            $data = array_merge($data, $totaux);

            if (empty($data['reference'])) {
                $data['reference'] = 'CC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            }

            $this->insert($data);
            $commandeId = (int) $this->getInsertID();

            foreach ($lignes as $ligne) {
                $ligne['commande_client_id'] = $commandeId;
                $this->db->table('commande_client_ligne')->insert($ligne);

                // Réserver stock
                $stockService->reserver($ligne['article_id'], $ligne['quantite'], $commandeId, 'COMMANDE_CLIENT');
            }

            $this->db->transCommit();
            return ['commande_id' => $commandeId];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function calculerTotaux(array $lignes): array
    {
        $ht = 0.0;
        foreach ($lignes as $l) {
            $prix = (float) $l['prix_unitaire'];
            $qte = (int) $l['quantite'];
            $remise = (float) ($l['remise_pourcent'] ?? 0);
            $ht += $qte * $prix * (1 - $remise / 100);
        }
        $taux = (float) ($lignes[0]['taux_tva'] ?? 20.0);
        $tva = $ht * $taux / 100;
        return [
            'montant_ht' => round($ht, 2),
            'taux_tva' => $taux,
            'montant_tva' => round($tva, 2),
            'montant_ttc' => round($ht + $tva, 2)
        ];
    }

    public function getLignes(int $commandeId): array
    {
        return $this->db->table('commande_client_ligne ccl')
            ->select('ccl.*, a.code, a.libelle AS designation, a.unite_mesure,
                (ccl.quantite_commandee - ccl.quantite_livree) AS quantite_a_livrer,
                (ccl.quantite_livree - ccl.quantite_facturee) AS quantite_a_facturer')
            ->join('article a', 'a.id = ccl.article_id')
            ->where('ccl.commande_client_id', $commandeId)
            ->get()->getResultArray();
    }

    public function getLignesPourLivraison(int $commandeId): array
    {
        return $this->db->table('commande_client_ligne ccl')
            ->select('ccl.*, a.code, a.libelle AS designation, a.unite_mesure,
                (ccl.quantite_commandee - ccl.quantite_livree) AS quantite_restante')
            ->join('article a', 'a.id = ccl.article_id')
            ->where('ccl.commande_client_id', $commandeId)
            ->where('ccl.quantite_commandee > ccl.quantite_livree')
            ->get()->getResultArray();
    }

    public function getLignesPourFacturation(int $commandeId): array
    {
        return $this->db->table('commande_client_ligne ccl')
            ->select('ccl.*, a.code, a.libelle AS designation, a.unite_mesure,
                (ccl.quantite_livree - ccl.quantite_facturee) AS quantite_facturable')
            ->join('article a', 'a.id = ccl.article_id')
            ->where('ccl.commande_client_id', $commandeId)
            ->where('ccl.quantite_livree > ccl.quantite_facturee')
            ->get()->getResultArray();
    }

    public function mettreAJourStatut(int $commandeId): void
    {
        $lignes = $this->getLignes($commandeId);
        $totalCmd = 0;
        $totalLiv = 0;
        $totalFact = 0;

        foreach ($lignes as $l) {
            $totalCmd += $l['quantite_commandee'];
            $totalLiv += $l['quantite_livree'];
            $totalFact += $l['quantite_facturee'];
        }

        $statut = 'VALIDEE';
        if ($totalLiv === 0) {
            $statut = 'EN_PREPARATION';
        } elseif ($totalLiv >= $totalCmd) {
            $statut = $totalFact >= $totalLiv ? 'FACTUREE' : 'LIVREE';
        } else {
            $statut = 'LIVREE_PARTIELLE';
        }

        $this->update($commandeId, ['statut' => $statut]);
    }

    public function annuler(int $commandeId, int $utilisateurId, string $motif): void
    {
        $this->db->transBegin();
        try {
            $commande = $this->find($commandeId);
            if (!$commande) throw new \DomainException('Commande introuvable');
            if (in_array($commande['statut'], ['LIVREE', 'FACTUREE'])) {
                throw new \DomainException('Impossible d\'annuler une commande déjà livrée/facturée');
            }

            // Libérer les réservations de stock
            $stockService = new \App\Services\StockService();
            $lignes = $this->getLignes($commandeId);
            foreach ($lignes as $ligne) {
                $aLivrer = $ligne['quantite_commandee'] - $ligne['quantite_livree'];
                if ($aLivrer > 0) {
                    $stockService->libererReservation($ligne['article_id'], $aLivrer, $commandeId);
                }
            }

            $this->update($commandeId, ['statut' => 'ANNULEE']);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('commande_client cc')
            ->select('cc.*, c.nom AS client_nom, u.nom AS commercial_nom, u.prenom AS commercial_prenom,
                d.reference AS devis_reference')
            ->join('client c', 'c.id = cc.client_id')
            ->join('utilisateur u', 'u.id = cc.utilisateur_id', 'left')
            ->join('devis d', 'd.id = cc.devis_id', 'left');

        if (!empty($filtres['statut'])) $builder->where('cc.statut', $filtres['statut']);
        if (!empty($filtres['client_id'])) $builder->where('cc.client_id', $filtres['client_id']);
        if (!empty($filtres['date_debut'])) $builder->where('cc.date_commande >=', $filtres['date_debut']);
        if (!empty($filtres['date_fin'])) $builder->where('cc.date_commande <=', $filtres['date_fin']);

        return $builder->orderBy('cc.created_at', 'DESC')->get()->getResultArray();
    }

    public function detail(int $commandeId): ?array
    {
        $cmd = $this->db->table('commande_client cc')
            ->select('cc.*, c.*, u.nom AS commercial_nom, u.prenom AS commercial_prenom,
                d.reference AS devis_reference')
            ->join('client c', 'c.id = cc.client_id')
            ->join('utilisateur u', 'u.id = cc.utilisateur_id', 'left')
            ->join('devis d', 'd.id = cc.devis_id', 'left')
            ->where('cc.id', $commandeId)
            ->get()->getRowArray();

        if (!$cmd) return null;

        $cmd['lignes'] = $this->getLignes($commandeId);
        $cmd['livraisons'] = $this->db->table('livraison_client')
            ->where('commande_client_id', $commandeId)
            ->orderBy('date_livraison', 'DESC')
            ->get()->getResultArray();
        $cmd['factures'] = $this->db->table('facture_client')
            ->where('commande_client_id', $commandeId)
            ->orderBy('date_facture', 'DESC')
            ->get()->getResultArray();

        return $cmd;
    }
}