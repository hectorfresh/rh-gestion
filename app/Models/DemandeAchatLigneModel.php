<?php

namespace App\Models;

use CodeIgniter\Model;

class DemandeAchatLigneModel extends Model
{
    protected $table         = 'demande_achat_ligne';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $protectFields = false;
}
