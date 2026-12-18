<?php namespace App\Models;

use CodeIgniter\Model;

class MouvementStockModel extends Model
{
    protected $table            = 'mouvement_stock';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'produit_id',
        'magasin_id',
        'type_mouvement',
        'quantite',
        'lot_id',
        'source_type',
        'source_id',
        'source_ligne_id',
        'quantite_signalee',
        'date_mouvement'
    ];

    protected $useTimestamps = false;

    /**
     * Quantité actuelle en stock (Entrée - Sortie) pour un produit donné.
     */
    public function quantiteStock(int $produitId): int
    {
        $row = $this->db->table('mouvement_stock')
            ->selectSum('quantite')
            ->where('produit_id', $produitId)
            ->where('type_mouvement', 'Entrée')
            ->get()->getRowArray();

        $entrees = (int) ($row['quantite'] ?? 0);

        $row = $this->db->table('mouvement_stock')
            ->selectSum('quantite')
            ->where('produit_id', $produitId)
            ->where('type_mouvement', 'Sortie')
            ->get()->getRowArray();

        $sorties = (int) ($row['quantite'] ?? 0);

        return $entrees - $sorties;
    }

    /**
     * Quantité en quarantaine (sorties non acceptées/refusées).
     * Mouvements de type 'Ajustement' avec quantité négative (source RECEPTION).
     */
    public function quantiteQuarantaine(int $produitId): int
    {
        $row = $this->db->table('mouvement_stock')
            ->selectSum('quantite')
            ->where('produit_id', $produitId)
            ->where('type_mouvement', 'Ajustement')
            ->where('quantite <', 0)
            ->get()->getRowArray();

        return abs((int) ($row['quantite'] ?? 0));
    }

    /**
     * Stock total disponible = stock - quarantaine.
     */
    public function stockDisponible(int $produitId): int
    {
        return $this->quantiteStock($produitId) - $this->quantiteQuarantaine($produitId);
    }

    /**
     * Alerte si stock sous le seuil.
     */
    public function verifierSeuilAlerte(int $produitId): array
    {
        $produitModel = new \App\Models\ProduitModel();
        $produit = $produitModel->find($produitId);

        if (!$produit) {
            return ['ok' => false, 'message' => 'Produit introuvable'];
        }

        $stock = $this->stockDisponible($produitId);
        $seuil = (int) ($produit['seuil_alerte'] ?? 0);

        return [
            'ok' => $stock > $seuil,
            'produit' => $produit['designation'],
            'reference' => $produit['reference'],
            'stock_actuel' => $stock,
            'seuil_alerte' => $seuil,
            'en_alerte' => $stock <= $seuil
        ];
    }

    /**
     * Lister tous les produits en alerte de stock.
     */
    public function listeAlertesStock(): array
    {
        $db = $this->db;
        $sql = "
            SELECT p.id, p.reference, p.designation, p.unite_mesure, p.seuil_alerte,
                   COALESCE(SUM(CASE WHEN ms.type_mouvement = 'Entrée' THEN ms.quantite ELSE 0 END), 0)
                   - COALESCE(SUM(CASE WHEN ms.type_mouvement = 'Sortie' THEN ms.quantite ELSE 0 END), 0)
                   - COALESCE(SUM(CASE WHEN ms.type_mouvement = 'Ajustement' AND ms.quantite < 0 THEN ms.quantite ELSE 0 END), 0) AS stock_disponible
            FROM article p
            LEFT JOIN mouvement_stock ms ON ms.produit_id = p.id
            WHERE p.actif = 1 AND p.seuil_alerte > 0
            GROUP BY p.id
            HAVING stock_disponible <= p.seuil_alerte
        ";
        return $db->query($sql)->getResultArray();
    }

    /**
     * Historique des mouvements pour un produit.
     */
    public function historique(int $produitId, int $limite = 50): array
    {
        return $this->db->table('mouvement_stock ms')
            ->select('ms.*, a.reference, a.designation, m.libelle AS magasin')
            ->join('article a', 'a.id = ms.produit_id')
            ->join('magasin m', 'm.id = ms.magasin_id', 'left')
            ->where('ms.produit_id', $produitId)
            ->orderBy('ms.date_mouvement', 'DESC')
            ->limit($limite)
            ->get()->getResultArray();
    }

    /**
     * Ajustement de stock (inventaire, perte, gain).
     */
    public function ajusterStock(int $produitId, int $magasinId, int $quantite, string $motif, string $referenceDoc): array
    {
        $type = $quantite >= 0 ? 'Entrée' : 'Sortie';
        if ($quantite < 0) $quantite = abs($quantite);

        // Pour les ajustements négatifs (pertes), on utilise Ajustement
        if ($type === 'Sortie' && stripos($motif, 'perte') !== false) {
            $type = 'Ajustement';
            $quantite = -$quantite;
        }

        $this->insert([
            'produit_id'     => $produitId,
            'magasin_id'     => $magasinId,
            'type_mouvement' => $type,
            'quantite'       => $quantite,
            'source_type'    => 'AJUSTEMENT',
            'source_id'      => 0,
            'source_ligne_id'=> 0,
            'quantite_signalee' => $quantite,
            'date_mouvement' => date('Y-m-d H:i:s')
        ]);

        return [
            'ok' => true,
            'mouvement_id' => $this->getInsertID(),
            'nouveau_stock' => $this->stockDisponible($produitId)
        ];
    }

    /**
     * Stock par magasin pour un produit.
     */
    public function stockParMagasin(int $produitId): array
    {
        $db = $this->db;
        $sql = "
            SELECT m.id, m.libelle, m.code,
                   COALESCE(SUM(CASE WHEN ms.type_mouvement = 'Entrée' THEN ms.quantite ELSE 0 END), 0)
                   - COALESCE(SUM(CASE WHEN ms.type_mouvement = 'Sortie' THEN ms.quantite ELSE 0 END), 0)
                   - COALESCE(SUM(CASE WHEN ms.type_mouvement = 'Ajustement' AND ms.quantite < 0 THEN ms.quantite ELSE 0 END), 0) AS stock_disponible,
                   COALESCE(SUM(CASE WHEN ms.type_mouvement = 'Ajustement' AND ms.quantite < 0 THEN ms.quantite ELSE 0 END), 0) AS stock_quarantaine
            FROM magasin m
            LEFT JOIN mouvement_stock ms ON ms.magasin_id = m.id AND ms.produit_id = ?
            WHERE m.actif = 1
            GROUP BY m.id, m.libelle, m.code
        ";
        return $db->query($sql, [$produitId])->getResultArray();
    }

    /**
     * Vérifier si un mouvement existe déjà (idempotence).
     */
    public function mouvementExiste(string $sourceType, int $sourceId, int $sourceLigneId): bool
    {
        return $this->db->table('mouvement_stock')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('source_ligne_id', $sourceLigneId)
            ->countAllResults() > 0;
    }
}