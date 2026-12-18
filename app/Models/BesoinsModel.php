<?php namespace App\Models;

use CodeIgniter\Model;

class BesoinsModel extends Model
{
    protected $table            = 'besoin';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'utilisateur_id',
        'departement_id',
        'date_besoin',
        'statut'
    ];

    public function avecLignes($id)
    {
        $db = $this->db;
        $sql = "
            SELECT b.id,
                   b.utilisateur_id,
                   u.nom AS demandeur_nom,
                   u.prenom AS demandeur_prenom,
                   b.departement_id,
                   d.libelle AS departement_libelle,
                   b.date_besoin,
                   b.statut,
                   l.id        AS ligne_id,
                   l.produit_id,
                   p.reference,
                   p.designation,
                   l.quantite_demandee,
                   l.quantite_servie
            FROM besoin b
            JOIN utilisateur u ON u.id = b.utilisateur_id
            LEFT JOIN departement d ON d.id = b.departement_id
            LEFT JOIN besoin_ligne l ON l.besoin_id = b.id
            LEFT JOIN produit p ON p.id = l.produit_id
            WHERE b.id = ?
        ";
        return $db->query($sql, [$id])->getResultArray();
    }

    public function getLignes($besoinId)
    {
        return $this->db->table('besoin_ligne')
            ->select('*, p.reference, p.designation')
            ->join('produit p', 'p.id = besoin_ligne.produit_id')
            ->where('besoin_id', $besoinId)
            ->get->getResultArray();
    }

    public function insertBesoon(array $data)
    {
        return $this->insert($data);
    }
}