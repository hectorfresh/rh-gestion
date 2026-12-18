<?php namespace App\Models;

use CodeIgniter\Model;

class MagasinModel extends Model
{
    protected $table            = 'magasin';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'code',
        'libelle',
        'emplacement',
        'actif'
    ];

    public function listActif()
    {
        return $this->where('actif', 1)
            ->orderBy('libelle')
            ->findAll();
    }
}