<?php namespace App\Models;

use CodeIgniter\Model;

class ReclamationModel extends Model
{
    protected $table            = 'reclamation';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'bc_id',
        'bc_ligne_id',
        'reception_ligne_id',
        'type',
        'commentaire',
        'statut',
        'motif_retour_fournisseur',
        'date_cloture',
        'cloture_par'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Créer une réclamation depuis une ligne de réception anormale
     */
    public function creerDepuisReception(int $bcId, int $bcLigneId, int $receptionLigneId, string $type, string $commentaire): int
    {
        $this->insert([
            'bc_id'              => $bcId,
            'bc_ligne_id'        => $bcLigneId,
            'reception_ligne_id' => $receptionLigneId,
            'type'               => $type,
            'commentaire'        => $commentaire,
            'statut'             => 'OUVERTE',
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * Lister les réclamations par BC
     */
    public function parBC(int $bcId): array
    {
        return $this->db->table('reclamation r')
            ->select('r.*, p.reference, p.designation, rl.quantite_recue, rl.quantite_acceptee, rl.quantite_refusee')
            ->join('bon_commande_ligne bcl', 'bcl.id = r.bc_ligne_id')
            ->join('article p', 'p.id = bcl.article_id')
            ->join('reception_ligne rl', 'rl.id = r.reception_ligne_id', 'left')
            ->where('r.bc_id', $bcId)
            ->orderBy('r.date_creation', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Lister les réclamations par ligne de réception
     */
    public function parReceptionLigne(int $receptionLigneId): array
    {
        return $this->where('reception_ligne_id', $receptionLigneId)
            ->orderBy('date_creation', 'DESC')
            ->findAll();
    }

    /**
     * Changer le statut d'une réclamation
     */
    public function changerStatut(int $reclamationId, string $nouveauStatut, int $cloturePar = null): void
    {
        $data = ['statut' => $nouveauStatut];
        if ($nouveauStatut === 'CLOTUREE') {
            $data['date_cloture'] = date('Y-m-d H:i:s');
            $data['cloture_par'] = $cloturePar;
        }
        $this->update($reclamationId, $data);
    }

    /**
     * Obtenir le détail d'une réclamation
     */
    public function detail(int $id): ?array
    {
        $row = $this->db->table('reclamation r')
            ->select('r.*,
                bcl.article_id,
                p.reference,
                p.designation,
                p.unite_mesure,
                rl.quantite_recue,
                rl.quantite_acceptee,
                rl.quantite_refusee,
                bc.reference AS bc_reference,
                u.nom AS cloture_par_nom,
                u.prenom AS cloture_par_prenom')
            ->join('bon_commande_ligne bcl', 'bcl.id = r.bc_ligne_id')
            ->join('article p', 'p.id = bcl.article_id')
            ->join('reception_ligne rl', 'rl.id = r.reception_ligne_id', 'left')
            ->join('bon_commande bc', 'bc.id = r.bc_id')
            ->join('utilisateur u', 'u.id = r.cloture_par', 'left')
            ->where('r.id', $id)
            ->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Statistiques des réclamations
     */
    public function stats(): array
    {
        return [
            'ouvertes' => $this->where('statut', 'OUVERTE')->countAllResults(),
            'en_cours' => $this->where('statut', 'EN_COURS')->countAllResults(),
            'cloturees' => $this->where('statut', 'CLOTUREE')->countAllResults(),
        ];
    }
}