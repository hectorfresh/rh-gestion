<?php namespace App\Models;

use CodeIgniter\Model;

class DevisModel extends Model
{
    protected $table            = 'devis';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'client_id',
        'reference',
        'date_devis',
        'date_validite',
        'montant_ht',
        'taux_tva',
        'montant_tva',
        'montant_ttc',
        'statut',
        'utilisateur_id',
        'commentaire'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function creerComplet(array $data, array $lignes): array
    {
        $this->db->transBegin();
        try {
            // Calculer totaux
            $totaux = $this->calculerTotaux($lignes);
            $data = array_merge($data, $totaux);

            if (empty($data['reference'])) {
                $data['reference'] = 'DEV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            }

            $this->insert($data);
            $devisId = (int) $this->getInsertID();

            foreach ($lignes as $ligne) {
                $ligne['devis_id'] = $devisId;
                $this->db->table('devis_ligne')->insert($ligne);
            }

            $this->db->transCommit();
            return ['devis_id' => $devisId, 'reference' => $data['reference']];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function calculerTotaux(array $lignes): array
    {
        $ht = 0.0;
        foreach ($lignes as $l) {
            $prix = (float) $l['prix_unitaire'];
            $qte = (int) $l['quantite'];
            $remise = (float) ($l['remise_pourcent'] ?? 0);
            $ht += $qte * $prix * (1 - $remise / 100);
        }
        $taux = (float) ($lignes[0]['taux_tva'] ?? 20.0);
        $tva = $ht * $taux / 100;
        return [
            'montant_ht' => round($ht, 2),
            'taux_tva' => $taux,
            'montant_tva' => round($tva, 2),
            'montant_ttc' => round($ht + $tva, 2)
        ];
    }

    public function getLignes(int $devisId): array
    {
        return $this->db->table('devis_ligne dl')
            ->select('dl.*, a.code, a.libelle AS designation, a.unite_mesure')
            ->join('article a', 'a.id = dl.article_id')
            ->where('dl.devis_id', $devisId)
            ->get()->getResultArray();
    }

    public function accepter(int $devisId, int $utilisateurId): array
    {
        $devis = $this->find($devisId);
        if (!$devis) throw new \DomainException('Devis introuvable');
        if ($devis['statut'] !== 'ENVOYE' && $devis['statut'] !== 'BROUILLON') {
            throw new \DomainException('Seuls les devis envoyés ou brouillons peuvent être acceptés');
        }
        if ($devis['date_validite'] < date('Y-m-d')) {
            throw new \DomainException('Devis expiré');
        }

        $this->update($devisId, ['statut' => 'ACCEPTE']);

        // Créer une commande client depuis le devis
        $commandeModel = new \App\Models\CommandeClientModel();
        $commandeId = $commandeModel->creerDepuisDevis($devisId, $utilisateurId);

        return ['commande_id' => $commandeId];
    }

    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('devis d')
            ->select('d.*, c.nom AS client_nom, u.nom AS commercial_nom, u.prenom AS commercial_prenom')
            ->join('client c', 'c.id = d.client_id')
            ->join('utilisateur u', 'u.id = d.utilisateur_id', 'left');

        if (!empty($filtres['statut'])) $builder->where('d.statut', $filtres['statut']);
        if (!empty($filtres['client_id'])) $builder->where('d.client_id', $filtres['client_id']);
        if (!empty($filtres['date_debut'])) $builder->where('d.date_devis >=', $filtres['date_debut']);
        if (!empty($filtres['date_fin'])) $builder->where('d.date_devis <=', $filtres['date_fin']);

        return $builder->orderBy('d.created_at', 'DESC')->get()->getResultArray();
    }

    public function verifierExpirations(): int
    {
        $expires = $this->where('statut', 'ENVOYE')
            ->where('date_validite <', date('Y-m-d'))
            ->findAll();

        $count = 0;
        foreach ($expires as $d) {
            $this->update($d['id'], ['statut' => 'EXPIRE']);
            $count++;
        }
        return $count;
    }
}