<?php namespace App\Models;

use CodeIgniter\Model;

class FactureClientModel extends Model
{
    protected $table            = 'facture_client';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'client_id',
        'commande_client_id',
        'livraison_client_id',
        'reference',
        'date_facture',
        'date_echeance',
        'taux_tva',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'statut',
        'utilisateur_id',
        'commentaire'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function creerDepuisLivraison(int $livraisonId, int $utilisateurId): array
    {
        $livraisonModel = new \App\Models\LivraisonClientModel();
        $livraison = $livraisonModel->find($livraisonId);
        if (!$livraison) throw new \DomainException('Livraison introuvable');

        $commandeModel = new \App\Models\CommandeClientModel();
        $commande = $commandeModel->find($livraison['commande_client_id']);
        if (!$commande) throw new \DomainException('Commande introuvable');

        // Récupérer lignes livrées non facturées
        $lignesLivraison = $livraisonModel->getLignes($livraisonId);
        $lignesFacturables = [];

        foreach ($lignesLivraison as $ligne) {
            $cclId = $ligne['commande_client_ligne_id'];
            $qteLivree = $ligne['quantite_livree'];
            $etat = $ligne['etat'];

            if ($etat !== 'CONFORME' || $qteLivree <= 0) continue;

            // Quantité déjà facturée sur cette ligne de commande
            $cmdLigne = $this->db->table('commande_client_ligne')->find($cclId);
            $qteDejaFacturee = $cmdLigne['quantite_facturee'] ?? 0;
            $qteFacturable = min($qteLivree, $cmdLigne['quantite_livree'] - $qteDejaFacturee);

            if ($qteFacturable <= 0) continue;

            $lignesFacturables[] = [
                'article_id'      => $ligne['article_id'],
                'quantite'        => $qteFacturable,
                'prix_unitaire'   => $ligne['prix_unitaire'],
                'remise_pourcent' => $ligne['remise_pourcent'],
                'commande_client_ligne_id' => $cclId
            ];
        }

        if (empty($lignesFacturables)) {
            throw new \DomainException('Aucune quantité livrée conforme à facturer');
        }

        $this->db->transBegin();
        try {
            // Calculer totaux (taux TVA figé sur les lignes)
            $totaux = $this->calculerTotauxDepuisLignes($lignesFacturables);

            $reference = 'FC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $dateFacture = date('Y-m-d');
            $conditionsPaiement = $this->getConditionsPaiementClient($commande['client_id']);
            $dateEcheance = date('Y-m-d', strtotime($dateFacture . ' + ' . $conditionsPaiement['delai'] . ' days'));

            $this->insert([
                'client_id'             => $commande['client_id'],
                'commande_client_id'    => $commande['id'],
                'livraison_client_id'   => $livraisonId,
                'reference'             => $reference,
                'date_facture'          => $dateFacture,
                'date_echeance'         => $dateEcheance,
                'taux_tva'              => $totaux['taux_tva_principal'],
                'montant_ht'            => $totaux['montant_ht'],
                'montant_tva'           => $totaux['montant_tva'],
                'montant_ttc'           => $totaux['montant_ttc'],
                'statut'                => 'EMITTEE',
                'utilisateur_id'        => $utilisateurId,
                'commentaire'           => 'Facture depuis livraison #' . $livraisonId
            ]);
            $factureId = (int) $this->getInsertID();

            // Insérer lignes avec taux TVA figés
            foreach ($lignesFacturables as $ligne) {
                $prix = (float) $ligne['prix_unitaire'];
                $qte = (int) $ligne['quantite'];
                $remise = (float) ($ligne['remise_pourcent'] ?? 0);
                $tauxTva = (float) ($ligne['taux_tva'] ?? $totaux['taux_tva_principal']);

                $htLigne = $qte * $prix * (1 - $remise / 100);
                $tvaLigne = $htLigne * $tauxTva / 100;

                $this->db->table('facture_client_ligne')->insert([
                    'facture_client_id'         => $factureId,
                    'article_id'                => $ligne['article_id'],
                    'quantite'                  => $qte,
                    'prix_unitaire'             => $prix,
                    'remise_pourcent'           => $remise,
                    'montant_ligne'             => $htLigne + $tvaLigne,
                    'taux_tva_fige'             => $tauxTva,
                    'commande_client_ligne_id'  => $ligne['commande_client_ligne_id']
                ]);

                // Mettre à jour quantite_facturee
                $this->db->table('commande_client_ligne')
                    ->where('id', $ligne['commande_client_ligne_id'])
                    ->set('quantite_facturee', 'quantite_facturee + ' . $qte, false)
                    ->update();
            }

            // Mettre à jour statut commande
            $commandeModel->mettreAJourStatut($commande['id']);

            $this->db->transCommit();
            return ['facture_id' => $factureId, 'reference' => $reference];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function creerComplet(array $data, array $lignes): array
    {
        $this->db->transBegin();
        try {
            $totaux = $this->calculerTotauxDepuisLignes($lignes);
            $data = array_merge($data, $totaux);

            if (empty($data['reference'])) {
                $data['reference'] = 'FC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            }
            if (empty($data['date_facture'])) {
                $data['date_facture'] = date('Y-m-d');
            }
            if (empty($data['date_echeance'])) {
                $client = new \App\Models\ClientModel();
                $cond = $client->getConditionsPaiementClient($data['client_id']);
                $data['date_echeance'] = date('Y-m-d', strtotime($data['date_facture'] . ' + ' . $cond['delai'] . ' days'));
            }

            $this->insert($data);
            $factureId = (int) $this->getInsertID();

            foreach ($lignes as $ligne) {
                $prix = (float) $ligne['prix_unitaire'];
                $qte = (int) $ligne['quantite'];
                $remise = (float) ($ligne['remise_pourcent'] ?? 0);
                $tauxTva = (float) ($ligne['taux_tva'] ?? $totaux['taux_tva_principal']);

                $htLigne = $qte * $prix * (1 - $remise / 100);
                $tvaLigne = $htLigne * $tauxTva / 100;

                $this->db->table('facture_client_ligne')->insert([
                    'facture_client_id' => $factureId,
                    'article_id'        => $ligne['article_id'],
                    'quantite'          => $qte,
                    'prix_unitaire'     => $prix,
                    'remise_pourcent'   => $remise,
                    'montant_ligne'     => $htLigne + $tvaLigne,
                    'taux_tva_fige'     => $tauxTva
                ]);
            }

            $this->db->transCommit();
            return ['facture_id' => $factureId];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    protected function calculerTotauxDepuisLignes(array $lignes): array
    {
        $ht = 0.0;
        $tva = 0.0;
        $tauxPrincipal = 20.0;

        foreach ($lignes as $l) {
            $prix = (float) $l['prix_unitaire'];
            $qte = (int) $l['quantite'];
            $remise = (float) ($l['remise_pourcent'] ?? 0);
            $taux = (float) ($l['taux_tva'] ?? 20.0);

            $htLigne = $qte * $prix * (1 - $remise / 100);
            $tvaLigne = $htLigne * $taux / 100;

            $ht += $htLigne;
            $tva += $tvaLigne;
            if ($tauxPrincipal === 20.0 && $taux !== 20.0) $tauxPrincipal = $taux;
        }

        return [
            'montant_ht'         => round($ht, 2),
            'montant_tva'        => round($tva, 2),
            'montant_ttc'        => round($ht + $tva, 2),
            'taux_tva_principal' => $tauxPrincipal
        ];
    }

    protected function getConditionsPaiementClient(int $clientId): array
    {
        $client = $this->db->table('client')->find($clientId);
        $cond = $client['conditions_paiement'] ?? '30 jours';
        preg_match('/(\d+)/', $cond, $matches);
        $delai = $matches[1] ?? 30;
        return ['delai' => $delai];
    }

    public function getLignes(int $factureId): array
    {
        return $this->db->table('facture_client_ligne fcl')
            ->select('fcl.*, a.code, a.libelle AS designation, a.unite_mesure')
            ->join('article a', 'a.id = fcl.article_id')
            ->where('fcl.facture_client_id', $factureId)
            ->get()->getResultArray();
    }

    public function getEncaissements(int $factureId): array
    {
        return $this->db->table('encaissement_affectation ea')
            ->select('ea.*, e.date_encaissement, e.mode_paiement, e.reference, u.nom AS user_nom')
            ->join('encaissement e', 'e.id = ea.encaissement_id')
            ->join('utilisateur u', 'u.id = e.utilisateur_id', 'left')
            ->where('ea.facture_client_id', $factureId)
            ->orderBy('e.date_encaissement', 'DESC')
            ->get()->getResultArray();
    }

    public function totalEncaisse(int $factureId): float
    {
        $row = $this->db->table('encaissement_affectation')
            ->selectSum('montant_applique')
            ->where('facture_client_id', $factureId)
            ->get()->getRowArray();
        return (float) ($row['montant_applique'] ?? 0);
    }

    public function resteAEncaisser(int $factureId): float
    {
        $facture = $this->find($factureId);
        if (!$facture) return 0;
        return max(0, (float) $facture['montant_ttc'] - $this->totalEncaisse($factureId));
    }

    public function mettreAJourStatut(int $factureId): void
    {
        $facture = $this->find($factureId);
        if (!$facture) return;

        $encaisse = $this->totalEncaisse($factureId);
        $ttc = (float) $facture['montant_ttc'];

        $statut = 'EMITTEE';
        if ($encaisse >= $ttc - 0.01) {
            $statut = 'PAYEE';
        } elseif ($encaisse > 0) {
            $statut = 'PARTIELLEMENT_PAYEE';
        } elseif ($facture['date_echeance'] < date('Y-m-d')) {
            $statut = 'EN_RETARD';
        }

        if ($facture['statut'] !== $statut) {
            $this->update($factureId, ['statut' => $statut]);
        }
    }

    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('facture_client fc')
            ->select('fc.*, c.nom AS client_nom, u.nom AS commercial_nom, u.prenom AS commercial_prenom,
                cc.reference AS commande_reference')
            ->join('client c', 'c.id = fc.client_id')
            ->join('utilisateur u', 'u.id = fc.utilisateur_id', 'left')
            ->join('commande_client cc', 'cc.id = fc.commande_client_id', 'left');

        if (!empty($filtres['statut'])) $builder->where('fc.statut', $filtres['statut']);
        if (!empty($filtres['client_id'])) $builder->where('fc.client_id', $filtres['client_id']);
        if (!empty($filtres['date_debut'])) $builder->where('fc.date_facture >=', $filtres['date_debut']);
        if (!empty($filtres['date_fin'])) $builder->where('fc.date_facture <=', $filtres['date_fin']);

        return $builder->orderBy('fc.date_facture', 'DESC')->get()->getResultArray();
    }

    public function facturesAEncaisser(int $clientId = null): array
    {
        $builder = $this->db->table('facture_client fc')
            ->select('fc.*, c.nom AS client_nom,
                (SELECT COALESCE(SUM(ea.montant_applique), 0) FROM encaissement_affectation ea WHERE ea.facture_client_id = fc.id) AS encaisse')
            ->join('client c', 'c.id = fc.client_id')
            ->whereIn('fc.statut', ['EMITTEE', 'PARTIELLEMENT_PAYEE', 'EN_RETARD']);

        if ($clientId) $builder->where('fc.client_id', $clientId);

        $factures = $builder->orderBy('fc.date_echeance', 'ASC')->get()->getResultArray();

        foreach ($factures as &$f) {
            $f['encaisse'] = (float) ($f['encaisse'] ?? 0);
            $f['reste_a_encaisser'] = max(0, (float) $f['montant_ttc'] - $f['encaisse']);
            $f['en_retard'] = $f['date_echeance'] < date('Y-m-d') && $f['reste_a_encaisser'] > 0.01;
        }

        return $factures;
    }

    public function echeancier(array $filtres = []): array
    {
        $builder = $this->db->table('facture_client fc')
            ->select('fc.*, c.nom AS client_nom,
                (SELECT COALESCE(SUM(ea.montant_applique), 0) FROM encaissement_affectation ea WHERE ea.facture_client_id = fc.id) AS encaisse')
            ->join('client c', 'c.id = fc.client_id')
            ->whereIn('fc.statut', ['EMITTEE', 'PARTIELLEMENT_PAYEE', 'EN_RETARD']);

        if (!empty($filtres['client_id'])) $builder->where('fc.client_id', $filtres['client_id']);
        if (!empty($filtres['date_debut'])) $builder->where('fc.date_echeance >=', $filtres['date_debut']);
        if (!empty($filtres['date_fin'])) $builder->where('fc.date_echeance <=', $filtres['date_fin']);

        $factures = $builder->orderBy('fc.date_echeance', 'ASC')->get()->getResultArray();

        $echeancier = [];
        foreach ($factures as $f) {
            $encaisse = (float) ($f['encaisse'] ?? 0);
            $reste = max(0, (float) $f['montant_ttc'] - $encaisse);

            $periode = date('Y-m', strtotime($f['date_echeance']));
            if (!isset($echeancier[$periode])) {
                $echeancier[$periode] = [
                    'periode' => $periode,
                    'total_ttc' => 0,
                    'total_encaisse' => 0,
                    'total_reste' => 0,
                    'factures' => []
                ];
            }
            $echeancier[$periode]['total_ttc'] += (float) $f['montant_ttc'];
            $echeancier[$periode]['total_encaisse'] += $encaisse;
            $echeancier[$periode]['total_reste'] += $reste;

            $f['encaisse'] = $encaisse;
            $f['reste_a_encaisser'] = $reste;
            $f['en_retard'] = $f['date_echeance'] < date('Y-m-d') && $reste > 0.01;
            $echeancier[$periode]['factures'][] = $f;
        }

        ksort($echeancier);
        return array_values($echeancier);
    }
}