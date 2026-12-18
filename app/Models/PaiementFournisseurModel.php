<?php namespace App\Models;

use CodeIgniter\Model;

class PaiementFournisseurModel extends Model
{
    protected $table            = 'paiement';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'fournisseur_id',
        'montant',
        'mode_paiement',
        'reference',
        'date_paiement',
        'utilisateur_id'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // =====================================================================
    // CRUD PAIEMENTS
    // =====================================================================

    /**
     * Créer un paiement avec affectations sur plusieurs factures
     * Contraintes :
     * - Σ affectations ≤ montant du paiement
     * - Σ affectations d'une facture ≤ TTC - avoirs
     * - Seules les factures VALIDÉES sont payables
     */
    public function creerAvecAffectations(array $data, array $affectations): array
    {
        $this->db->transBegin();
        try {
            // Vérifier le fournisseur
            $fournisseur = $this->db->table('fournisseur')->find($data['fournisseur_id']);
            if (!$fournisseur) {
                throw new \DomainException('Fournisseur introuvable');
            }

            // Vérifier le montant total des affectations
            $totalAffectations = array_sum(array_column($affectations, 'montant'));
            if ($totalAffectations > $data['montant'] + 0.01) {
                throw new \DomainException('La somme des affectations ne peut pas dépasser le montant du paiement');
            }

            // Vérifier chaque facture : doit être VALIDÉE et montant ≤ TTC - avoirs - déjà payé
            foreach ($affectations as $aff) {
                $facture = $this->db->table('facture_fournisseur f')
                    ->select('f.*,
                        (SELECT COALESCE(SUM(a.montant_ttc), 0) FROM avoir_fournisseur a WHERE a.facture_fournisseur_id = f.id AND a.statut = "VALIDE") AS total_avoirs,
                        (SELECT COALESCE(SUM(pa.montant_applique), 0) FROM paiement_affectation pa WHERE pa.facture_fournisseur_id = f.id) AS total_paye')
                    ->join('fournisseur fo', 'fo.id = f.fournisseur_id')
                    ->where('f.id', $aff['facture_id'])
                    ->where('f.statut_validation', 'VALIDEE')
                    ->get()->getRowArray();

                if (!$facture) {
                    throw new \DomainException("Facture {$aff['facture_id']} introuvable ou non validée");
                }

                $resteAPayer = max(0, (float)$facture['montant_ttc'] - (float)$facture['total_avoirs'] - (float)$facture['total_paye']);
                if ((float)$aff['montant'] > $resteAPayer + 0.01) {
                    throw new \DomainException("Affectation trop élevée pour la facture {$facture['numero_facture']} : reste à payer $resteAPayer, demandé {$aff['montant']}");
                }

                // Blocage du paiement tant qu'une réclamation est ouverte sur le BC
                $blocage = $this->paiementBloquePourFacture((int) $facture['id']);
                if ($blocage !== null) {
                    throw new \DomainException($blocage);
                }
            }

            // Créer le paiement
            $paiementData = [
                'fournisseur_id'  => $data['fournisseur_id'],
                'montant'         => $data['montant'],
                'mode_paiement'   => $data['mode_paiement'],
                'reference'       => $data['reference'] ?? null,
                'date_paiement'   => $data['date_paiement'],
                'utilisateur_id'  => $data['utilisateur_id']
            ];
            $this->insert($paiementData);
            $paiementId = (int) $this->getInsertID();

            // Créer les affectations
            foreach ($affectations as $aff) {
                $this->db->table('paiement_affectation')->insert([
                    'paiement_id'              => $paiementId,
                    'facture_fournisseur_id'   => $aff['facture_id'],
                    'montant_applique'         => $aff['montant']
                ]);

                // Mettre à jour le statut de règlement de la facture
                $this->mettreAJourStatutReglement($aff['facture_id']);
            }

            $this->db->transCommit();

            return [
                'paiement_id' => $paiementId,
                'affectations' => $affectations
            ];

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Mettre à jour le statut de règlement d'une facture
     * Statuts : À_PAYER, PARTIELLEMENT_PAYEE, SOLDEE, EN_RETARD
     */
    public function mettreAJourStatutReglement(int $factureId): void
    {
        $facture = $this->db->table('facture_fournisseur f')
            ->select('f.montant_ttc, f.date_echeance,
                (SELECT COALESCE(SUM(a.montant_ttc), 0) FROM avoir_fournisseur a WHERE a.facture_fournisseur_id = f.id AND a.statut = "VALIDE") AS total_avoirs,
                (SELECT COALESCE(SUM(pa.montant_applique), 0) FROM paiement_affectation pa WHERE pa.facture_fournisseur_id = f.id) AS total_paye')
            ->where('f.id', $factureId)
            ->get()->getRowArray();

        if (!$facture) return;

        $ttc = (float) $facture['montant_ttc'];
        $avoirs = (float) $facture['total_avoirs'];
        $paye = (float) $facture['total_paye'];
        $netAPayer = max(0, $ttc - $avoirs);

        $statut = 'À_PAYER';
        if ($paye >= $netAPayer - 0.01) {
            $statut = 'SOLDEE';
        } elseif ($paye > 0) {
            $statut = 'PARTIELLEMENT_PAYEE';
        }

        // Vérifier retard
        if ($statut !== 'SOLDEE' && $facture['date_echeance'] < date('Y-m-d')) {
            $statut = 'EN_RETARD';
        }

        $this->db->table('facture_fournisseur')
            ->where('id', $factureId)
            ->update(['statut_reglement' => $statut]);
    }

    /**
     * Obtenir le détail d'un paiement avec ses affectations
     */
    public function detailAvecAffectations(int $paiementId): ?array
    {
        $paiement = $this->find($paiementId);
        if (!$paiement) return null;

        $paiement['fournisseur'] = $this->db->table('fournisseur')->where('id', $paiement['fournisseur_id'])->get()->getRowArray();
        $paiement['affectations'] = $this->db->table('paiement_affectation pa')
            ->select('pa.*, f.numero_facture, f.date_facture, f.montant_ttc, f.statut_reglement')
            ->join('facture_fournisseur f', 'f.id = pa.facture_fournisseur_id')
            ->where('pa.paiement_id', $paiementId)
            ->get()->getResultArray();

        return $paiement;
    }

    /**
     * Lister les paiements avec filtres
     */
    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('paiement p')
            ->select('p.*, f.nom AS fournisseur_nom')
            ->join('fournisseur f', 'f.id = p.fournisseur_id');

        if (!empty($filtres['fournisseur_id'])) {
            $builder->where('p.fournisseur_id', $filtres['fournisseur_id']);
        }
        if (!empty($filtres['date_debut'])) {
            $builder->where('p.date_paiement >=', $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $builder->where('p.date_paiement <=', $filtres['date_fin']);
        }
        if (!empty($filtres['mode_paiement'])) {
            $builder->where('p.mode_paiement', $filtres['mode_paiement']);
        }

        return $builder->orderBy('p.date_paiement', 'DESC')->get()->getResultArray();
    }

    // =====================================================================
    // FACTURES À PAYER / ÉCHÉANCIER
    // =====================================================================

    /**
     * Factures à payer (VALIDÉE, pas soldée) avec reste à payer calculé
     */
    public function facturesAPayer(int $fournisseurId = null): array
    {
        $builder = $this->db->table('facture_fournisseur f')
            ->select('f.*, fo.nom AS fournisseur_nom,
                (SELECT COALESCE(SUM(a.montant_ttc), 0) FROM avoir_fournisseur a WHERE a.facture_fournisseur_id = f.id AND a.statut = "VALIDE") AS total_avoirs,
                (SELECT COALESCE(SUM(pa.montant_applique), 0) FROM paiement_affectation pa WHERE pa.facture_fournisseur_id = f.id) AS total_paye')
            ->join('fournisseur fo', 'fo.id = f.fournisseur_id')
            ->where('f.statut_validation', 'VALIDEE')
            ->whereIn('f.statut_reglement', ['À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD']);

        if ($fournisseurId) {
            $builder->where('f.fournisseur_id', $fournisseurId);
        }

        $factures = $builder->orderBy('f.date_echeance', 'ASC')->get()->getResultArray();

        // Calculer reste à payer pour chaque facture
        foreach ($factures as &$f) {
            $f['total_avoirs'] = (float) ($f['total_avoirs'] ?? 0);
            $f['total_paye'] = (float) ($f['total_paye'] ?? 0);
            $f['net_a_payer'] = max(0, (float) $f['montant_ttc'] - $f['total_avoirs']);
            $f['reste_a_payer'] = max(0, $f['net_a_payer'] - $f['total_paye']);
            $f['en_retard'] = $f['date_echeance'] < date('Y-m-d') && $f['reste_a_payer'] > 0.01;
        }

        return $factures;
    }

    /**
     * Échéancier : factures à payer groupées par mois
     */
    public function echeancier(array $filtres = []): array
    {
        $factures = $this->facturesAPayer($filtres['fournisseur_id'] ?? null);

        if (!empty($filtres['date_debut'])) {
            $factures = array_filter($factures, fn($f) => $f['date_echeance'] >= $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $factures = array_filter($factures, fn($f) => $f['date_echeance'] <= $filtres['date_fin']);
        }

        $echeancier = [];
        foreach ($factures as $f) {
            $periode = date('Y-m', strtotime($f['date_echeance']));
            if (!isset($echeancier[$periode])) {
                $echeancier[$periode] = [
                    'periode' => $periode,
                    'total_ttc' => 0,
                    'total_avoirs' => 0,
                    'total_paye' => 0,
                    'total_reste' => 0,
                    'factures' => []
                ];
            }
            $echeancier[$periode]['total_ttc'] += (float) $f['montant_ttc'];
            $echeancier[$periode]['total_avoirs'] += (float) $f['total_avoirs'];
            $echeancier[$periode]['total_paye'] += (float) $f['total_paye'];
            $echeancier[$periode]['total_reste'] += (float) $f['reste_a_payer'];
            $echeancier[$periode]['factures'][] = $f;
        }

        ksort($echeancier);
        return array_values($echeancier);
    }

    /**
     * Factures en retard
     */
    public function facturesEnRetard(): array
    {
        $factures = $this->facturesAPayer();
        return array_filter($factures, fn($f) => $f['en_retard']);
    }

    // =====================================================================
    // SUIVI PAR FOURNISSEUR
    // =====================================================================

    /**
     * Situation financière par fournisseur
     */
    public function situationParFournisseur(): array
    {
        $fournisseurs = $this->db->table('fournisseur')
            ->where('actif', 1)
            ->orderBy('nom')
            ->get()->getResultArray();

        $result = [];
        foreach ($fournisseurs as $f) {
            $factures = $this->facturesAPayer($f['id']);
            $totalTTC = 0;
            $totalPaye = 0;
            $totalAvoirs = 0;
            $enRetard = 0;

            foreach ($factures as $fact) {
                $totalTTC += (float) $fact['montant_ttc'];
                $totalPaye += (float) $fact['total_paye'];
                $totalAvoirs += (float) $fact['total_avoirs'];
                if ($fact['en_retard']) {
                    $enRetard += (float) $fact['reste_a_payer'];
                }
            }

            if (count($factures) > 0) {
                $result[] = [
                    'fournisseur_id'   => $f['id'],
                    'fournisseur_nom'  => $f['nom'],
                    'nb_factures'      => count($factures),
                    'total_ttc'        => $totalTTC,
                    'total_paye'       => $totalPaye,
                    'total_avoirs'     => $totalAvoirs,
                    'total_restant'    => max(0, $totalTTC - $totalPaye - $totalAvoirs),
                    'en_retard'        => $enRetard
                ];
            }
        }

        return $result;
    }

    // =====================================================================
    // AVOIRS FOURNISSEURS
    // =====================================================================

    /**
     * Créer un avoir fournisseur
     */
    public function creerAvoir(array $data): int
    {
        // Vérifier la facture
        $facture = $this->db->table('facture_fournisseur')->find($data['facture_fournisseur_id']);
        if (!$facture) {
            throw new \DomainException('Facture introuvable');
        }

        // Vérifier le montant de l'avoir (ne peut pas dépasser le TTC de la facture)
        $avoirsExistants = $this->db->table('avoir_fournisseur')
            ->where('facture_fournisseur_id', $data['facture_fournisseur_id'])
            ->where('statut', 'VALIDE')
            ->selectSum('montant_ttc', 'total')
            ->get()->getRowArray();
        $totalAvoirs = (float) ($avoirsExistants['total'] ?? 0);

        if ($totalAvoirs + $data['montant_ttc'] > (float) $facture['montant_ttc'] + 0.01) {
            throw new \DomainException('L\'avoir dépasse le montant de la facture');
        }

        $this->db->table('avoir_fournisseur')->insert($data);
        return (int) $this->db->insertID();
    }

    /**
     * Lister les avoirs
     */
    public function listerAvoirs(array $filtres = []): array
    {
        $builder = $this->db->table('avoir_fournisseur a')
            ->select('a.*, f.numero_facture, fo.nom AS fournisseur_nom')
            ->join('facture_fournisseur f', 'f.id = a.facture_fournisseur_id')
            ->join('fournisseur fo', 'fo.id = a.fournisseur_id');

        if (!empty($filtres['fournisseur_id'])) {
            $builder->where('a.fournisseur_id', $filtres['fournisseur_id']);
        }
        if (!empty($filtres['statut'])) {
            $builder->where('a.statut', $filtres['statut']);
        }

        return $builder->orderBy('a.date_creation', 'DESC')->get()->getResultArray();
    }

    /**
     * Valider un avoir (statut VALIDE)
     */
    public function validerAvoir(int $avoirId): void
    {
        $avoir = $this->db->table('avoir_fournisseur')->find($avoirId);
        if (!$avoir) {
            throw new \DomainException('Avoir introuvable');
        }

        $this->db->table('avoir_fournisseur')
            ->where('id', $avoirId)
            ->update(['statut' => 'VALIDE']);

        // Mettre à jour le statut de règlement de la facture concernée
        $this->mettreAJourStatutReglement($avoir['facture_fournisseur_id']);
    }

    /**
     * Marquer un avoir comme UTILISE (remboursement effectué ou imputé)
     */
    public function marquerAvoirUtilise(int $avoirId): void
    {
        $this->db->table('avoir_fournisseur')
            ->where('id', $avoirId)
            ->update(['statut' => 'UTILISE']);
    }
    /** Avoir fournisseur complet (en-tête + lignes). */
    public function detailAvoir(int $avoirId): ?array
    {
        $avoir = $this->db->table('avoir_fournisseur a')
            ->select('a.*, f.numero_facture, f.montant_ttc AS facture_ttc, fo.nom AS fournisseur_nom,
                      u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom')
            ->join('facture_fournisseur f', 'f.id = a.facture_fournisseur_id', 'left')
            ->join('fournisseur fo', 'fo.id = a.fournisseur_id', 'left')
            ->join('utilisateur u', 'u.id = a.utilisateur_id', 'left')
            ->where('a.id', $avoirId)
            ->get()->getRowArray();

        if (! $avoir) {
            return null;
        }

        $avoir['lignes'] = $this->db->table('avoir_fournisseur_ligne al')
            ->select('al.*, ar.code AS reference, ar.libelle AS designation')
            ->join('article ar', 'ar.id = al.article_id', 'left')
            ->where('al.avoir_fournisseur_id', $avoirId)
            ->get()->getResultArray();

        return $avoir;
    }
    /** Total déjà payé sur une facture fournisseur. */
    public function totalPayeFacture(int $factureId): float
    {
        $row = $this->db->table('paiement_affectation')
            ->selectSum('montant_applique', 'total')
            ->where('facture_fournisseur_id', $factureId)
            ->get()->getRowArray();

        return (float) ($row['total'] ?? 0);
    }
    /** Total des avoirs validés sur une facture fournisseur. */
    public function totalAvoirsFacture(int $factureId): float
    {
        $row = $this->db->table('avoir_fournisseur')
            ->selectSum('montant_ttc', 'total')
            ->where('facture_fournisseur_id', $factureId)
            ->where('statut', 'VALIDE')
            ->get()->getRowArray();

        return (float) ($row['total'] ?? 0);
    }
    /**
     * Retourne un message d'erreur si le paiement de la facture est bloqué,
     * null sinon. Une réclamation ouverte/en cours sur le bon de commande
     * bloque le paiement (désactivable via le paramètre applicatif).
     */
    public function paiementBloquePourFacture(int $factureId): ?string
    {
        $actif = (new \App\Models\ParametreModel())->valeur('blocage_paiement_reclamation', '1');
        if ($actif !== '1') {
            return null;
        }

        $facture = $this->db->table('facture_fournisseur')->where('id', $factureId)->get()->getRowArray();
        if (! $facture || empty($facture['bon_commande_id'])) {
            return null;
        }

        $reclamations = $this->db->table('reclamation')
            ->where('bc_id', (int) $facture['bon_commande_id'])
            ->whereIn('statut', ['OUVERTE', 'EN_COURS'])
            ->get()->getResultArray();

        if (empty($reclamations)) {
            return null;
        }

        $ids = implode(', ', array_column($reclamations, 'id'));
        return "Paiement bloqué : réclamation(s) n°{$ids} encore ouverte(s) sur le bon de commande #{$facture['bon_commande_id']}.";
    }
}
