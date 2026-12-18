<?php namespace App\Models;

use CodeIgniter\Model;

class BonReceptionModel extends Model
{
    protected $table            = 'reception';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'bon_commande_id',
        'numero_bl_fournisseur',
        'date_reception',
        'utilisateur_id',
        'statut',
        'commentaire_reception',
        'cloture_manuelle',
        'motif_cloture',
        'cloture_par',
        'date_cloture'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Récupérer les lignes d'un BC avec quantités reçues/acceptées/refusées cumulées
     * (toutes les réceptions confondues pour ce BC)
     */
    public function getLignesBCAvecCumules(int $bcId): array
    {
        $db = $this->db;
        $sql = "
            SELECT
                bcl.id AS bon_commande_ligne_id,
                p.reference,
                p.designation,
                p.unite_mesure,
                bcl.quantite_commandee AS qte_commandee,
                COALESCE(SUM(rl.quantite_recue), 0) AS qte_recue_cumulee,
                COALESCE(SUM(rl.quantite_acceptee), 0) AS qte_acceptee_cumulee,
                COALESCE(SUM(rl.quantite_refusee), 0) AS qte_refusee_cumulee,
                (bcl.quantite_commandee - COALESCE(SUM(rl.quantite_acceptee), 0)) AS qte_ral
            FROM bon_commande_ligne bcl
            JOIN article p ON p.id = bcl.article_id
            LEFT JOIN reception_ligne rl ON rl.bon_commande_ligne_id = bcl.id
            LEFT JOIN reception r ON r.id = rl.reception_id AND r.bon_commande_id = ?
            WHERE bcl.bon_commande_id = ?
            GROUP BY bcl.id, p.reference, p.designation, p.unite_mesure, bcl.quantite_commandee
            ORDER BY p.designation
        ";
        return $db->query($sql, [$bcId, $bcId])->getResultArray();
    }

    /**
     * Récupérer les lignes pour une réception spécifique (formulaire de saisie)
     */
    public function getLignesPourSaisie(int $bcId): array
    {
        return $this->getLignesBCAvecCumules($bcId);
    }

    /**
     * Vérifier les quantités reçues cumulées vs commandées
     * Retourne les anomalies (quantité reçue > commandée)
     */
    public function verifierAnomaliesQuantite(int $bcId, array $nouvellesLignes): array
    {
        $cumules = $this->getLignesBCAvecCumules($bcId);
        $anomalies = [];

        // Indexer les cumuls par bon_commande_ligne_id
        $cumulesIndex = [];
        foreach ($cumules as $c) {
            $cumulesIndex[$c['bon_commande_ligne_id']] = $c;
        }

        foreach ($nouvellesLignes as $ligne) {
            $bclId = $ligne['bon_commande_ligne_id'];
            $qteRecue = (int) $ligne['quantite_recue'];
            $qteAcceptee = (int) $ligne['quantite_acceptee'];
            $qteRefusee = (int) $ligne['quantite_refusee'];

            $cumule = $cumulesIndex[$bclId] ?? [
                'qte_commandee' => 0,
                'qte_acceptee_cumulee' => 0,
                'qte_refusee_cumulee' => 0
            ];

            $qteCommandee = (int) $cumule['qte_commandee'];
            $qteAccepteeCumulee = (int) $cumule['qte_acceptee_cumulee'];
            $qteRefuseeCumulee = (int) $cumule['qte_refusee_cumulee'];

            // Vérification 1: reçue = acceptée + refusée
            if ($qteRecue !== $qteAcceptee + $qteRefusee) {
                $anomalies[] = [
                    'bon_commande_ligne_id' => $bclId,
                    'type' => 'COHERENCE',
                    'message' => 'Quantité reçue (' . $qteRecue . ') ≠ acceptée (' . $qteAcceptee . ') + refusée (' . $qteRefusee . ')'
                ];
            }

            // Vérification 2: cumul accepté ≤ commandé (surplus refusé)
            $nouveauCumuleAcceptee = $qteAccepteeCumulee + $qteAcceptee;
            if ($nouveauCumuleAcceptee > $qteCommandee) {
                $surplus = $nouveauCumuleAcceptee - $qteCommandee;
                $anomalies[] = [
                    'bon_commande_ligne_id' => $bclId,
                    'type' => 'SURPLUS',
                    'message' => 'Surplus de livraison détecté : ' . $surplus . ' unités au-delà du commandé (' . $qteCommandee . ')'
                ];
            }

            // Vérification 3: cumul total (accepté + refusé) ne doit pas dépasser significativement le commandé
            $nouveauCumuleTotal = $qteAccepteeCumulee + $qteRefuseeCumulee + $qteRecue;
            if ($nouveauCumuleTotal > $qteCommandee * 1.1) { // Tolérance 10%
                $anomalies[] = [
                    'bon_commande_ligne_id' => $bclId,
                    'type' => 'ECART_BL_BR',
                    'message' => 'Écart BL/BR significatif : total reçu ' . $nouveauCumuleTotal . ' vs commandé ' . $qteCommandee
                ];
            }
        }

        return $anomalies;
    }

    /**
     * Enregistrer une réception avec gestion complète :
     * - BL fournisseur
     * - Quantités reçues/acceptées/refusées par ligne
     * - Motif de refus
     * - Contrôles cumulés
     * - Mouvements stock (disponible + quarantaine) dans UNE transaction
     * - Idempotence garantie par contrainte UNIQUE
     *
     * @param array $data Données de la réception
     * @param array $lignes Lignes de réception avec quantités
     * @return array ['reception_id' => int, 'anomalies' => array, 'statut' => string]
     */
    public function enregistrerReceptionComplete(array $data, array $lignes): array
    {
        $bcId = $data['bon_commande_id'];
        $anomalies = $this->verifierAnomaliesQuantite($bcId, $lignes);

        // Filtrer les lignes qui ont des quantités
        $lignesValides = array_filter($lignes, function($l) {
            return (int) ($l['quantite_recue'] ?? 0) > 0;
        });

        if (empty($lignesValides)) {
            throw new \DomainException('Aucune ligne avec quantité reçue > 0');
        }

        $this->db->transBegin();
        try {
            // Insérer la réception principale
            $dataInsert = [
                'bon_commande_id'      => $bcId,
                'numero_bl_fournisseur' => $data['numero_bl_fournisseur'] ?? null,
                'date_reception'       => $data['date_reception'],
                'utilisateur_id'       => $data['utilisateur_id'],
                'statut'               => 'EN_COURS',
                'commentaire_reception' => $data['commentaire_reception'] ?? null
            ];
            $this->insert($dataInsert);
            $receptionId = (int) $this->getInsertID();

            $lignesAcceptees = [];
            $lignesRefusees = [];

            // Insérer les lignes de réception
            foreach ($lignesValides as $l) {
                $qteRecue    = (int) $l['quantite_recue'];
                $qteAcceptee = (int) $l['quantite_acceptee'];
                $qteRefusee  = (int) $l['quantite_refusee'];

                $this->db->table('reception_ligne')->insert([
                    'reception_id'          => $receptionId,
                    'bon_commande_ligne_id' => (int) $l['bon_commande_ligne_id'],
                    'quantite_recue'        => $qteRecue,
                    'quantite_acceptee'     => $qteAcceptee,
                    'quantite_refusee'      => $qteRefusee,
                    'motif_refus'           => $l['motif_refus'] ?? null
                ]);

                if ($qteAcceptee > 0) {
                    $lignesAcceptees[] = [
                        'bon_commande_ligne_id' => (int) $l['bon_commande_ligne_id'],
                        'produit_id'            => (int) $l['produit_id'],
                        'quantite_recue'        => $qteRecue,
                        'quantite_acceptee'     => $qteAcceptee,
                        'quantite_refusee'      => $qteRefusee,
                        'quantite_commandee'    => (int) $l['quantite_commandee']
                    ];
                }
                if ($qteRefusee > 0) {
                    $lignesRefusees[] = [
                        'bon_commande_ligne_id' => (int) $l['bon_commande_ligne_id'],
                        'produit_id'            => (int) $l['produit_id'],
                        'quantite_recue'        => $qteRecue,
                        'quantite_acceptee'     => 0,
                        'quantite_refusee'      => $qteRefusee,
                        'quantite_commandee'    => (int) $l['quantite_commandee'],
                        'motif_refus'           => $l['motif_refus'] ?? null
                    ];
                }
            }

            // Déterminer le statut global
            $qteAccepteeTotal = array_sum(array_column($lignesAcceptees, 'quantite_acceptee'));
            $qteRefuseeTotal  = array_sum(array_column($lignesRefusees, 'quantite_refusee'));
            $qteCommandeeTotal = array_sum(array_column($lignesValides, 'quantite_commandee'));

            // Calculer les RAL cumulés
            $cumules = $this->getLignesBCAvecCumules($bcId);
            $ralTotal = 0;
            foreach ($cumules as $c) {
                $ralTotal += max(0, (int) $c['qte_ral']);
            }

            if ($qteRefuseeTotal > 0) {
                $statut = 'PBM'; // Partie Besoin de Retour (quarantaine)
            } elseif ($ralTotal === 0) {
                $statut = 'CONFORME'; // Tout livré
            } else {
                $statut = 'RECU_PARTIAL'; // Réception partielle
            }

            $this->update($receptionId, ['statut' => $statut]);

            // Créer les mouvements de stock dans la MÊME transaction
            // Idempotence garantie par la contrainte UNIQUE sur mouvement_stock
            $this->creerMouvementsStock($receptionId, $lignesAcceptees, $lignesRefusees);

            // Synchroniser le statut du BC
            $this->synchroniserStatutBC($bcId);

            $this->db->transCommit();

            return [
                'reception_id' => $receptionId,
                'anomalies'    => $anomalies,
                'statut'       => $statut,
                'ral_total'    => $ralTotal
            ];

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Créer les mouvements de stock :
     * - Entrée pour quantités acceptées (stock DISPONIBLE)
     * - Ajustement négatif pour quantités refusées (QUARANTAINE)
     * Garanti idempotent par UNIQUE (type, source_type, source_id, source_ligne_id)
     */
    protected function creerMouvementsStock(int $receptionId, array $lignesAcceptees, array $lignesRefusees): void
    {
        $mouvementModel = new \App\Models\MouvementStockModel();

        // Lignes acceptées -> Entrée (DISPONIBLE)
        foreach ($lignesAcceptees as $l) {
            try {
                $mouvementModel->insert([
                    'produit_id'      => $l['produit_id'],
                    'magasin_id'      => 1, // Entrepôt par défaut
                    'type_mouvement'  => 'Entrée',
                    'quantite'        => $l['quantite_acceptee'],
                    'lot_id'          => null,
                    'source_type'     => 'RECEPTION',
                    'source_id'       => $receptionId,
                    'source_ligne_id' => $l['bon_commande_ligne_id'],
                    'quantite_signalee' => $l['quantite_acceptee'],
                    'date_mouvement'  => date('Y-m-d H:i:s')
                ]);
            } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
                // Contrainte UNIQUE violée = déjà traité (idempotent)
                if (strpos($e->getMessage(), 'Duplicate entry') !== false ||
                    strpos($e->getMessage(), 'uk_mouv_unique') !== false) {
                    continue; // Déjà enregistré, on ignore
                }
                throw $e;
            }
        }

        // Lignes refusées -> Ajustement (QUARANTAINE)
        // On utilise un type 'Ajustement' avec quantité négative pour tracer la quarantaine
        foreach ($lignesRefusees as $l) {
            try {
                $mouvementModel->insert([
                    'produit_id'      => $l['produit_id'],
                    'magasin_id'      => 1,
                    'type_mouvement'  => 'Ajustement',
                    'quantite'        => -$l['quantite_refusee'], // Négatif = sortie vers quarantaine
                    'lot_id'          => null,
                    'source_type'     => 'RECEPTION',
                    'source_id'       => $receptionId,
                    'source_ligne_id' => $l['bon_commande_ligne_id'],
                    'quantite_signalee' => $l['quantite_refusee'],
                    'date_mouvement'  => date('Y-m-d H:i:s')
                ]);
            } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false ||
                    strpos($e->getMessage(), 'uk_mouv_unique') !== false) {
                    continue;
                }
                throw $e;
            }
        }
    }

    /**
     * Synchroniser le statut du bon de commande selon les réceptions
     */
    public function synchroniserStatutBC(int $bcId): void
    {
        $totaux = $this->db->query(
            "SELECT COALESCE(SUM(bcl.quantite_commandee), 0) AS commande,
                    COALESCE(SUM(COALESCE(recues.quantite_acceptee, 0)), 0) AS acceptee
             FROM bon_commande_ligne bcl
             LEFT JOIN (
                 SELECT brl.bon_commande_ligne_id, SUM(brl.quantite_acceptee) AS quantite_acceptee
                 FROM reception_ligne brl
                 JOIN reception r ON r.id = brl.reception_id
                 WHERE r.bon_commande_id = ?
                 GROUP BY brl.bon_commande_ligne_id
             ) recues ON recues.bon_commande_ligne_id = bcl.id
             WHERE bcl.bon_commande_id = ?",
            [$bcId, $bcId]
        )->getRowArray();

        $commande = (int) $totaux['commande'];
        $acceptee = (int) $totaux['acceptee'];

        if ($acceptee === 0) {
            $statut = 'ENVOYE'; // Pas encore de réception
        } elseif ($acceptee >= $commande) {
            $statut = 'RECU'; // Tout reçu
        } else {
            $statut = 'PARTIELLEMENT_RECU'; // Partiel
        }

        $this->db->table('bon_commande')
            ->where('id', $bcId)
            ->whereIn('statut', ['ENVOYE', 'PARTIELLEMENT_RECU', 'RECU'])
            ->update(['statut' => $statut]);
    }

    /**
     * Clôturer manuellement une réception / un BC
     */
    public function cloturerManuellement(int $receptionId, int $utilisateurId, string $motif): void
    {
        $this->update($receptionId, [
            'statut'          => 'CLOTURE',
            'cloture_manuelle' => 1,
            'motif_cloture'   => $motif,
            'cloture_par'     => $utilisateurId,
            'date_cloture'    => date('Y-m-d H:i:s')
        ]);

        // Aussi clôturer le BC si toutes les lignes sont satisfaites
        $reception = $this->find($receptionId);
        if ($reception) {
            $this->synchroniserStatutBC($reception['bon_commande_id']);
        }
    }

    /**
     * Calculer le RAL (Reste À Livrer) global pour un BC
     * RAL = Commandé - Cumul Accepté
     */
    public function calculerRALGlobal(int $bcId): array
    {
        $db = $this->db;
        $sql = "
            SELECT
                bcl.id AS bon_commande_ligne_id,
                p.reference,
                p.designation,
                p.unite_mesure,
                bcl.quantite_commandee AS qte_commandee,
                COALESCE(SUM(rl.quantite_acceptee), 0) AS qte_acceptee_cumulee,
                (bcl.quantite_commandee - COALESCE(SUM(rl.quantite_acceptee), 0)) AS qte_ral,
                COALESCE(SUM(rl.quantite_refusee), 0) AS qte_refusee_cumulee
            FROM bon_commande_ligne bcl
            JOIN article p ON p.id = bcl.article_id
            LEFT JOIN reception_ligne rl ON rl.bon_commande_ligne_id = bcl.id
            LEFT JOIN reception r ON r.id = rl.reception_id AND r.bon_commande_id = ?
            WHERE bcl.bon_commande_id = ?
            GROUP BY bcl.id, p.reference, p.designation, p.unite_mesure, bcl.quantite_commandee
            ORDER BY p.designation
        ";
        return $db->query($sql, [$bcId, $bcId])->getResultArray();
    }

    /**
     * Récupérer le détail d'une réception pour affichage
     */
    public function detailReception(int $receptionId): ?array
    {
        $db = $this->db;
        $sql = "
            SELECT r.*,
                   bl.reference AS bc_reference,
                   bl.statut AS bc_statut,
                   u.nom AS receptionnaire_nom,
                   u.prenom AS receptionnaire_prenom,
                   da.id AS demande_achat_id
            FROM reception r
            JOIN bon_commande bl ON bl.id = r.bon_commande_id
            JOIN demande_achat da ON da.id = bl.demande_achat_id
            JOIN utilisateur u ON u.id = r.utilisateur_id
            WHERE r.id = ?
        ";
        return $db->query($sql, [$receptionId])->getRowArray();
    }

    /**
     * Récupérer les lignes détaillées d'une réception
     */
    public function detailLignes(int $receptionId): array
    {
        $db = $this->db;
        $sql = "
            SELECT rl.id,
                   rl.bon_commande_ligne_id,
                   rl.quantite_recue,
                   rl.quantite_acceptee,
                   rl.quantite_refusee,
                   rl.motif_refus,
                   p.reference,
                   p.designation,
                   p.unite_mesure,
                   bcl.quantite_commandee AS qte_commandee,
                   (bcl.quantite_commandee - rl.quantite_acceptee - rl.quantite_refusee) AS qte_ecart
            FROM reception_ligne rl
            JOIN bon_commande_ligne bcl ON bcl.id = rl.bon_commande_ligne_id
            JOIN article p ON p.id = bcl.article_id
            WHERE rl.reception_id = ?
            ORDER BY p.designation
        ";
        return $db->query($sql, [$receptionId])->getResultArray();
    }

    /**
     * Lister toutes les réceptions avec filtres
     */
    public function listerAvecFiltres(array $filtres = []): array
    {
        $builder = $this->db->table('reception r')
            ->select('r.*, bl.reference AS bc_reference, f.nom AS fournisseur_nom, u.nom AS receptionnaire_nom, u.prenom AS receptionnaire_prenom')
            ->join('bon_commande bl', 'bl.id = r.bon_commande_id')
            ->join('fournisseur f', 'f.id = bl.fournisseur_id')
            ->join('utilisateur u', 'u.id = r.utilisateur_id');

        if (!empty($filtres['statut'])) {
            $builder->where('r.statut', $filtres['statut']);
        }
        if (!empty($filtres['date_debut'])) {
            $builder->where('r.date_reception >=', $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $builder->where('r.date_reception <=', $filtres['date_fin']);
        }
        if (!empty($filtres['fournisseur_id'])) {
            $builder->where('bl.fournisseur_id', $filtres['fournisseur_id']);
        }
        if (!empty($filtres['numero_bl'])) {
            $builder->like('r.numero_bl_fournisseur', $filtres['numero_bl']);
        }

        return $builder->orderBy('r.date_reception', 'DESC')->get()->getResultArray();
    }
}