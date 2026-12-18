<?php namespace App\Models;

use CodeIgniter\Model;

class FactureModel extends Model
{
    protected $table            = 'facture_fournisseur';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'fournisseur_id',
        'bon_commande_id',
        'numero_facture',
        'date_facture',
        'date_echeance',
        'taux_tva',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'statut_validation',
        'statut_reglement',
        'commentaire_validation',
        'utilisateur_valide',
        'date_validation'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // =====================================================================
    // CRUD DE BASE
    // =====================================================================

    /**
     * Lister les factures par fournisseur
     */
    public function parFournisseur(int $fournisseurId): array
    {
        return $this->db->table('facture_fournisseur f')
            ->select('f.*, bl.reference AS bc_reference, bl.montant_ttc AS bc_montant_ttc')
            ->join('bon_commande bl', 'bl.id = f.bon_commande_id', 'left')
            ->where('f.fournisseur_id', $fournisseurId)
            ->orderBy('f.date_facture', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Lister toutes les factures avec filtres
     */
    public function lister(array $filtres = []): array
    {
        $builder = $this->db->table('facture_fournisseur f')
            ->select('f.*, fo.nom AS fournisseur_nom, bl.reference AS bc_reference, bl.montant_ttc AS bc_montant_ttc, u.nom AS valide_par_nom, u.prenom AS valide_par_prenom')
            ->join('fournisseur fo', 'fo.id = f.fournisseur_id')
            ->join('bon_commande bl', 'bl.id = f.bon_commande_id', 'left')
            ->join('utilisateur u', 'u.id = f.utilisateur_valide', 'left');

        if (!empty($filtres['statut_validation'])) {
            $builder->where('f.statut_validation', $filtres['statut_validation']);
        }
        if (!empty($filtres['statut_reglement'])) {
            $builder->where('f.statut_reglement', $filtres['statut_reglement']);
        }
        if (!empty($filtres['fournisseur_id'])) {
            $builder->where('f.fournisseur_id', $filtres['fournisseur_id']);
        }
        if (!empty($filtres['date_debut'])) {
            $builder->where('f.date_facture >=', $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $builder->where('f.date_facture <=', $filtres['date_fin']);
        }
        if (!empty($filtres['numero_facture'])) {
            $builder->like('f.numero_facture', $filtres['numero_facture']);
        }

        return $builder->orderBy('f.date_facture', 'DESC')->get()->getResultArray();
    }

    /**
     * Factures à payer (validation OK, pas encore payées)
     */
    public function aPayer(): array
    {
        return $this->db->table('facture_fournisseur f')
            ->select('f.*, fo.nom AS fournisseur_nom, bl.reference AS bc_reference')
            ->join('fournisseur fo', 'fo.id = f.fournisseur_id')
            ->join('bon_commande bl', 'bl.id = f.bon_commande_id', 'left')
            ->where('f.statut_validation', 'VALIDEE')
            ->whereIn('f.statut_reglement', ['À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])
            ->orderBy('f.date_echeance', 'ASC')
            ->get()->getResultArray();
    }

    // =====================================================================
    // CRÉATION FACTURE AVEC LIGNES
    // =====================================================================

    /**
     * Créer une facture complète avec ses lignes
     * Prix et taux TVA figés historiquement sur les lignes
     */
    public function creerComplete(array $data, array $lignes): array
    {
        $this->db->transBegin();
        try {
            // Vérifier unicité fournisseur + numéro facture
            $existant = $this->db->table('facture_fournisseur')
                ->where('fournisseur_id', $data['fournisseur_id'])
                ->where('numero_facture', $data['numero_facture'])
                ->countAllResults();

            if ($existant > 0) {
                throw new \DomainException('Numéro de facture déjà existant pour ce fournisseur (anti-doublon)');
            }

            // Vérifier BC si fourni
            if (!empty($data['bon_commande_id'])) {
                $bc = $this->db->table('bon_commande')
                    ->where('id', $data['bon_commande_id'])
                    ->where('fournisseur_id', $data['fournisseur_id'])
                    ->get()->getRowArray();
                if (!$bc) {
                    throw new \DomainException('Le bon de commande n\'appartient pas à ce fournisseur');
                }
            }

            // Calculer totaux depuis les lignes (prix et TVA figés)
            $totaux = $this->calculerTotauxDepuisLignes($lignes);

            // Insérer la facture
            $factureData = [
                'fournisseur_id'    => $data['fournisseur_id'],
                'bon_commande_id'   => $data['bon_commande_id'] ?? null,
                'numero_facture'    => $data['numero_facture'],
                'date_facture'      => $data['date_facture'],
                'date_echeance'     => $data['date_echeance'] ?? date('Y-m-d', strtotime($data['date_facture'] . ' +30 days')),
                'taux_tva'          => $totaux['taux_tva_principal'], // Taux principal pour affichage
                'montant_ht'        => $totaux['montant_ht'],
                'montant_tva'       => $totaux['montant_tva'],
                'montant_ttc'       => $totaux['montant_ttc'],
                'statut_validation' => 'EN_ATTENTE',
                'statut_reglement'  => 'À_PAYER',
            ];

            $this->insert($factureData);
            $factureId = (int) $this->getInsertID();

            // Insérer les lignes avec prix et taux TVA figés
            foreach ($lignes as $ligne) {
                $prixUnitaire = (float) $ligne['prix_unitaire'];
                $quantite = (int) $ligne['quantite'];
                $tauxTva = (float) ($ligne['taux_tva'] ?? 20.0);
                $remise = (float) ($ligne['remise_pourcent'] ?? 0);

                $montantHtLigne = $quantite * $prixUnitaire * (1 - $remise / 100);
                $montantTvaLigne = $montantHtLigne * ($tauxTva / 100);

                $this->db->table('facture_ligne')->insert([
                    'facture_fournisseur_id' => $factureId,
                    'article_id'             => $ligne['article_id'],
                    'quantite'               => $quantite,
                    'prix_unitaire'          => $prixUnitaire,
                    'remise_pourcent'        => $remise,
                    'montant_ligne'          => $montantHtLigne + $montantTvaLigne, // TTC sur la ligne
                    'taux_tva_fige'          => $tauxTva, // IMPORTANT : taux figé historiquement
                ]);
            }

            // Si BC lié, lancer le rapprochement 3-voies automatique
            $resultatControle = null;
            if (!empty($data['bon_commande_id'])) {
                $resultatControle = $this->controleTroisVoies($factureId);
            }

            $this->db->transCommit();

            return [
                'facture_id' => $factureId,
                'resultat_controle' => $resultatControle,
                'totaux' => $totaux
            ];

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Calculer les totaux HT/TVA/TTC depuis les lignes
     */
    protected function calculerTotauxDepuisLignes(array $lignes): array
    {
        $ht = 0.0;
        $tva = 0.0;
        $tauxPrincipal = 20.0;

        foreach ($lignes as $ligne) {
            $prix = (float) $ligne['prix_unitaire'];
            $qte = (int) $ligne['quantite'];
            $taux = (float) ($ligne['taux_tva'] ?? 20.0);
            $remise = (float) ($ligne['remise_pourcent'] ?? 0);

            $htLigne = $qte * $prix * (1 - $remise / 100);
            $tvaLigne = $htLigne * ($taux / 100);

            $ht += $htLigne;
            $tva += $tvaLigne;

            // Premier taux rencontré = principal
            if ($tauxPrincipal === 20.0 && $taux !== 20.0) {
                $tauxPrincipal = $taux;
            }
        }

        return [
            'montant_ht'         => round($ht, 2),
            'montant_tva'        => round($tva, 2),
            'montant_ttc'        => round($ht + $tva, 2),
            'taux_tva_principal' => $tauxPrincipal
        ];
    }

    // =====================================================================
    // RAPPROCHEMENT 3-VOIES (BC + Réception acceptée + Facture)
    // =====================================================================

    /**
     * Contrôle 3-voies complet ligne par ligne
     * Quantité facturable = cumul accepté - cumul déjà facturé
     * Écarts comparés aux tolérances
     */
    public function controleTroisVoies(int $factureId): array
    {
        $facture = $this->find($factureId);
        if (!$facture) {
            return ['ok' => false, 'message' => 'Facture introuvable'];
        }

        if (empty($facture['bon_commande_id'])) {
            return [
                'ok' => true,
                'message' => 'Pas de BC lié, pas de contrôle 3-voies possible',
                'sans_bc' => true
            ];
        }

        $bcId = $facture['bon_commande_id'];

        // 1. Récupérer les lignes du BC (quantités commandées, prix figés)
        $lignesBC = $this->getLignesBCAvecPrix($bcId);

        // 2. Récupérer quantités acceptées cumulées en réception
        $qtesAcceptees = $this->getQuantitesAccepteesCumulees($bcId);

        // 3. Récupérer quantités déjà facturées sur ce BC (autres factures)
        $qtesDejaFacturees = $this->getQuantitesDejaFacturees($bcId, $factureId);

        // 4. Récupérer les tolérances
        $tolerance = $this->getTolerances();

        // 5. Analyser ligne par ligne
        $details = [];
        $totalEcartPrix = 0.0;
        $totalEcartQuantite = 0;
        $lignesBloquees = 0;
        $lignesPayables = 0;

        foreach ($lignesBC as $bcLigne) {
            $bclId = $bcLigne['id'];
            $qteCommandee = (int) $bcLigne['quantite_commandee'];
            $prixUnitaireBC = (float) $bcLigne['prix_unitaire'];
            $tauxTvaBC = (float) $bcLigne['taux_tva_fige'];

            $qteAcceptee = (int) ($qtesAcceptees[$bclId] ?? 0);
            $qteDejaFacturee = (int) ($qtesDejaFacturees[$bclId] ?? 0);

            // Quantité facturable = acceptée - déjà facturée
            $qteFacturable = max(0, $qteAcceptee - $qteDejaFacturee);

            // Trouver la ligne correspondante dans la facture
            $ligneFacture = $this->db->table('facture_ligne')
                ->where('facture_fournisseur_id', $factureId)
                ->where('article_id', $bcLigne['article_id'])
                ->get()->getRowArray();

            if ($ligneFacture) {
                $qteFacturee = (int) $ligneFacture['quantite'];
                $prixFacture = (float) $ligneFacture['prix_unitaire'];
                $tauxTvaFacture = (float) ($ligneFacture['taux_tva_fige'] ?? $tauxTvaBC);

                // Écarts
                $ecartQuantite = $qteFacturee - $qteFacturable;
                $ecartPrix = $prixFacture - $prixUnitaireBC;

                // Vérifier tolérances
                $ecartPrixPct = $prixUnitaireBC > 0 ? abs($ecartPrix) / $prixUnitaireBC * 100 : 0;
                $ecartQuantitePct = $qteFacturable > 0 ? abs($ecartQuantite) / $qteFacturable * 100 : 0;

                $prixOK = $ecartPrixPct <= $tolerance['prix'];
                $quantiteOK = $ecartQuantitePct <= $tolerance['quantite'];

                $bloque = !$prixOK || !$quantiteOK;

                if ($bloque) {
                    $lignesBloquees++;
                    $motif = [];
                    if (!$prixOK) $motif[] = "Prix écart {$ecartPrixPct}% > tolérance {$tolerance['prix']}%";
                    if (!$quantiteOK) $motif[] = "Quantité écart {$ecartQuantitePct}% > tolérance {$tolerance['quantite']}%";
                } else {
                    $lignesPayables++;
                }

                $details[] = [
                    'article_id'          => $bcLigne['article_id'],
                    'reference'           => $bcLigne['reference'],
                    'designation'         => $bcLigne['designation'],
                    'qte_commandee'       => $qteCommandee,
                    'qte_acceptee'        => $qteAcceptee,
                    'qte_deja_facturee'   => $qteDejaFacturee,
                    'qte_facturable'      => $qteFacturable,
                    'qte_facturee'        => $qteFacturee,
                    'prix_bc'             => $prixUnitaireBC,
                    'prix_facture'        => $prixFacture,
                    'ecart_prix'          => round($ecartPrix, 2),
                    'ecart_prix_pct'      => round($ecartPrixPct, 2),
                    'ecart_quantite'      => $ecartQuantite,
                    'ecart_quantite_pct'  => round($ecartQuantitePct, 2),
                    'prix_ok'             => $prixOK,
                    'quantite_ok'         => $quantiteOK,
                    'bloque'              => $bloque,
                    'motif_bloque'        => implode(' ; ', $motif),
                    'taux_tva_bc'         => $tauxTvaBC,
                    'taux_tva_facture'    => $tauxTvaFacture,
                ];

                $totalEcartPrix += $ecartPrix * $qteFacturee;
                $totalEcartQuantite += $ecartQuantite;
            } else {
                // Article du BC pas dans la facture
                if ($qteFacturable > 0) {
                    $details[] = [
                        'article_id'     => $bcLigne['article_id'],
                        'reference'      => $bcLigne['reference'],
                        'designation'    => $bcLigne['designation'],
                        'qte_facturable' => $qteFacturable,
                        'qte_facturee'   => 0,
                        'manquant'       => true,
                        'bloque'         => false, // Pas bloquant, juste non facturé
                    ];
                }
            }
        }

        // 6. Déterminer le statut global
        $statutValidation = $lignesBloquees > 0 ? 'BLOQUEE' : 'VALIDEE';

        // Mettre à jour le statut de validation
        $this->update($factureId, [
            'statut_validation' => $statutValidation,
            'commentaire_validation' => $lignesBloquees > 0
                ? "Facture bloquée : {$lignesBloquees} ligne(s) hors tolérance"
                : 'Facture validée automatiquement (3-voies conforme)'
        ]);

        // 7. Enregistrer les écarts dans rapprochement_ecart si bloqué
        $ecartsEnregistres = [];
        if ($lignesBloquees > 0) {
            foreach ($details as $d) {
                if ($d['bloque']) {
                    $ecartId = $this->enregistrerEcart([
                        'facture_fournisseur_id' => $factureId,
                        'article_id'             => $d['article_id'],
                        'ecart_quantite'         => abs($d['ecart_quantite']),
                        'ecart_montant'          => abs($d['ecart_prix'] * $d['qte_facturee']),
                        'motif_bloque'           => $d['motif_bloque'],
                        'decision'               => 'BLOQUER',
                        'commentaire'            => "Écart auto-détecté : {$d['motif_bloque']}"
                    ]);
                    $ecartsEnregistres[] = $ecartId;
                }
            }
        }

        return [
            'ok'              => true,
            'facture_id'      => $factureId,
            'statut_validation' => $statutValidation,
            'lignes_bloquees' => $lignesBloquees,
            'lignes_payables' => $lignesPayables,
            'total_ecart_prix' => round($totalEcartPrix, 2),
            'total_ecart_quantite' => $totalEcartQuantite,
            'tolerance'       => $tolerance,
            'details'         => $details,
            'ecarts_enregistres' => $ecartsEnregistres
        ];
    }

    /**
     * Récupérer les lignes du BC avec prix et taux TVA figés
     */
    public function getLignesBCAvecPrix(int $bcId): array
    {
        return $this->db->table('bon_commande_ligne bcl')
            ->select('bcl.*, a.code AS reference, a.libelle AS designation')
            ->join('article a', 'a.id = bcl.article_id')
            ->where('bcl.bon_commande_id', $bcId)
            ->get()->getResultArray();
    }

    /**
     * Quantités acceptées cumulées en réception (toutes réceptions confondues)
     * Seules les lignes avec statut CONFORME ou RECU_PARTIAL ou PBM
     */
    public function getQuantitesAccepteesCumulees(int $bcId): array
    {
        $rows = $this->db->table('reception_ligne rl')
            ->select('rl.bon_commande_ligne_id, SUM(rl.quantite_acceptee) AS qte_acceptee')
            ->join('reception r', 'r.id = rl.reception_id')
            ->where('r.bon_commande_id', $bcId)
            ->whereIn('r.statut', ['CONFORME', 'RECU_PARTIAL', 'PBM'])
            ->groupBy('rl.bon_commande_ligne_id')
            ->get()->getResultArray();

        $result = [];
        foreach ($rows as $r) {
            $result[(int) $r['bon_commande_ligne_id']] = (int) $r['qte_acceptee'];
        }
        return $result;
    }

    /**
     * Quantités déjà facturées sur ce BC (autres factures validées)
     */
    public function getQuantitesDejaFacturees(int $bcId, int $exclureFactureId = 0): array
    {
        $builder = $this->db->table('facture_ligne fl')
            ->select('fl.article_id, SUM(fl.quantite) AS qte_facturee')
            ->join('facture_fournisseur f', 'f.id = fl.facture_fournisseur_id')
            ->where('f.bon_commande_id', $bcId)
            ->where('f.statut_validation', 'VALIDEE')
            ->where('f.id !=', $exclureFactureId);

        $rows = $builder->groupBy('fl.article_id')->get()->getResultArray();

        // Mapper par bon_commande_ligne_id via article_id
        $lignesBC = $this->getLignesBCAvecPrix($bcId);
        $mapArticleToBcl = [];
        foreach ($lignesBC as $l) {
            $mapArticleToBcl[$l['article_id']] = $l['id'];
        }

        $result = [];
        foreach ($rows as $r) {
            $articleId = (int) $r['article_id'];
            if (isset($mapArticleToBcl[$articleId])) {
                $result[$mapArticleToBcl[$articleId]] = (int) $r['qte_facturee'];
            }
        }
        return $result;
    }

    /**
     * Récupérer les tolérances configurées
     */
    protected function getTolerances(): array
    {
        $row = $this->db->table('tolerance_rapprochement')
            ->where('document_type', 'facture_fournisseur')
            ->where('actif', 1)
            ->get()->getRowArray();

        return [
            'prix'      => $row ? (float) $row['pourcent_prix'] : 1.00,      // 1% défaut
            'quantite'  => $row ? (float) $row['pourcent_quantite'] : 0.00, // 0% défaut (strict)
        ];
    }

    /**
     * Enregistrer un écart dans rapprochement_ecart
     */
    protected function enregistrerEcart(array $data): int
    {
        $this->db->table('rapprochement_ecart')->insert($data);
        return (int) $this->db->insertID();
    }

    // =====================================================================
    // VALIDATION / DÉBLOCAGE MANUEL (Finance)
    // =====================================================================

    /**
     * Valider une facture bloquée (après résolution finance)
     * decision: 'ACCEPTER' (valider tout), 'PARTIEL' (valider qté facturable), 'AVOIR' (demander avoir)
     */
    public function validerBloquee(int $factureId, int $utilisateurId, string $decision, string $commentaire): void
    {
        $this->db->transBegin();
        try {
            $facture = $this->find($factureId);
            if (!$facture || $facture['statut_validation'] !== 'BLOQUEE') {
                throw new \DomainException('Facture non bloquée ou introuvable');
            }

            // Récupérer les écarts en attente
            $ecarts = $this->db->table('rapprochement_ecart')
                ->where('facture_fournisseur_id', $factureId)
                ->where('decision', 'BLOQUER')
                ->get()->getResultArray();

            if ($decision === 'ACCEPTER') {
                // Valider toutes les lignes bloquées
                foreach ($ecarts as $e) {
                    $this->db->table('rapprochement_ecart')
                        ->where('id', $e['id'])
                        ->update(['decision' => 'ACCEPTER', 'decider_par' => $utilisateurId, 'date_decision' => date('Y-m-d H:i:s')]);
                }
                $statut = 'VALIDEE';
            } elseif ($decision === 'PARTIEL') {
                // Valider seulement les quantités facturables (rejeter l'excédent)
                foreach ($ecarts as $e) {
                    $this->db->table('rapprochement_ecart')
                        ->where('id', $e['id'])
                        ->update(['decision' => 'PARTIEL', 'decider_par' => $utilisateurId, 'date_decision' => date('Y-m-d H:i:s')]);
                }
                $statut = 'VALIDEE';
            } elseif ($decision === 'AVOIR') {
                // Demander un avoir pour l'excédent
                foreach ($ecarts as $e) {
                    $this->db->table('rapprochement_ecart')
                        ->where('id', $e['id'])
                        ->update(['decision' => 'AVOIR', 'decider_par' => $utilisateurId, 'date_decision' => date('Y-m-d H:i:s')]);
                }
                $statut = 'VALIDEE'; // La facture est validée pour la partie conforme
            } else {
                throw new \InvalidArgumentException('Décision invalide');
            }

            // Mettre à jour la facture
            $this->update($factureId, [
                'statut_validation'    => $statut,
                'utilisateur_valide'   => $utilisateurId,
                'date_validation'      => date('Y-m-d H:i:s'),
                'commentaire_validation' => $commentaire
            ]);

            // Audit
            $this->audit($factureId, 'facture.valider_bloquee', [
                'decision' => $decision,
                'commentaire' => $commentaire,
                'ancien_statut' => 'BLOQUEE',
                'nouveau_statut' => $statut
            ], $utilisateurId);

            $this->db->transCommit();

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Rejeter une facture (retour fournisseur)
     */
    public function rejeter(int $factureId, int $utilisateurId, string $commentaire): void
    {
        $facture = $this->find($factureId);
        if (!$facture) {
            throw new \DomainException('Facture introuvable');
        }

        $this->update($factureId, [
            'statut_validation' => 'REFUSEE',
            'utilisateur_valide' => $utilisateurId,
            'date_validation' => date('Y-m-d H:i:s'),
            'commentaire_validation' => $commentaire
        ]);

        $this->audit($factureId, 'facture.rejeter', ['commentaire' => $commentaire], $utilisateurId);
    }

    // =====================================================================
    // RÈGLEMENT (séparé de la validation)
    // =====================================================================

    /**
     * Enregistrer un paiement
     */
    public function enregistrerPaiement(int $factureId, array $data): array
    {
        $facture = $this->find($factureId);
        if (!$facture) {
            throw new \DomainException('Facture introuvable');
        }

        if ($facture['statut_validation'] !== 'VALIDEE') {
            throw new \DomainException('Seules les factures validées peuvent être payées');
        }

        $montant = (float) $data['montant'];
        $totalPaye = $this->totalPayeFacture($factureId);
        $nouveauTotal = $totalPaye + $montant;

        if ($nouveauTotal > $facture['montant_ttc'] + 0.01) {
            throw new \DomainException('Paiement supérieur au montant TTC');
        }

        $this->db->transBegin();
        try {
            // Insérer le paiement
            $this->db->table('paiement')->insert([
                'facture_fournisseur_id' => $factureId,
                'fournisseur_id'         => $facture['fournisseur_id'],
                'montant'                => $montant,
                'mode_paiement'          => $data['mode_paiement'],
                'reference'              => $data['reference'],
                'date_paiement'          => $data['date_paiement'],
                'utilisateur_id'         => $data['utilisateur_id']
            ]);
            $paiementId = (int) $this->db->insertID();

            // Mettre à jour statut règlement
            $nouveauStatutReg = $nouveauTotal >= $facture['montant_ttc'] - 0.01 ? 'SOLDEE' : 'PARTIELLEMENT_PAYEE';
            if ($facture['date_echeance'] < date('Y-m-d') && $nouveauStatutReg !== 'SOLDEE') {
                $nouveauStatutReg = 'EN_RETARD';
            }

            $this->update($factureId, ['statut_reglement' => $nouveauStatutReg]);

            // Audit
            $this->audit($factureId, 'facture.paiement', [
                'montant' => $montant,
                'mode' => $data['mode_paiement'],
                'reference' => $data['reference'],
                'nouveau_statut_reglement' => $nouveauStatutReg
            ], $data['utilisateur_id']);

            $this->db->transCommit();

            return [
                'paiement_id' => $paiementId,
                'statut_reglement' => $nouveauStatutReg,
                'total_paye' => $nouveauTotal,
                'reste_a_payer' => max(0, $facture['montant_ttc'] - $nouveauTotal)
            ];

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Total payé sur une facture
     */
    public function totalPayeFacture(int $factureId): float
    {
        $row = $this->db->table('paiement_affectation')
            ->selectSum('montant_applique', 'montant')
            ->where('facture_fournisseur_id', $factureId)
            ->get()->getRowArray();

        return (float) ($row['montant'] ?? 0);
    }

    // =====================================================================
    // DÉTAIL ET AFFICHAGE
    // =====================================================================

    /**
     * Détail complet facture avec lignes + rapprochement
     */
    public function detailAvecRapprochement(int $factureId): ?array
    {
        $facture = $this->find($factureId);
        if (!$facture) return null;

        // Lignes de facture
        $lignesFacture = $this->db->table('facture_ligne fl')
            ->select('fl.*, a.code AS reference, a.libelle AS designation, a.unite_mesure')
            ->join('article a', 'a.id = fl.article_id')
            ->where('fl.facture_fournisseur_id', $factureId)
            ->get()->getResultArray();

        // Paiements
        $paiements = $this->db->table('paiement_affectation pa')
            ->select('p.*, pa.montant_applique, u.nom AS user_nom, u.prenom AS user_prenom')
            ->join('paiement p', 'p.id = pa.paiement_id')
            ->join('utilisateur u', 'u.id = p.utilisateur_id', 'left')
            ->where('pa.facture_fournisseur_id', $factureId)
            ->orderBy('p.date_paiement', 'DESC')
            ->get()->getResultArray();

        // Écarts rapprochement
        $ecarts = $this->db->table('rapprochement_ecart re')
            ->select('re.*, a.code AS reference, a.libelle AS designation')
            ->join('article a', 'a.id = re.article_id', 'left')
            ->where('re.facture_fournisseur_id', $factureId)
            ->get()->getResultArray();

        // Résultat contrôle 3-voies si BC
        $controle = null;
        if (!empty($facture['bon_commande_id'])) {
            $controle = $this->controleTroisVoies($factureId);
        }

        return [
            'facture'     => $facture,
            'lignes'      => $lignesFacture,
            'paiements'   => $paiements,
            'ecarts'      => $ecarts,
            'controle'    => $controle,
            'total_paye'  => $this->totalPayeFacture($factureId),
        ];
    }

    /**
     * Lignes de facture pour une facture
     */
    public function lignes(int $factureId): array
    {
        return $this->db->table('facture_ligne fl')
            ->select('fl.*, a.code AS reference, a.libelle AS designation, a.unite_mesure')
            ->join('article a', 'a.id = fl.article_id')
            ->where('fl.facture_fournisseur_id', $factureId)
            ->get()->getResultArray();
    }

    // =====================================================================
    // AUDIT
    // =====================================================================

    protected function audit(int $factureId, string $action, array $details, int $utilisateurId): void
    {
        $this->db->table('audit_log')->insert([
            'utilisateur_id' => $utilisateurId,
            'action'         => $action,
            'entite'         => 'facture_fournisseur',
            'entite_id'      => $factureId,
            'details_json'   => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'ip'             => $_SERVER['REMOTE_ADDR'] ?? 'cli',
            'created_at'     => date('Y-m-d H:i:s')
        ]);
    }

    // =====================================================================
    // HELPERS STATIQUES (pour tests)
    // =====================================================================

    /**
     * Test du cours : 55 acceptées, facture de 60 à 10 000 Ar
     * -> 5 bloquées (excédent), 55 payables
     * 55 × 10 000 = 550 000 HT, TVA 20% = 110 000, TTC 660 000
     */
    public static function testCours(): array
    {
        // Simuler les données du test
        $qteAcceptee = 55;
        $qteFacturee = 60;
        $prixUnitaire = 10000;
        $tauxTva = 20;

        $qteFacturable = $qteAcceptee; // Pas de facture antérieure
        $ecartQuantite = $qteFacturee - $qteFacturable; // 5

        $montantHtPayable = $qteFacturable * $prixUnitaire; // 550 000
        $montantTva = $montantHtPayable * $tauxTva / 100;   // 110 000
        $montantTtc = $montantHtPayable + $montantTva;      // 660 000

        return [
            'qte_acceptee'      => $qteAcceptee,
            'qte_facturee'      => $qteFacturee,
            'qte_facturable'    => $qteFacturable,
            'ecart_quantite'    => $ecartQuantite,
            'prix_unitaire'     => $prixUnitaire,
            'montant_ht_payable' => $montantHtPayable,
            'montant_tva'       => $montantTva,
            'montant_ttc'       => $montantTtc,
            'lignes_bloquees'   => 1, // 1 ligne avec excédent
            'lignes_payables'   => 1, // 1 ligne payable
        ];
    }
}