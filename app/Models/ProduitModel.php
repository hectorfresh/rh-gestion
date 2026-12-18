<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Compatibilité : l'ancien modèle « produit » pointe désormais sur la table article.
 * Les colonnes virtuelles (reference, designation, seuil_alerte) sont des alias
 * de code, libelle et seuil_mini définis dans le schéma.
 */
class ProduitModel extends Model
{
    protected $table            = 'article';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = false;

    protected $allowedFields = [
        'code', 'libelle', 'type', 'unite_mesure', 'seuil_mini', 'prix_reference', 'actif',
    ];

    // Quantité actuelle en stock (Entrées - Sorties) depuis les mouvements
    public function quantiteStock($produitId = null)
    {
        $sql = "
            SELECT produit_id,
                   SUM(CASE WHEN type_mouvement = 'Entrée' THEN quantite
                            WHEN type_mouvement = 'Sortie' THEN -quantite
                            ELSE 0 END) AS quantite_stock
            FROM mouvement_stock
        ";
        if ($produitId !== null) {
            $sql .= ' WHERE produit_id = ?';
            $params = [$produitId];
        } else {
            $params = [];
        }
        $sql .= ' GROUP BY produit_id';
        return $this->db->query($sql, $params)->getResultArray();
    }
}
