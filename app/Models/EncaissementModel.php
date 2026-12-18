<?php namespace App\Models;

use CodeIgniter\Model;

class EncaissementModel extends Model
{
    protected $table            = 'encaissement';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'client_id',
        'montant',
        'mode_paiement',
        'reference',
        'date_encaissement',
        'utilisateur_id'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function creerAvecAffectations(array $data, array $affectations): array
    {
        $this->db->transBegin();
        try {
            // Vérifier client
            $client = $this->db->table('client')->find($data['client_id']);
            if (!$client) throw new \DomainException('Client introuvable');

            // Vérifier montant total affectations ≤ montant encaissement
            $totalAff = array_sum(array_column($affectations, 'montant_applique'));
            if ($totalAff > $data['montant'] + 0.01) {
                throw new \DomainException("Total affectations ($totalAff) > montant encaissement ({$data['montant']})");
            }

            // Vérifier chaque facture : VALIDÉE (émise) et montant ≤ reste à encaisser
            $factureModel = new \App\Models\FactureClientModel();
            foreach ($affectations as $aff) {
                $facture = $factureModel->find($aff['facture_client_id']);
                if (!$facture) throw new \DomainException("Facture introuvable: {$aff['facture_client_id']}");
                if (!in_array($facture['statut'], ['EMITTEE', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])) {
                    throw new \DomainException("Facture {$facture['reference']} non payable (statut: {$facture['statut']})");
                }
                $reste = $factureModel->resteAEncaisser($facture['id']);
                if ($aff['montant_applique'] > $reste + 0.01) {
                    throw new \DomainException("Affectation dépasse le reste à encaisser sur {$facture['reference']} (reste: " . number_format($reste, 2) . ")");
                }
            }

            // Créer l'encaissement
            $this->insert($data);
            $encaissementId = (int) $this->getInsertID();

            // Créer les affectations + mettre à jour statuts factures
            foreach ($affectations as $aff) {
                $this->db->table('encaissement_affectation')->insert([
                    'encaissement_id'     => $encaissementId,
                    'facture_client_id'   => $aff['facture_client_id'],
                    'montant_applique'    => $aff['montant_applique']
                ]);

                $factureModel->mettreAJourStatut($aff['facture_client_id']);
            }

            $this->db->transCommit();
            return ['encaissement_id' => $encaissementId];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function getAffectations(int $encaissementId): array
    {
        return $this->db->table('encaissement_affectation ea')
            ->select('ea.*, fc.reference AS facture_reference, fc.date_facture, fc.montant_ttc, fc.statut')
            ->join('facture_client fc', 'fc.id = ea.facture_client_id')
            ->where('ea.encaissement_id', $encaissementId)
            ->get()->getResultArray();
    }

    public function detailAvecAffectations(int $encaissementId): ?array
    {
        $enc = $this->find($encaissementId);
        if (!$enc) return null;

        $enc['client'] = $this->db->table('client')->where('id', $enc['client_id'])->get()->getRowArray();
        $enc['affectations'] = $this->getAffectations($encaissementId);
        $enc['total_affecte'] = array_sum(array_column($enc['affectations'], 'montant_applique'));
        $enc['non_affecte'] = $enc['montant'] - $enc['total_affecte'];

        return $enc;
    }

    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('encaissement e')
            ->select('e.*, c.nom AS client_nom, u.nom AS user_nom, u.prenom AS user_prenom')
            ->join('client c', 'c.id = e.client_id')
            ->join('utilisateur u', 'u.id = e.utilisateur_id', 'left');

        if (!empty($filtres['client_id'])) $builder->where('e.client_id', $filtres['client_id']);
        if (!empty($filtres['date_debut'])) $builder->where('e.date_encaissement >=', $filtres['date_debut']);
        if (!empty($filtres['date_fin'])) $builder->where('e.date_encaissement <=', $filtres['date_fin']);
        if (!empty($filtres['mode_paiement'])) $builder->where('e.mode_paiement', $filtres['mode_paiement']);

        return $builder->orderBy('e.date_encaissement', 'DESC')->get()->getResultArray();
    }

    public function situationParClient(): array
    {
        $clients = $this->db->table('client')->where('actif', 1)->get()->getResultArray();
        $result = [];

        foreach ($clients as $c) {
            $factures = (new \App\Models\FactureClientModel())->facturesAEncaisser($c['id']);
            $totalTTC = 0;
            $totalEncaisse = 0;
            $totalReste = 0;
            $enRetard = 0;

            foreach ($factures as $f) {
                $totalTTC += (float) $f['montant_ttc'];
                $totalEncaisse += (float) $f['encaisse'];
                $totalReste += (float) $f['reste_a_encaisser'];
                if ($f['en_retard']) $enRetard += (float) $f['reste_a_encaisser'];
            }

            if ($totalTTC > 0) {
                $result[] = [
                    'client_id'         => $c['id'],
                    'client_nom'        => $c['nom'],
                    'total_factures'    => count($factures),
                    'total_ttc'         => $totalTTC,
                    'total_encaisse'    => $totalEncaisse,
                    'total_reste'       => $totalReste,
                    'en_retard'         => $enRetard
                ];
            }
        }

        return $result;
    }
}