<?php namespace App\Models;

use CodeIgniter\Model;

class LivraisonClientModel extends Model
{
    protected $table            = 'livraison_client';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'commande_client_id',
        'reference',
        'date_livraison',
        'transporteur',
        'reference_transport',
        'statut',
        'utilisateur_id',
        'commentaire'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function creerComplet(array $data, array $lignes): array
    {
        $commandeModel = new \App\Models\CommandeClientModel();
        $commande = $commandeModel->find($data['commande_client_id']);
        if (!$commande) throw new \DomainException('Commande client introuvable');

        // Vérifier quantités
        $lignesCmd = $commandeModel->getLignesPourLivraison($data['commande_client_id']);
        $mapCmd = [];
        foreach ($lignesCmd as $lc) {
            $mapCmd[$lc['id']] = $lc;
        }

        foreach ($lignes as $ligne) {
            $cclId = $ligne['commande_client_ligne_id'];
            if (!isset($mapCmd[$cclId])) {
                throw new \DomainException("Ligne de commande introuvable: $cclId");
            }
            $qteRestante = $mapCmd[$cclId]['quantite_restante'];
            if ($ligne['quantite_livree'] > $qteRestante) {
                throw new \DomainException("Quantité livrée ({$ligne['quantite_livree']}) > restante ($qteRestante) pour {$mapCmd[$cclId]['designation']}");
            }
        }

        $this->db->transBegin();
        try {
            if (empty($data['reference'])) {
                $data['reference'] = 'LIV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            }

            $this->insert($data);
            $livraisonId = (int) $this->getInsertID();

            $stockService = new \App\Services\StockService();

            foreach ($lignes as $ligne) {
                $cclId = $ligne['commande_client_ligne_id'];
                $qteLivree = (int) $ligne['quantite_livree'];
                $etat = $ligne['etat'] ?? 'CONFORME';

                $this->db->table('livraison_client_ligne')->insert([
                    'livraison_client_id'       => $livraisonId,
                    'commande_client_ligne_id'  => $cclId,
                    'quantite_livree'           => $qteLivree,
                    'quantite_retour'           => 0,
                    'etat'                      => $etat
                ]);

                // SORTIE DE STOCK (une seule fois) - consomme la réservation
                if ($etat === 'CONFORME' && $qteLivree > 0) {
                    $article = $this->db->table('commande_client_ligne')
                        ->select('article_id')
                        ->where('id', $cclId)
                        ->get()->getRowArray();

                    if ($article) {
                        // Convertir réservation -> sortie effective
                        $stockService->consommerReservation($article['article_id'], $qteLivree, $livraisonId, 'LIVRAISON_CLIENT');

                        // Mettre à jour quantite_livree sur la ligne commande
                        $this->db->table('commande_client_ligne')
                            ->where('id', $cclId)
                            ->set('quantite_livree', 'quantite_livree + ' . $qteLivree, false)
                            ->update();
                    }
                }
            }

            // Mettre à jour statut commande
            $commandeModel->mettreAJourStatut($data['commande_client_id']);

            $this->db->transCommit();
            return ['livraison_id' => $livraisonId];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function getLignes(int $livraisonId): array
    {
        return $this->db->table('livraison_client_ligne lcl')
            ->select('lcl.*, ccl.article_id, a.code, a.libelle AS designation, a.unite_mesure,
                ccl.prix_unitaire, ccl.remise_pourcent')
            ->join('commande_client_ligne ccl', 'ccl.id = lcl.commande_client_ligne_id')
            ->join('article a', 'a.id = ccl.article_id')
            ->where('lcl.livraison_client_id', $livraisonId)
            ->get()->getResultArray();
    }

    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('livraison_client lc')
            ->select('lc.*, cc.reference AS commande_reference, c.nom AS client_nom, u.nom AS magasinier_nom')
            ->join('commande_client cc', 'cc.id = lc.commande_client_id')
            ->join('client c', 'c.id = cc.client_id')
            ->join('utilisateur u', 'u.id = lc.utilisateur_id', 'left');

        if (!empty($filtres['statut'])) $builder->where('lc.statut', $filtres['statut']);
        if (!empty($filtres['commande_client_id'])) $builder->where('lc.commande_client_id', $filtres['commande_client_id']);
        if (!empty($filtres['date_debut'])) $builder->where('lc.date_livraison >=', $filtres['date_debut']);
        if (!empty($filtres['date_fin'])) $builder->where('lc.date_livraison <=', $filtres['date_fin']);

        return $builder->orderBy('lc.date_livraison', 'DESC')->get()->getResultArray();
    }
}