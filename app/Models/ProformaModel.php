<?php namespace App\Models;

use CodeIgniter\Model;

class ProformaModel extends Model
{
    protected $table            = 'proforma';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'demande_achat_id',
        'fournisseur_id',
        'delai_paiement',
        'conditions_paiement',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'reference_fournisseur',
        'date_proforma',
        'statut',
        'notes_analyse',
        'score_comparatif',
        'choisi_par',
        'date_choix',
        'urgence',
        'date_creation'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'date_creation';
    protected $updatedField  = '';

    /**
     * Récupérer les proformas avec détails complets (fournisseur + DA).
     */
    public function parDemandeAvecDetails($demandeId)
    {
        return $this->db->table('proforma')
            ->select('
                proforma.*,
                fournisseur.nom AS fournisseur_nom,
                fournisseur.distance_km,
                fournisseur.conditions_paiement AS fournisseur_conditions_paiement,
                demande_achat.created_at AS da_created_at,
                demande_achat.justification AS da_justification,
                demande_achat.urgence AS da_urgence,
                demande_achat.centre_cout AS da_centre_cout,
                utilisateur.nom AS demandeur_nom,
                utilisateur.prenom AS demandeur_prenom
            ')
            ->join('fournisseur', 'fournisseur.id = proforma.fournisseur_id')
            ->join('demande_achat', 'demande_achat.id = proforma.demande_achat_id')
            ->join('utilisateur', 'utilisateur.id = demande_achat.utilisateur_id')
            ->where('proforma.demande_achat_id', $demandeId)
            ->orderBy('proforma.montant_ttc')
            ->get()
            ->getResultArray();
    }

    /**
     * Récupérer les proformas prêtes pour le comparatif (jointure).
     */
    public function getPourComparatif($demandeId)
    {
        return $this->db->table('proforma')
            ->select('
                proforma.id,
                proforma.fournisseur_id,
                proforma.montant_ht,
                proforma.montant_tva,
                proforma.montant_ttc,
                proforma.delai_livraison,
                proforma.delai_paiement,
                proforma.conditions_paiement,
                proforma.reference_fournisseur,
                proforma.date_proforma,
                proforma.statut,
                proforma.notes_analyse,
                proforma.score_comparatif,
                proforma.urgence,
                fournisseur.nom AS fournisseur_nom,
                fournisseur.distance_km,
                fournisseur.conditions_paiement AS fournisseur_conditions_paiement,
                demande_achat.urgence AS da_urgence,
                demande_achat.montant_ht AS da_montant_ht
            ')
            ->join('fournisseur', 'fournisseur.id = proforma.fournisseur_id')
            ->join('demande_achat', 'demande_achat.id = proforma.demande_achat_id')
            ->where('proforma.demande_achat_id', $demandeId)
            ->whereIn('proforma.statut', ['recu', 'analyse'])
            ->orderBy('proforma.montant_ttc')
            ->get()
            ->getResultArray();
    }

    /**
     * Marquer une proforma comme choisie avec audit.
     * Vérifie que l'utilisateur n'est pas le demandeur.
     */
    public function marquerChoisi($proformaId, $userId): array
    {
        // Récupérer la proforma et la DA associée
        $proforma = $this->db->table('proforma')
            ->select('proforma.*, demande_achat.utilisateur_id AS demandeur_id, demande_achat.id AS demande_id')
            ->join('demande_achat', 'demande_achat.id = proforma.demande_achat_id')
            ->where('proforma.id', $proformaId)
            ->get()
            ->getRowArray();

        if (!$proforma) {
            return ['status' => 'error', 'message' => 'Proforma introuvable.'];
        }

        // Vérifier que l'utilisateur n'est pas le demandeur de la DA
        if ((int)$proforma['demandeur_id'] === (int)$userId) {
            return ['status' => 'error', 'message' => 'Vous ne pouvez pas sélectionner une offre pour votre propre demande d\'achat.'];
        }

        // Vérifier que la proforma est en statut valide pour être choisie
        if (!in_array($proforma['statut'], ['recu', 'analyse'])) {
            return ['status' => 'error', 'message' => 'Cette proforma ne peut pas être choisie (statut actuel : ' . $proforma['statut'] . ').'];
        }

        $demandeId = $proforma['demande_id'];

        // Transaction pour atomicité
        $this->db->transStart();

        try {
            // 1. Mettre à jour toutes les proformas de cette DA : est_choisi = 0, statut = 'rejete' (sauf la choisie)
            $this->db->table('proforma')
                ->where('demande_achat_id', $demandeId)
                ->where('id !=', $proformaId)
                ->update([
                    'est_choisi' => 0,
                    'statut'     => 'rejete'
                ]);

            // 2. Marquer la proforma choisie
            $this->update($proformaId, [
                'est_choisi'   => 1,
                'statut'       => 'choisi',
                'choisi_par'   => $userId,
                'date_choix'   => date('Y-m-d H:i:s')
            ]);

            // 3. Audit log
            $this->db->table('audit_log')->insert([
                'utilisateur_id' => $userId,
                'action'         => 'proforma_choisi',
                'entite'         => 'proforma',
                'entite_id'      => $proformaId,
                'details_json'   => json_encode([
                    'demande_achat_id' => $demandeId,
                    'fournisseur_id'   => $proforma['fournisseur_id'],
                    'montant_ttc'      => $proforma['montant_ttc'],
                    'score_comparatif' => $proforma['score_comparatif']
                ]),
                'created_at'     => date('Y-m-d H:i:s')
            ]);

            // 4. Notification au demandeur
            $this->db->table('notification')->insert([
                'utilisateur_id' => $proforma['demandeur_id'],
                'message'        => 'Votre demande d\'achat #' . $demandeId . ' a reçu une offre sélectionnée : ' . $proforma['reference_fournisseur'],
                'lien'           => '/besoins/detail/' . $demandeId,
                'lu'             => 0,
                'created_at'     => date('Y-m-d H:i:s')
            ]);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return ['status' => 'error', 'message' => 'Erreur lors de la sélection.'];
            }

            return ['status' => 'success', 'message' => 'Proforma sélectionnée avec succès.'];
        } catch (\Exception $e) {
            $this->db->transRollback();
            return ['status' => 'error', 'message' => 'Erreur : ' . $e->getMessage()];
        }
    }

    /**
     * Récupérer l'historique des choix précédents pour une demande.
     */
    public function getHistoriqueChoix($demandeId)
    {
        return $this->db->table('proforma')
            ->select('
                proforma.*,
                fournisseur.nom AS fournisseur_nom,
                utilisateur.nom AS choisi_par_nom,
                utilisateur.prenom AS choisi_par_prenom
            ')
            ->join('fournisseur', 'fournisseur.id = proforma.fournisseur_id')
            ->join('utilisateur', 'utilisateur.id = proforma.choisi_par', 'LEFT')
            ->where('proforma.demande_achat_id', $demandeId)
            ->where('proforma.est_choisi', 1)
            ->orderBy('proforma.date_choix', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Vérifier le seuil de consultation (minimum 3 offres au-dessus du seuil).
     * Lit le seuil depuis approval_config pour le document_type 'proforma'.
     */
    public function verifierSeuilConsultation($demandeId): array
    {
        // Nombre d'offres reçues pour cette DA
        $nbOffres = $this->db->table('proforma')
            ->where('demande_achat_id', $demandeId)
            ->whereIn('statut', ['recu', 'analyse', 'choisi'])
            ->countAllResults();

        // Récupérer le montant de la DA
        $demande = $this->db->table('demande_achat')
            ->where('id', $demandeId)
            ->get()
            ->getRowArray();

        $montantDA = $demande ? (float)($demande['montant_ht'] ?? 0) : 0;

        // Récupérer le seuil depuis approval_config (N1 pour proforma)
        $seuilConfig = $this->db->table('approval_config')
            ->where('document_type', 'proforma')
            ->where('level', 1)
            ->where('actif', 1)
            ->get()
            ->getRowArray();

        $seuil = $seuilConfig ? (float)$seuilConfig['montant_max'] : 100000; // défaut 100k Ar

        $ok = true;
        $message = 'Nombre d\'offres suffisant';

        if ($montantDA > $seuil && $nbOffres < 3) {
            $ok = false;
            $message = 'Minimum 3 offres requises au-dessus du seuil de ' . number_format($seuil, 0, ' ', ' ') . ' Ar. '
                . 'Offres actuellement : ' . $nbOffres;
        }

        return [
            'ok'         => $ok,
            'nbOffres'   => $nbOffres,
            'seuil'      => $seuil,
            'montantDA'  => $montantDA,
            'message'    => $message
        ];
    }

    /**
     * Calculer le score comparatif pour une proforma.
     * Basé sur : prix (40%), délai livraison (30%), délai paiement (20%), distance (10%).
     * Plus le score est élevé, meilleure est l'offre.
     */
    public function calculerScoreComparatif($proformaId): float
    {
        $proforma = $this->find($proformaId);
        if (!$proforma) {
            return 0.0;
        }

        // Récupérer toutes les proformas de la même DA pour normaliser
        $toutes = $this->db->table('proforma')
            ->select('montant_ttc, delai_livraison, delai_paiement')
            ->where('demande_achat_id', $proforma['demande_achat_id'])
            ->whereIn('statut', ['recu', 'analyse'])
            ->get()
            ->getResultArray();

        if (count($toutes) <= 1) {
            return 100.0; // Seule offre = score max
        }

        // Trouver min/max pour normalisation
        $prix     = array_column($toutes, 'montant_ttc');
        $delaiLiv = array_column($toutes, 'delai_livraison');
        $delaiPai = array_column($toutes, 'delai_paiement');

        $minPrix = min($prix);
        $maxPrix = max($prix);
        $minLiv  = min($delaiLiv);
        $maxLiv  = max($delaiLiv);
        $minPai  = min($delaiPai);
        $maxPai  = max($delaiPai);

        // Normalisation (0 à 1) - pour le prix et délai livraison : plus bas = mieux
        // Pour délai paiement : plus haut = mieux
        $scorePrix = ($maxPrix !== $minPrix) ? (1 - (($proforma['montant_ttc'] - $minPrix) / ($maxPrix - $minPrix))) : 1;
        $scoreLiv  = ($maxLiv !== $minLiv)  ? (1 - (($proforma['delai_livraison'] - $minLiv) / ($maxLiv - $minLiv)))  : 1;
        $scorePai  = ($maxPai !== $minPai)  ? (($proforma['delai_paiement'] - $minPai) / ($maxPai - $minPai))        : 1;

        // Distance (si disponible via fournisseur)
        $fournisseur = $this->db->table('fournisseur')
            ->select('distance_km')
            ->where('id', $proforma['fournisseur_id'])
            ->get()
            ->getRowArray();

        $distances = array_map(function($p) {
            $f = $this->db->table('fournisseur')->select('distance_km')->where('id', $p['fournisseur_id'])->get()->getRowArray();
            return $f ? (float)($f['distance_km'] ?? 0) : 0;
        }, $toutes);

        $minDist = min($distances);
        $maxDist = max($distances);
        $dist    = $fournisseur ? (float)($fournisseur['distance_km'] ?? 0) : 0;
        $scoreDist = ($maxDist !== $minDist) ? (1 - (($dist - $minDist) / ($maxDist - $minDist))) : 1;

        // Score pondéré
        $score = (
            $scorePrix  * 0.40 +
            $scoreLiv   * 0.30 +
            $scorePai   * 0.20 +
            $scoreDist  * 0.10
        ) * 100;

        return round($score, 2);
    }

    /**
     * Mettre à jour les scores comparatifs pour toutes les proformas d'une DA.
     */
    public function mettreAJourScores($demandeId): int
    {
        $proformas = $this->where('demande_achat_id', $demandeId)
                         ->whereIn('statut', ['recu', 'analyse'])
                         ->findAll();

        $count = 0;
        foreach ($proformas as $p) {
            $score = $this->calculerScoreComparatif($p['id']);
            $this->update($p['id'], ['score_comparatif' => $score]);
            $count++;
        }

        return $count;
    }

    /**
     * Récupérer la meilleure proforma (score max) pour une DA.
     */
    public function getMeilleureOffre($demandeId)
    {
        return $this->db->table('proforma')
            ->select('
                proforma.*,
                fournisseur.nom AS fournisseur_nom,
                fournisseur.distance_km,
                fournisseur.conditions_paiement AS fournisseur_conditions_paiement
            ')
            ->join('fournisseur', 'fournisseur.id = proforma.fournisseur_id')
            ->where('proforma.demande_achat_id', $demandeId)
            ->whereIn('proforma.statut', ['recu', 'analyse'])
            ->orderBy('proforma.score_comparatif', 'DESC')
            ->get()
            ->getRowArray();
    }
}