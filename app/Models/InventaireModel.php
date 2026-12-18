<?php namespace App\Models;

use CodeIgniter\Model;

class InventaireModel extends Model
{
    protected $table            = 'inventaire';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'magasin_id',
        'date_inventaire',
        'statut',
        'commentaire',
        'aveugle',           // true = comptage à l'aveugle (sans théorique)
        'approuve_par',
        'date_approbation',
        'cree_par'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Créer un inventaire
     */
    public function creer(array $data): int
    {
        $defaults = [
            'statut'      => 'EN_COURS',
            'aveugle'     => false,
            'date_inventaire' => date('Y-m-d'),
            'cree_par'    => $data['cree_par'] ?? 0
        ];
        $this->insert(array_merge($defaults, $data));
        return (int) $this->getInsertID();
    }

    /**
     * Lister les inventaires
     */
    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('inventaire i')
            ->select('i.*, m.libelle AS magasin_libelle, m.code AS magasin_code, u.nom AS cree_par_nom, u.prenom AS cree_par_prenom, a.nom AS approuve_par_nom, a.prenom AS approuve_par_prenom')
            ->join('magasin m', 'm.id = i.magasin_id')
            ->join('utilisateur u', 'u.id = i.cree_par', 'left')
            ->join('utilisateur a', 'a.id = i.approuve_par', 'left');

        if (!empty($filtres['statut'])) {
            $builder->where('i.statut', $filtres['statut']);
        }
        if (!empty($filtres['magasin_id'])) {
            $builder->where('i.magasin_id', $filtres['magasin_id']);
        }
        if (!empty($filtres['date_debut'])) {
            $builder->where('i.date_inventaire >=', $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $builder->where('i.date_inventaire <=', $filtres['date_fin']);
        }

        return $builder->orderBy('i.date_inventaire', 'DESC')->get()->getResultArray();
    }

    /**
     * Obtenir le détail d'un inventaire avec ses lignes
     */
    public function detailAvecLignes(int $inventaireId): ?array
    {
        $inventaire = $this->find($inventaireId);
        if (!$inventaire) return null;

        $lignes = $this->db->table('inventaire_ligne il')
            ->select('il.*, a.code, a.libelle AS designation, a.unite_mesure, m.libelle AS magasin_libelle')
            ->join('article a', 'a.id = il.article_id')
            ->join('magasin m', 'm.id = il.magasin_id', 'left')
            ->where('il.inventaire_id', $inventaireId)
            ->orderBy('a.libelle')
            ->get()->getResultArray();

        $inventaire['lignes'] = $lignes;
        return $inventaire;
    }

    /**
     * Mettre à jour le statut
     */
    public function changerStatut(int $inventaireId, string $statut, int $approuvePar = null): void
    {
        $data = ['statut' => $statut];
        if ($statut === 'APPROUVE') {
            $data['approuve_par'] = $approuvePar;
            $data['date_approbation'] = date('Y-m-d H:i:s');
        }
        $this->update($inventaireId, $data);
    }
}