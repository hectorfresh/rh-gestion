<?php
namespace App\Models;
use CodeIgniter\Model;

class ArticleModel extends Model
{
    protected $table = 'article';
    protected $allowedFields = ['code','libelle','type','unite_mesure','seuil_mini','prix_reference','actif'];
}
