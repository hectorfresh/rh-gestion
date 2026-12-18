<?php
namespace App\Models;
use CodeIgniter\Model;

class ParametreModel extends Model
{
    protected $table = 'parametre';
    protected $allowedFields = ['cle','valeur','description'];

    /** Valeur d'un paramètre applicatif (avec valeur par défaut). */
    public function valeur(string $cle, ?string $defaut = null): ?string
    {
        $row = $this->where('cle', $cle)->first();
        return $row ? $row['valeur'] : $defaut;
    }

    /** Enregistre (ou met à jour) un paramètre. */
    public function definir(string $cle, ?string $valeur, ?string $description = null): void
    {
        $row = $this->where('cle', $cle)->first();
        if ($row) {
            $this->update($row['id'], ['valeur' => $valeur]);
        } else {
            $this->insert(['cle' => $cle, 'valeur' => $valeur, 'description' => $description]);
        }
    }
}
