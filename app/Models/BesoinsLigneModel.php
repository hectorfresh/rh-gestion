<?php namespace App\Models;

use CodeIgniter\Model;

class BesoinsLigneModel extends Model
{
    protected $table            = 'besoin_ligne';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'besoin_id',
        'produit_id',
        'quantite_demandee',
        'quantite_servie'
    ];

    public function insertLigne(array $data)
    {
        return $this->insert($data);
    }

    public function updateServie($ligneId, int $qte)
    {
        return $this->update($ligneId, ['quantite_servie' => $qte]);
    }
}