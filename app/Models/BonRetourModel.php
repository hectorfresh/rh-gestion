<?php namespace App\Models;

use CodeIgniter\Model;

class BonRetourModel extends Model
{
    protected $table            = 'retour_fournisseur';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'reclamation_id',
        'reception_ligne_id',
        'motif_retour',
        'statut',
        'avoir_id',
        'date_retour'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Créer un bon de retour depuis une réclamation
     */
    public function creerDepuisReclamation(int $reclamationId, int $fournisseurId, string $motif): int
    {
        $this->insert([
            'reclamation_id'     => $reclamationId,
            'motif_retour'       => $motif,
            'statut'             => 'EN_COURS',
            'date_retour'        => date('Y-m-d H:i:s')
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * Créer un bon de retour depuis une ligne de réception (refus)
     */
    public function creerDepuisReceptionLigne(int $receptionLigneId, int $fournisseurId, string $motif): int
    {
        // Un retour fournisseur est rattaché à une réclamation :
        // on réutilise celle de la ligne de réception, ou on la crée.
        $reclamation = $this->db->table('reclamation')
            ->where('reception_ligne_id', $receptionLigneId)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if (! $reclamation) {
            $rl = $this->db->table('reception_ligne rl')
                ->select('rl.*, bcl.bon_commande_id')
                ->join('bon_commande_ligne bcl', 'bcl.id = rl.bon_commande_ligne_id')
                ->where('rl.id', $receptionLigneId)
                ->get()->getRowArray();

            if (! $rl) {
                throw new \DomainException('Ligne de réception introuvable.');
            }

            $this->db->table('reclamation')->insert([
                'bc_id'              => $rl['bon_commande_id'],
                'bc_ligne_id'        => $rl['bon_commande_ligne_id'],
                'reception_ligne_id' => $receptionLigneId,
                'type'               => 'AUTRE',
                'commentaire'        => $motif,
                'statut'             => 'OUVERTE',
                'date_creation'      => date('Y-m-d H:i:s'),
            ]);

            $reclamationId = (int) $this->db->insertID();
        } else {
            $reclamationId = (int) $reclamation['id'];
        }

        $this->insert([
            'reclamation_id'     => $reclamationId,
            'reception_ligne_id' => $receptionLigneId,
            'motif_retour'       => $motif,
            'statut'             => 'EN_COURS',
            'date_retour'        => date('Y-m-d H:i:s')
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * Ajouter une ligne au bon de retour
     */
    public function ajouterLigne(int $retourId, int $articleId, int $quantite, string $motifEtat, string $etatFinal = 'REPARABLE'): int
    {
        $this->db->table('retour_fournisseur_ligne')->insert([
            'retour_id'         => $retourId,
            'article_id'        => $articleId,
            'quantite_retournee'=> $quantite,
            'motif_etat'        => $motifEtat,
            'etat_final'        => $etatFinal
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * Lister les retours par réception
     */
    public function listerParReception(int $receptionId): array
    {
        return $this->db->table('retour_fournisseur rf')
            ->select('rf.*, r.numero_bl_fournisseur')
            ->join('reception r', 'r.id = rf.reception_ligne_id', 'left')
            ->where('rf.reception_ligne_id IN (SELECT id FROM reception_ligne WHERE reception_id = ?)', [$receptionId])
            ->orWhere('rf.reclamation_id IN (SELECT id FROM reclamation WHERE reception_ligne_id IN (SELECT id FROM reception_ligne WHERE reception_id = ?))', [$receptionId])
            ->orderBy('rf.date_retour', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Lister tous les retours
     */
    public function listerTous(): array
    {
        return $this->db->table('retour_fournisseur rf')
            ->select('rf.*, f.nom AS fournisseur_nom, r.numero_bl_fournisseur')
            ->join('reclamation rc', 'rc.id = rf.reclamation_id', 'left')
            ->join('bon_commande bc', 'bc.id = rc.bc_id', 'left')
            ->join('fournisseur f', 'f.id = bc.fournisseur_id', 'left')
            ->join('reception r', 'r.id = rf.reception_ligne_id', 'left')
            ->orderBy('rf.date_retour', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Obtenir le détail d'un retour avec ses lignes
     */
    public function detailAvecLignes(int $retourId): ?array
    {
        $retour = $this->find($retourId);
        if (!$retour) return null;

        $retour['lignes'] = $this->db->table('retour_fournisseur_ligne rfl')
            ->select('rfl.*, a.reference, a.designation, a.unite_mesure')
            ->join('article a', 'a.id = rfl.article_id')
            ->where('rfl.retour_id', $retourId)
            ->get()->getResultArray();

        return $retour;
    }

    /**
     * Lier un avoir à un retour
     */
    public function lierAvoir(int $retourId, int $avoirId): void
    {
        $this->update($retourId, [
            'avoir_id' => $avoirId,
            'statut'   => 'TRAITE'
        ]);
    }

    /**
     * Changer le statut d'un retour
     */
    public function changerStatut(int $retourId, string $statut): void
    {
        $this->update($retourId, ['statut' => $statut]);
    }

    /**
     * Récupérer les informations pour créer un retour depuis une réclamation
     */
    public function infosDepuisReclamation(int $reclamationId): ?array
    {
        $reclamation = (new \App\Models\ReclamationModel())->detail($reclamationId);
        if (!$reclamation) return null;

        // Récupérer le fournisseur du BC
        $bc = $this->db->table('bon_commande')
            ->select('fournisseur_id')
            ->where('id', $reclamation['bc_id'])
            ->get()->getRowArray();

        if (!$bc) return null;

        return [
            'reclamation_id' => $reclamationId,
            'fournisseur_id' => $bc['fournisseur_id'],
            'article_id'     => $reclamation['article_id'],
            'quantite'       => $reclamation['quantite_refusee'] ?? 0,
            'motif'          => $reclamation['commentaire']
        ];
    }
}