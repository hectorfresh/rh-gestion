<?php namespace App\Models;

use CodeIgniter\Model;

class InventaireLigneModel extends Model
{
    protected $table            = 'inventaire_ligne';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'inventaire_id',
        'magasin_id',
        'article_id',
        'quantite_physique',
        'quantite_theorique',
        'ecart',
        'motif_ecart',
        'action_quarantaine',    // 'LIBERER', 'RETOUR_FOURNISSEUR', 'REBUT', null
        'valide_par',
        'date_validation'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Enregistrer une ligne de comptage
     */
    public function enregistrerComptage(int $inventaireId, int $magasinId, int $articleId, int $quantitePhysique, int $quantiteTheorique = 0): int
    {
        $ecart = $quantitePhysique - $quantiteTheorique;

        // Vérifier si ligne existe déjà
        $existante = $this->db->table('inventaire_ligne')
            ->where('inventaire_id', $inventaireId)
            ->where('article_id', $articleId)
            ->where('magasin_id', $magasinId)
            ->get()->getRowArray();

        $data = [
            'inventaire_id'      => $inventaireId,
            'magasin_id'         => $magasinId,
            'article_id'         => $articleId,
            'quantite_physique'  => $quantitePhysique,
            'quantite_theorique' => $quantiteTheorique,
            'ecart'              => $ecart
        ];

        if ($existante) {
            $this->update($existante['id'], $data);
            return (int) $existante['id'];
        }

        $this->insert($data);
        return (int) $this->getInsertID();
    }

    /**
     * Récupérer les lignes avec calcul théorique automatique
     */
    public function lignesAvecTheorique(int $inventaireId, bool $aveugle = false): array
    {
        $db = $this->db;

        if ($aveugle) {
            // Mode aveugle : on ne montre pas le théorique
            return $db->table('inventaire_ligne il')
                ->select('il.*, a.code, a.libelle AS designation, a.unite_mesure, m.libelle AS magasin_libelle')
                ->join('article a', 'a.id = il.article_id')
                ->join('magasin m', 'm.id = il.magasin_id', 'left')
                ->where('il.inventaire_id', $inventaireId)
                ->orderBy('a.libelle')
                ->get()->getResultArray();
        }

        // Mode normal : calculer théorique depuis stock_lot
        $sql = "
            SELECT
                il.id,
                il.inventaire_id,
                il.magasin_id,
                il.article_id,
                a.code,
                a.libelle AS designation,
                a.unite_mesure,
                m.libelle AS magasin_libelle,
                il.quantite_physique,
                COALESCE(SUM(sl.quantite), 0) AS quantite_theorique,
                (il.quantite_physique - COALESCE(SUM(sl.quantite), 0)) AS ecart,
                il.motif_ecart,
                il.action_quarantaine,
                il.valide_par,
                il.date_validation
            FROM inventaire_ligne il
            JOIN article a ON a.id = il.article_id
            JOIN magasin m ON m.id = il.magasin_id
            LEFT JOIN stock_lot sl ON sl.article_id = il.article_id
                AND sl.magasin_id = il.magasin_id
                AND sl.statut IN ('DISPONIBLE', 'QUARANTaine')
            WHERE il.inventaire_id = ?
            GROUP BY il.id, a.code, a.libelle, a.unite_mesure, m.libelle, il.quantite_physique, il.motif_ecart, il.action_quarantaine, il.valide_par, il.date_validation
            ORDER BY a.libelle
        ";

        return $db->query($sql, [$inventaireId])->getResultArray();
    }

    /**
     * Valider/Réjecter une ligne d'inventaire (après approbation)
     */
    public function validerLigne(int $ligneId, int $validePar, string $actionQuarantaine = null, string $motifEcart = null): void
    {
        $data = [
            'valide_par'       => $validePar,
            'date_validation'  => date('Y-m-d H:i:s'),
            'action_quarantaine' => $actionQuarantaine
        ];
        if ($motifEcart) {
            $data['motif_ecart'] = $motifEcart;
        }
        $this->update($ligneId, $data);
    }

    /**
     * Lignes avec écart (pour approbation)
     */
    public function lignesAvecEcart(int $inventaireId): array
    {
        return $this->db->table('inventaire_ligne')
            ->where('inventaire_id', $inventaireId)
            ->where('ecart !=', 0)
            ->get()->getResultArray();
    }
}