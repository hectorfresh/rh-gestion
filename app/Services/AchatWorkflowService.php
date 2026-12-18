<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class AchatWorkflowService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function demandesApprouvees(?int $demandeurId = null): array
    {
        $builder = $this->db->table('demande_achat da')
            ->select('da.*, sb.libelle AS statut_libelle, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom')
            ->join('statut_besoin sb', 'sb.id = da.statut_id')
            ->join('utilisateur u', 'u.id = da.utilisateur_id')
            ->orderBy('da.id', 'DESC');
        if ($demandeurId !== null) {
            $builder->where('da.utilisateur_id', $demandeurId);
        }
        $demandes = $builder->get()->getResultArray();

        return array_values(array_filter(
            $demandes,
            static fn (array $da): bool => in_array(self::normaliserStatut((string) $da['statut_libelle']), ['approuve', 'approuvee'], true)
        ));
    }

    public function detailAchat(int $demandeId): array
    {
        $demande = $this->db->table('demande_achat da')
            ->select('da.*, sb.libelle AS statut_libelle, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom')
            ->join('statut_besoin sb', 'sb.id = da.statut_id')
            ->join('utilisateur u', 'u.id = da.utilisateur_id')
            ->where('da.id', $demandeId)
            ->get()
            ->getRowArray();

        if (! $demande) {
            throw new \DomainException('Demande d’achat introuvable.');
        }

        if (! in_array(self::normaliserStatut((string) $demande['statut_libelle']), ['approuve', 'approuvee'], true)) {
            throw new \DomainException('Le service achat est disponible uniquement pour une DA approuvée.');
        }

        $demande['lignes'] = $this->db->table('demande_achat_ligne dal')
            ->select('dal.*, a.code AS article_code, a.libelle AS article_libelle, a.type AS article_type, a.unite_mesure, a.prix_reference')
            ->join('article a', 'a.id = dal.article_id')
            ->where('dal.demande_achat_id', $demandeId)
            ->orderBy('dal.id')
            ->get()
            ->getResultArray();

        if ($demande['lignes'] === []) {
            throw new \DomainException('La demande approuvée ne contient aucune ligne.');
        }

        return $demande;
    }

    public function verifierStock(int $demandeId, int $utilisateurId): array
    {
        $demande = $this->detailAchat($demandeId);
        $this->db->transBegin();

        try {
            foreach ($demande['lignes'] as $ligne) {
                if (in_array($ligne['statut_ligne'], ['SATISFAITE_STOCK', 'ACHAT_PARTIEL', 'A_ACHETER', 'ATTENTE_MAGASINIER'], true)) {
                    continue;
                }

                $stock = $this->quantiteDisponible((int) $ligne['article_id']);
                $estMatierePremiere = $ligne['article_type'] === 'matiere_premiere';
                $this->db->table('demande_achat_ligne')
                    ->where('id', $ligne['id'])
                    ->update([
                        'stock_disponible' => $stock,
                        'statut_ligne' => $estMatierePremiere ? 'ATTENTE_MAGASINIER' : 'A_CONFIRMER',
                    ]);

                if (! $estMatierePremiere) {
                    $this->confirmerLigne((int) $ligne['id'], $stock, $utilisateurId);
                }
            }

            $this->actualiserStatutAchat($demandeId);
            $this->terminerTransaction('Impossible d’enregistrer la vérification du stock.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $this->detailAchat($demandeId);
    }

    public function confirmerStockMagasinier(int $demandeId, int $magasinierId, array $quantites): array
    {
        $demande = $this->detailAchat($demandeId);
        $this->db->transBegin();

        try {
            foreach ($demande['lignes'] as $ligne) {
                if ($ligne['statut_ligne'] !== 'ATTENTE_MAGASINIER') {
                    continue;
                }
                $ligneId = (int) $ligne['id'];
                if (! array_key_exists($ligneId, $quantites) || ! is_numeric($quantites[$ligneId]) || (int) $quantites[$ligneId] < 0) {
                    throw new \DomainException('Confirmez une quantité réelle valide pour chaque matière première.');
                }

                $quantiteReelle = (int) $quantites[$ligneId];
                if ($quantiteReelle > (int) $ligne['stock_disponible']) {
                    throw new \DomainException('La quantité confirmée dépasse le stock disponible enregistré pour « ' . $ligne['article_libelle'] . ' ». Corrigez le stock avant de poursuivre.');
                }
                $this->confirmerLigne($ligneId, $quantiteReelle, $magasinierId);
            }

            $this->actualiserStatutAchat($demandeId);
            $this->terminerTransaction('Impossible d’enregistrer les quantités confirmées.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $this->detailAchat($demandeId);
    }

    public function obtenirOffres(int $demandeId): array
    {
        $demande = $this->detailAchat($demandeId);
        $consultation = $this->consultationExistante($demandeId);
        if (! $consultation) {
            return [];
        }

        $offres = $this->db->table('offre_fournisseur offre')
            ->select('offre.*, f.nom AS fournisseur_nom')
            ->join('fournisseur f', 'f.id = offre.fournisseur_id')
            ->where('offre.consultation_id', $consultation['id'])
            ->orderBy('offre.created_at')
            ->get()
            ->getResultArray();

        foreach ($offres as &$offre) {
            $lignes = $this->db->table('offre_ligne ol')
                ->select('ol.*, a.code AS article_code, a.libelle AS article_libelle')
                ->join('article a', 'a.id = ol.article_id')
                ->where('ol.offre_id', $offre['id'])
                ->get()
                ->getResultArray();
            $offre['lignes'] = $lignes;
            $offre['montant_total'] = array_sum(array_map(
                static fn (array $ligne): float => (float) $ligne['prix_unitaire'] * (int) $ligne['quantite_offre'] * (1 - (float) $ligne['remise_pourcent'] / 100),
                $lignes
            ));
        }
        unset($offre);

        return $offres;
    }

    public function enregistrerOffre(int $demandeId, array $donnees, ?string $fichier): int
    {
        $demande = $this->detailAchat($demandeId);
        foreach ($demande['lignes'] as $ligne) {
            if (in_array($ligne['statut_ligne'], ['A_VERIFIER', 'A_CONFIRMER', 'ATTENTE_MAGASINIER'], true)) {
                throw new \DomainException('Terminez la vérification du stock pour toutes les lignes avant de saisir les offres.');
            }
        }
        $lignesAchat = array_filter($demande['lignes'], static fn (array $ligne): bool => (int) $ligne['qte_a_acheter'] > 0);
        if ($lignesAchat === []) {
            throw new \DomainException('Aucun achat n’est nécessaire : le stock couvre la demande.');
        }

        $consultation = $this->obtenirOuCreerConsultation($demandeId, $demande['lignes']);
        $fournisseur = $this->db->table('fournisseur')
            ->where('id', (int) $donnees['fournisseur_id'])
            ->where('actif', 1)
            ->get()
            ->getRowArray();
        if (! $fournisseur) {
            throw new \DomainException('Fournisseur actif introuvable.');
        }

        $this->db->transBegin();
        try {
            $this->db->query('SELECT id FROM consultation WHERE id = ? FOR UPDATE', [$consultation['id']]);
            $offres = $this->obtenirOffres($demandeId);
            $seuil = $this->obtenirSeuil();
            $maximumOffres = min(5, max(1, (int) $seuil['nb_max_offres']));
            if (count($offres) >= $maximumOffres) {
                throw new \DomainException('La consultation est limitée à ' . $maximumOffres . ' offres.');
            }
            foreach ($offres as $offre) {
                if ((int) $offre['fournisseur_id'] === (int) $donnees['fournisseur_id']) {
                    throw new \DomainException('Un fournisseur ne peut être consulté qu’une seule fois pour cette demande.');
                }
            }

            $this->db->table('offre_fournisseur')->insert([
                'consultation_id' => $consultation['id'],
                'fournisseur_id' => (int) $donnees['fournisseur_id'],
                'delai_livraison' => (int) $donnees['delai_livraison'],
                'delai_paiement' => (int) $donnees['delai_paiement'],
                'conditions' => trim((string) ($donnees['conditions'] ?? '')),
                'qualite' => $donnees['qualite'],
                'fichier_proforma' => $fichier,
                'statut' => 'SOUMIS',
            ]);
            $offreId = (int) $this->db->insertID();

            foreach ($lignesAchat as $ligne) {
                $ligneId = (int) $ligne['id'];
                $prix = $donnees['lignes'][$ligneId] ?? null;
                if (! is_numeric($prix) || (float) $prix <= 0) {
                    throw new \DomainException('Saisissez un prix unitaire positif pour chaque ligne à acheter.');
                }
                $this->db->table('offre_ligne')->insert([
                    'offre_id' => $offreId,
                    'article_id' => (int) $ligne['article_id'],
                    'da_ligne_id' => $ligneId,
                    'prix_unitaire' => (float) $prix,
                    'quantite_offre' => (int) $ligne['qte_a_acheter'],
                ]);
            }
            $nombreOffres = count($offres) + 1;
            $montantManquant = array_sum(array_map(
                static fn (array $ligne): float => (int) $ligne['qte_a_acheter'] * (float) $ligne['prix_reference'],
                $demande['lignes']
            ));
            $minimumOffres = $montantManquant > (float) $seuil['montant_seuil']
                ? min(5, max(3, (int) $seuil['nb_min_offres']))
                : 1;
            $this->db->table('demande_achat')
                ->where('id', $demandeId)
                ->update(['statut_achat' => $nombreOffres >= $minimumOffres ? 'OFFRES_A_COMPARER' : 'CONSULTATION_EN_COURS']);
            $this->terminerTransaction('Impossible d’enregistrer la pro-forma.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $offreId;
    }

    public function comparatif(int $demandeId): array
    {
        $demande = $this->detailAchat($demandeId);
        $seuil = $this->obtenirSeuil();
        $montantManquant = 0.0;
        foreach ($demande['lignes'] as $ligne) {
            $montantManquant += (int) $ligne['qte_a_acheter'] * (float) $ligne['prix_reference'];
        }
        $offres = $this->obtenirOffres($demandeId);
        $prixMinimum = $offres === [] ? 0.0 : min(array_map(static fn (array $offre): float => (float) $offre['montant_total'], $offres));

        usort($offres, static function (array $a, array $b) use ($demande, $seuil, $prixMinimum): int {
            return self::comparerOffres(
                $a,
                $b,
                ! empty($demande['urgence']),
                (float) $seuil['seuil_ecart_prixpourcent'],
                $prixMinimum
            );
        });

        $recommandation = $offres[0] ?? null;
        foreach ($offres as &$offre) {
            $prix = (float) $offre['montant_total'];
            $prixRef = (float) ($recommandation['montant_total'] ?? $prix);
            $delai = (int) $offre['delai_livraison'];
            $delaiRef = (int) ($recommandation['delai_livraison'] ?? $delai);
            $paiement = (int) $offre['delai_paiement'];
            $paiementRef = (int) ($recommandation['delai_paiement'] ?? $paiement);
            $offre['ecart_prix_ar'] = round($prix - $prixRef, 2);
            $offre['ecart_prix_pourcent'] = $prixRef > 0 ? round(($prix - $prixRef) / $prixRef * 100, 2) : 0;
            $offre['ecart_livraison_jours'] = $delai - $delaiRef;
            $offre['ecart_paiement_jours'] = $paiement - $paiementRef;
            $offre['est_recommandee'] = (int) ($offre['id'] ?? 0) === (int) ($recommandation['id'] ?? -1);
            $offre['avantages'] = [];
            $offre['inconvenients'] = [];
            if ($offre['ecart_prix_ar'] <= 0) {
                $offre['avantages'][] = 'Prix inférieur ou égal à la recommandation';
            } else {
                $offre['inconvenients'][] = '+' . number_format($offre['ecart_prix_ar'], 0, ',', ' ') . ' Ar (' . number_format($offre['ecart_prix_pourcent'], 2, ',', ' ') . ' %)';
            }
            if ($offre['ecart_livraison_jours'] < 0) {
                $offre['avantages'][] = abs($offre['ecart_livraison_jours']) . ' j de livraison gagnés';
            } elseif ($offre['ecart_livraison_jours'] > 0) {
                $offre['inconvenients'][] = '+' . $offre['ecart_livraison_jours'] . ' j de livraison';
            }
            if ($offre['ecart_paiement_jours'] > 0) {
                $offre['avantages'][] = '+' . $offre['ecart_paiement_jours'] . ' j de délai de paiement';
            } elseif ($offre['ecart_paiement_jours'] < 0) {
                $offre['inconvenients'][] = abs($offre['ecart_paiement_jours']) . ' j de délai de paiement en moins';
            }
            if ($offre['avantages'] === []) {
                $offre['avantages'][] = 'Aucun avantage comparatif';
            }
            if ($offre['inconvenients'] === []) {
                $offre['inconvenients'][] = 'Aucun inconvénient comparatif';
            }
        }
        unset($offre);

        $offresMinimum = $montantManquant > $seuil['montant_seuil']
            ? min(5, max(3, (int) $seuil['nb_min_offres']))
            : 1;
        $consultationBloquee = self::consultationBloquee($montantManquant, (float) $seuil['montant_seuil'], count($offres), $offresMinimum);
        return [
            'demande' => $demande,
            'offres' => $offres,
            'recommandation' => $recommandation,
            'montant_manquant_estime' => $montantManquant,
            'seuil' => $seuil,
            'offres_minimum' => $offresMinimum,
            'offres_maximum' => min(5, max(1, (int) $seuil['nb_max_offres'])),
            'consultation_bloquee' => $consultationBloquee,
            'message_blocage' => $consultationBloquee
                ? 'Consultation bloquée : au moins 3 offres sont requises au-dessus du seuil.'
                : null,
        ];
    }

    public static function comparerOffres(
        array $a,
        array $b,
        bool $urgence,
        float $seuilEcartPrix = 1.0,
        ?float $prixMinimum = null
    ): int
    {
        $prixA = (float) ($a['montant_total'] ?? 0);
        $prixB = (float) ($b['montant_total'] ?? 0);
        $livraison = (int) ($a['delai_livraison'] ?? 0) <=> (int) ($b['delai_livraison'] ?? 0);
        $prix = $prixA <=> $prixB;
        $paiement = (int) ($b['delai_paiement'] ?? 0) <=> (int) ($a['delai_paiement'] ?? 0);
        $identifiant = (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0);

        if ($urgence) {
            return $livraison ?: $prix ?: $paiement ?: $identifiant;
        }

        $prixMinimum ??= min($prixA, $prixB);
        $offreAProche = $prixMinimum > 0 && (($prixA - $prixMinimum) / $prixMinimum * 100) <= $seuilEcartPrix;
        $offreBProche = $prixMinimum > 0 && (($prixB - $prixMinimum) / $prixMinimum * 100) <= $seuilEcartPrix;
        if ($offreAProche !== $offreBProche) {
            return $offreAProche ? -1 : 1;
        }
        if ($offreAProche && $offreBProche) {
            return $livraison ?: $paiement ?: $prix ?: $identifiant;
        }
        return $prix ?: $livraison ?: $paiement ?: $identifiant;
    }

    public static function consultationBloquee(float $montant, float $seuil, int $nombreOffres, int $minimumOffres = 3): bool
    {
        return $montant > $seuil && $nombreOffres < max(3, $minimumOffres);
    }

    public function cheminFichierOffre(int $offreId): ?string
    {
        $offre = $this->db->table('offre_fournisseur')
            ->select('fichier_proforma')
            ->where('id', $offreId)
            ->get()
            ->getRowArray();

        return $offre['fichier_proforma'] ?? null;
    }

    public function maximumOffres(): int
    {
        return min(5, max(1, (int) $this->obtenirSeuil()['nb_max_offres']));
    }

    public function proposerChoix(int $demandeId, int $offreId, int $acheteurId, string $motif): int
    {
        $comparatif = $this->comparatif($demandeId);
        if ($comparatif['consultation_bloquee']) {
            throw new \DomainException($comparatif['message_blocage']);
        }
        if (($comparatif['demande']['statut_achat'] ?? '') === 'CHOIX_VALIDE') {
            throw new \DomainException('Le choix fournisseur a déjà été validé par la DG.');
        }
        foreach ($comparatif['demande']['lignes'] as $ligne) {
            if (in_array($ligne['statut_ligne'], ['A_VERIFIER', 'A_CONFIRMER', 'ATTENTE_MAGASINIER'], true)) {
                throw new \DomainException('Terminez la vérification du stock avant de proposer un fournisseur.');
            }
        }
        $offre = null;
        foreach ($comparatif['offres'] as $candidate) {
            if ((int) $candidate['id'] === $offreId) {
                $offre = $candidate;
                break;
            }
        }
        if (! $offre) {
            throw new \DomainException('Offre introuvable pour cette demande.');
        }

        $demande = $comparatif['demande'];
        $existing = $this->db->table('choix_fournisseur')
            ->where('demande_achat_id', $demandeId)
            ->where('statut', 'EN_ATTENTE')
            ->countAllResults();
        if ($existing > 0) {
            throw new \DomainException('Un choix fournisseur est déjà en cours de validation.');
        }

        $this->db->transBegin();
        try {
            $this->db->table('choix_fournisseur')->insert([
                'demande_achat_id' => $demandeId,
                'offre_id' => $offreId,
                'motif' => trim($motif),
                'avantages' => implode('; ', $offre['avantages']),
                'inconvénients' => implode('; ', $offre['inconvenients']),
                'choisi_par' => $acheteurId,
                'statut' => 'EN_ATTENTE',
            ]);
            $choixId = (int) $this->db->insertID();
            $roles = ['demandeur', 'chef_hierarchique', 'finance', 'dg'];
            foreach ($roles as $ordre => $role) {
                $this->db->table('choix_fournisseur_validation')->insert([
                    'choix_id' => $choixId,
                    'ordre' => $ordre + 1,
                    'role_approbateur' => $role,
                    'valideur_id' => $role === 'demandeur' ? (int) $demande['utilisateur_id'] : null,
                    'decision' => 'EN_ATTENTE',
                    'poids' => $role === 'demandeur'
                        ? (! empty($demande['urgence']) ? 2 : 1)
                        : ($role === 'finance' ? (! empty($demande['urgence']) ? 1 : 2) : 1),
                ]);
            }
            $this->db->table('demande_achat')
                ->where('id', $demandeId)
                ->update(['statut_achat' => 'CHOIX_EN_VALIDATION']);
            $this->terminerTransaction('Impossible d’enregistrer la proposition de choix.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $choixId;
    }

    public function circuitChoix(int $demandeId): array
    {
        return $this->db->table('choix_fournisseur_validation v')
            ->select('v.*, u.nom, u.prenom, c.id AS choix_id, c.statut AS statut_choix, c.motif, c.avantages, c.`inconvénients` AS inconvenients, f.nom AS fournisseur_nom, o.delai_livraison, o.delai_paiement, o.qualite, o.conditions, (SELECT COALESCE(SUM(ol.prix_unitaire * ol.quantite_offre * (1 - ol.remise_pourcent / 100)), 0) FROM offre_ligne ol WHERE ol.offre_id = o.id) AS montant_total')
            ->join('choix_fournisseur c', 'c.id = v.choix_id')
            ->join('demande_achat da', 'da.id = c.demande_achat_id')
            ->join('offre_fournisseur o', 'o.id = c.offre_id')
            ->join('fournisseur f', 'f.id = o.fournisseur_id')
            ->join('utilisateur u', 'u.id = v.valideur_id', 'left')
            ->where('da.id', $demandeId)
            ->orderBy('c.id', 'DESC')
            ->orderBy('v.ordre')
            ->get()
            ->getResultArray();
    }

    public function deciderChoix(int $demandeId, int $utilisateurId, string $role, string $decision, string $commentaire): void
    {
        if (! in_array($decision, ['APPROUVE', 'REJETE'], true)) {
            throw new \DomainException('Décision invalide.');
        }

        $this->db->transBegin();
        try {
            $choix = $this->db->query(
                "SELECT * FROM choix_fournisseur
                 WHERE demande_achat_id = ? AND statut = 'EN_ATTENTE'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE",
                [$demandeId]
            )
                ->getRowArray();
            if (! $choix) {
                throw new \DomainException('Aucun choix fournisseur n’attend de validation.');
            }
            $etape = $this->db->query(
                "SELECT * FROM choix_fournisseur_validation
                 WHERE choix_id = ? AND decision = 'EN_ATTENTE'
                 ORDER BY ordre LIMIT 1 FOR UPDATE",
                [$choix['id']]
            )
                ->getRowArray();
            if (! $etape || ($etape['role_approbateur'] === 'demandeur'
                    ? (int) $etape['valideur_id'] !== $utilisateurId
                    : $etape['role_approbateur'] !== $role)) {
                throw new \DomainException('Cette étape ne vous est pas destinée.');
            }

            $this->db->table('choix_fournisseur_validation')
                ->where('id', $etape['id'])
                ->update([
                    'valideur_id' => $utilisateurId,
                    'decision' => $decision,
                    'commentaire' => trim($commentaire),
                    'date_decision' => date('Y-m-d H:i:s'),
                ]);

            if ($decision === 'REJETE') {
                $this->db->table('choix_fournisseur')
                    ->where('id', $choix['id'])
                    ->update(['statut' => 'REJETEE', 'commentaire_final' => trim($commentaire)]);
                $this->db->table('demande_achat')
                    ->where('id', $demandeId)
                    ->update(['statut_achat' => 'CHOIX_REJETE']);
            } elseif ($etape['role_approbateur'] === 'dg') {
                $this->db->table('choix_fournisseur')
                    ->where('id', $choix['id'])
                    ->update(['statut' => 'VALIDEE', 'commentaire_final' => trim($commentaire)]);
                $this->db->table('offre_fournisseur')
                    ->where('id', $choix['offre_id'])
                    ->update(['statut' => 'CHOISI']);
                $consultation = $this->consultationExistante($demandeId);
                if ($consultation) {
                    $this->db->table('offre_fournisseur')
                        ->where('consultation_id', $consultation['id'])
                        ->where('id !=', $choix['offre_id'])
                        ->update(['statut' => 'REJETE']);
                    $this->db->table('consultation')
                        ->where('id', $consultation['id'])
                        ->update(['statut' => 'TERMINE', 'date_fin' => date('Y-m-d H:i:s')]);
                }
                $this->db->table('choix_fournisseur')
                    ->where('demande_achat_id', $demandeId)
                    ->where('id !=', $choix['id'])
                    ->update(['statut' => 'REJETEE']);
                $this->db->table('demande_achat')
                    ->where('id', $demandeId)
                    ->update(['statut_achat' => 'CHOIX_VALIDE']);
                (new BonCommandeService($this->db))->creerDepuisChoix((int) $choix['id']);
            }
            $this->terminerTransaction('Impossible d’enregistrer la décision.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function confirmerLigne(int $ligneId, int $quantiteReelle, int $utilisateurId): void
    {
        $ligne = $this->db->table('demande_achat_ligne')
            ->where('id', $ligneId)
            ->get()
            ->getRowArray();
        if (! $ligne) {
            throw new \DomainException('Ligne de demande introuvable.');
        }

        $aReserver = min($quantiteReelle, (int) $ligne['quantite']);
        $stockEnBase = $this->reserverStock($ligneId, (int) $ligne['article_id'], $aReserver, $utilisateurId);
        $aAcheter = max(0, (int) $ligne['quantite'] - $stockEnBase);
        $this->db->table('demande_achat_ligne')
            ->where('id', $ligneId)
            ->update([
                'qte_stock_couverte' => $stockEnBase,
                'qte_a_acheter' => $aAcheter,
                'qte_stock_confirmee' => $quantiteReelle,
                'stock_confirme_par' => $utilisateurId,
                'statut_ligne' => $aAcheter === 0 ? 'SATISFAITE_STOCK' : ($stockEnBase > 0 ? 'ACHAT_PARTIEL' : 'A_ACHETER'),
            ]);
    }

    private function reserverStock(int $ligneId, int $articleId, int $quantite, int $utilisateurId): int
    {
        if ($quantite <= 0) {
            return 0;
        }

        $lots = $this->db->query(
            "SELECT id, quantite FROM stock_lot
             WHERE article_id = ? AND statut = 'DISPONIBLE'
             ORDER BY date_entree, id
             FOR UPDATE",
            [$articleId]
        )->getResultArray();

        $aReserver = $quantite;
        $reserve = 0;
        foreach ($lots as $lot) {
            if ($aReserver <= 0) {
                break;
            }
            $reservations = $this->db->table('reservation_stock')
                ->selectSum('quantite_reservee', 'reservee')
                ->where('stock_lot_id', $lot['id'])
                ->where('statut', 'ACTIVE')
                ->groupStart()
                    ->where('date_expiration_reservation', null)
                    ->orWhere('date_expiration_reservation >=', date('Y-m-d'))
                ->groupEnd()
                ->get()
                ->getRowArray();
            $disponible = max(0, (int) $lot['quantite'] - (int) ($reservations['reservee'] ?? 0));
            $part = min($aReserver, $disponible);
            if ($part === 0) {
                continue;
            }
            $this->db->table('reservation_stock')->insert([
                'stock_lot_id' => (int) $lot['id'],
                'demande_achat_ligne_id' => $ligneId,
                'quantite_reservee' => $part,
                'date_reservation' => date('Y-m-d H:i:s'),
                'utilisateur_id' => $utilisateurId,
                'statut' => 'ACTIVE',
            ]);
            $aReserver -= $part;
            $reserve += $part;
        }
        return $reserve;
    }

    private function quantiteDisponible(int $articleId): int
    {
        $row = $this->db->query(
            "SELECT GREATEST(0, COALESCE(SUM(sl.quantite), 0) - COALESCE(SUM(r.reservee), 0)) AS disponible
             FROM stock_lot sl
             LEFT JOIN (
                 SELECT stock_lot_id, SUM(quantite_reservee) AS reservee
                 FROM reservation_stock
                 WHERE statut = 'ACTIVE' AND (date_expiration_reservation IS NULL OR date_expiration_reservation >= CURDATE())
                 GROUP BY stock_lot_id
             ) r ON r.stock_lot_id = sl.id
             WHERE sl.article_id = ? AND sl.statut = 'DISPONIBLE'",
            [$articleId]
        )->getRowArray();

        return (int) ($row['disponible'] ?? 0);
    }

    private function actualiserStatutAchat(int $demandeId): void
    {
        $lignes = $this->db->table('demande_achat_ligne')
            ->where('demande_achat_id', $demandeId)
            ->get()
            ->getResultArray();
        if (array_filter($lignes, static fn (array $ligne): bool => in_array($ligne['statut_ligne'], ['A_VERIFIER', 'A_CONFIRMER', 'ATTENTE_MAGASINIER'], true)) !== []) {
            $statut = 'STOCK_A_CONFIRMER';
        } elseif (array_sum(array_map(static fn (array $ligne): int => (int) $ligne['qte_a_acheter'], $lignes)) === 0) {
            $statut = 'SATISFAITE_PAR_STOCK';
        } else {
            $statut = 'CONSULTATION_A_LANCER';
        }
        $this->db->table('demande_achat')->where('id', $demandeId)->update(['statut_achat' => $statut]);
    }

    private function obtenirOuCreerConsultation(int $demandeId, array $lignes): array
    {
        $this->db->transBegin();
        try {
            $this->db->query('SELECT id FROM demande_achat WHERE id = ? FOR UPDATE', [$demandeId]);
            $existant = $this->consultationExistante($demandeId);
            if ($existant) {
                $this->terminerTransaction('Impossible de relire la consultation.');
                return $existant;
            }

            $seuil = $this->obtenirSeuil();
            $montant = 0.0;
            foreach ($lignes as $ligne) {
                $montant += (int) $ligne['qte_a_acheter'] * (float) $ligne['prix_reference'];
            }
            $this->db->table('consultation')->insert([
                'demande_achat_id' => $demandeId,
                'statut' => 'EN_COURS',
                'commentaire' => json_encode([
                    'montant_manquant_estime' => $montant,
                    'seuil_consultation' => (float) $seuil['montant_seuil'],
                    'minimum_offres' => $montant > (float) $seuil['montant_seuil'] ? min(5, max(3, (int) $seuil['nb_min_offres'])) : 1,
                    'maximum_offres' => min(5, max(1, (int) $seuil['nb_max_offres'])),
                ], JSON_THROW_ON_ERROR),
            ]);
            $consultation = $this->consultationExistante($demandeId);
            if (! $consultation) {
                throw new \RuntimeException('Impossible de créer la consultation fournisseur.');
            }
            $this->terminerTransaction('Impossible d’enregistrer la consultation.');
            return $consultation;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function consultationExistante(int $demandeId): ?array
    {
        return $this->db->table('consultation')
            ->where('demande_achat_id', $demandeId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    private function obtenirSeuil(): array
    {
        $seuil = $this->db->table('seuil_consultation')
            ->where('document_type', 'demande_achat')
            ->where('actif', 1)
            ->get()
            ->getRowArray();

        return $seuil ?: [
                'montant_seuil' => 100000,
                'nb_min_offres' => 3,
                'nb_max_offres' => 5,
                'seuil_ecart_prixpourcent' => 1,
            ];
    }

    private static function normaliserStatut(string $statut): string
    {
        $statut = mb_strtolower(trim($statut));
        return str_replace(['é', 'è', 'ê', 'à'], ['e', 'e', 'e', 'a'], $statut);
    }

    private function terminerTransaction(string $messageErreur): void
    {
        if (! $this->db->transStatus() || ! $this->db->transCommit()) {
            throw new \RuntimeException($messageErreur);
        }
    }
}
