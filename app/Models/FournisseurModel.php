<?php namespace App\Models;

use CodeIgniter\Model;

class FournisseurModel extends Model
{
    protected $table            = 'fournisseur';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'nom',
        'adresse',
        'ville',
        'distance_km',
        'conditions_paiement'
    ];

    public function listAvecDistance()
    {
        return $this->db->table('fournisseur')
            ->select('*, (SELECT SUM(prix_catalogue) FROM fournisseur_produit WHERE fournisseur_id = fournisseur.id) AS total_catalogue')
            ->orderBy('nom')
            ->get()
            ->getResultArray();
    }
}