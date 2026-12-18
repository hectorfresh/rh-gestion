<?php namespace App\Models;

use CodeIgniter\Model;

class ClientModel extends Model
{
    protected $table            = 'client';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'nom',
        'contact',
        'email',
        'telephone',
        'adresse',
        'ville',
        'code_postal',
        'pays',
        'tva_intra',
        'plafond_credit',
        'conditions_paiement',
        'actif'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function listActif()
    {
        return $this->where('actif', 1)->orderBy('nom')->findAll();
    }

    public function avecEncours(): array
    {
        $clients = $this->where('actif', 1)->findAll();
        $result = [];

        foreach ($clients as $c) {
            $encours = $this->calculerEncours($c['id']);
            $result[] = array_merge($c, $encours);
        }

        return $result;
    }

    public function calculerEncours(int $clientId): array
    {
        // Factures émises non soldées
        $factures = $this->db->table('facture_client')
            ->selectSum('montant_ttc', 'total_ttc')
            ->select('COALESCE(SUM(montant_ttc - (SELECT COALESCE(SUM(ea.montant_applique), 0) FROM encaissement_affectation ea WHERE ea.facture_client_id = facture_client.id)), 0) AS total_restant', false)
            ->where('client_id', $clientId)
            ->whereIn('statut', ['EMITTEE', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])
            ->get()->getRowArray();

        $totalTTC = (float) ($factures['total_ttc'] ?? 0);
        $totalRestant = (float) ($factures['total_restant'] ?? 0);

        // Plafond de crédit
        $client = $this->find($clientId);
        $plafond = (float) ($client['plafond_credit'] ?? 0);
        $disponible = $plafond > 0 ? max(0, $plafond - $totalRestant) : null;

        return [
            'encours_ttc'     => $totalTTC,
            'encours_restant' => $totalRestant,
            'plafond_credit'  => $plafond,
            'credit_disponible' => $disponible,
            'depassement_plafond' => $plafond > 0 && $totalRestant > $plafond
        ];
    }

    public function verifierPlafond(int $clientId, float $montantAjout): bool
    {
        $encours = $this->calculerEncours($clientId);
        if ($encours['plafond_credit'] <= 0) return true;
        return ($encours['encours_restant'] + $montantAjout) <= $encours['plafond_credit'];
    }
}