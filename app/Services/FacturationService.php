<?php namespace App\Services;

use App\Models\FactureModel;
use App\Models\BonCommandeModel;
use App\Models\BonReceptionModel;
use App\Models\FournisseurModel;
use App\Models\BudgetDepartementModel;
use App\Models\WorkflowValidationModel;
use App\Models\AuditLogModel;
use App\Models\NotificationModel;

/**
 * Service de gestion des factures fournisseurs.
 * Rapprochement à 3 pièces : BC + Réception acceptée + Facture.
 */
class FacturationService
{
    protected $factureModel;
    protected $bcModel;
    protected $receptionModel;
    protected $fournisseurModel;
    protected $budgetModel;
    protected $workflowModel;
    protected $auditModel;
    protected $notificationModel;
    protected $db;

    public function __construct()
    {
        $this->factureModel = new FactureModel();
        $this->bcModel = new BonCommandeModel();
        $this->receptionModel = new BonReceptionModel();
        $this->fournisseurModel = new FournisseurModel();
        $this->budgetModel = new BudgetDepartementModel();
        $this->workflowModel = new WorkflowValidationModel();
        $this->auditModel = new AuditLogModel();
        $this->notificationModel = new NotificationModel();
        $this->db = db_connect();
    }

    /**
     * Créer une facture fournisseur à partir d'un BC et d'une réception.
     * Vérifie le rapprochement 3 pièces.
     */
    public function creerFacture(array $data, int $utilisateurId): array
    {
        $this->db->transBegin();

        try {
            // Vérifier que le BC existe et est validé
            $bc = $this->bcModel->find($data['bon_commande_id']);
            if (!$bc) {
                return ['ok' => false, 'message' => 'Bon de commande introuvable.'];
            }

            // Vérifier le rapprochement 3 pièces
            $controle = $this->controleTroisVoies($data['bon_commande_id'], $data['montant_ht']);

            if (!$controle['ok']) {
                return ['ok' => false, 'message' => $controle['message'], 'details' => $controle];
            }

            // Insérer la facture
            $factureData = [
                'fournisseur_id'   => $data['fournisseur_id'],
                'bon_commande_id'  => $data['bon_commande_id'],
                'numero_facture'   => $data['numero_facture'],
                'date_facture'     => $data['date_facture'],
                'montant_ht'       => $data['montant_ht'],
                'taux_tva'         => $data['taux_tva'] ?? 20.00,
                'montant_tva'      => round($data['montant_ht'] * (($data['taux_tva'] ?? 20.00) / 100), 2),
                'montant_ttc'      => round($data['montant_ht'] * (1 + (($data['taux_tva'] ?? 20.00) / 100)), 2),
                'statut'           => $controle['bloque'] ? 'BLOQUEE' : 'A_PAYER',
                'date_creation'    => date('Y-m-d H:i:s')
            ];

            $this->factureModel->insert($factureData);
            $factureId = $this->factureModel->getInsertID();

            // Historique
            $this->db->table('historique_facture')->insert([
                'facture_id'      => $factureId,
                'ancien_statut'   => 'NOUVELLE',
                'nouveau_statut'  => $factureData['statut'],
                'changement_par'  => $utilisateurId,
                'commentaire'     => 'Facture créée. ' . ($controle['bloque'] ? 'Bloquée : ' . $controle['message'] : 'Conforme.'),
                'date_changement' => date('Y-m-d H:i:s')
            ]);

            // Audit
            $this->auditModel->log($utilisateurId, 'facture.creer', 'facture', $factureId, [
                'bon_commande_id' => $data['bon_commande_id'],
                'numero_facture'  => $data['numero_facture'],
                'montant_ht'      => $data['montant_ht'],
                'statut'          => $factureData['statut'],
                'ecart'           => $controle['ecart'] ?? 0
            ]);

            // Si bloquée, notifier finance
            if ($controle['bloque']) {
                $this->notifierFinance($factureId, 'Facture #' . $factureId . ' bloquée : ' . $controle['message']);
            }

            $this->db->transCommit();

            return [
                'ok' => true,
                'message' => 'Facture n°' . $factureId . ' créée. Statut : ' . $factureData['statut'],
                'facture_id' => $factureId,
                'statut' => $factureData['statut'],
                'controle' => $controle
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Erreur : ' . $e->getMessage()];
        }
    }

    /**
     * Rapprochement à 3 pièces : BC + Réception acceptée + Facture.
     *
     * @param int $bonCommandeId
     * @param float $montantFacture
     * @return array
     */
    public function controleTroisVoies(int $bonCommandeId, float $montantFacture): array
    {
        // 1. Récupérer le BC et ses lignes
        $bc = $this->bcModel->find($bonCommandeId);
        if (!$bc) {
            return ['ok' => false, 'message' => 'BC introuvable.', 'bloque' => true];
        }

        // 2. Récupérer les quantités reçues et acceptées (reception_ligne)
        $lignesRecues = $this->receptionModel->db->table('bon_reception_ligne rl')
            ->select('rl.bon_commande_ligne_id, SUM(rl.quantite_acceptee) AS qte_acceptee')
            ->join('bon_reception r', 'r.id = rl.bon_reception_id')
            ->where('r.bon_commande_id', $bonCommandeId)
            ->where('r.statut', 'CONFORME')
            ->groupBy('rl.bon_commande_ligne_id')
            ->findAll();

        // 3. Récupérer les lignes du BC
        $lignesBC = $this->bcModel->getLignes($bonCommandeId);

        // 4. Calculer le montant théorique basé sur les quantités ACCEPTÉES
        $montantTheorique = 0;
        $detailsLignes = [];

        foreach ($lignesBC as $l) {
            $qteAcceptee = 0;
            foreach ($lignesRecues as $lr) {
                if ((int) $lr['bon_commande_ligne_id'] === (int) $l['id']) {
                    $qteAcceptee = (int) $lr['qte_acceptee'];
                    break;
                }
            }

            // Montant théorique = qté acceptée × prix unitaire BC
            $montantLigne = $qteAcceptee * (float) $l['prix_unitaire'];
            $montantTheorique += $montantLigne;

            $detailsLignes[] = [
                'produit' => $l['designation'],
                'reference' => $l['reference'],
                'qte_commandee' => (int) $l['quantite_commandee'],
                'qte_acceptee' => $qteAcceptee,
                'prix_unitaire' => (float) $l['prix_unitaire'],
                'montant_theorique' => $montantLigne
            ];
        }

        // 5. Comparer avec le montant de la facture
        // Tolérance configurable (par défaut 1%)
        $tolerance = $this->getToleranceConfig(); // Ex: 1% = 0.01

        $ecart = $montantFacture - $montantTheorique;
        $ecartRelatif = $montantTheorique > 0 ? abs($ecart) / $montantTheorique : 0;

        $bloque = false;
        $message = 'Conforme';

        if ($ecartRelatif > $tolerance) {
            $bloque = true;
            if ($ecart > 0) {
                $message = 'Facture supérieure au reçu accepté : ' . number_format($ecart, 2) . ' Ar d\'excédent (' . round($ecartRelatif * 100, 2) . '%). Seuil tolérance : ' . round($tolerance * 100, 2) . '%.';
            } else {
                $message = 'Facture inférieure au reçu accepté : ' . number_format(abs($ecart), 2) . ' Ar de différence (' . round($ecartRelatif * 100, 2) . '%). Seuil tolérance : ' . round($tolerance * 100, 2) . '%.';
            }
        }

        // 6. Vérifier aussi les quantités ligne par ligne
        $lignesEcart = [];
        foreach ($detailsLignes as $dl) {
            if ($dl['qte_acceptee'] < $dl['qte_commandee']) {
                $lignesEcart[] = $dl['produit'] . ' : ' . $dl['qte_acceptee'] . '/' . $dl['qte_commandee'] . ' reçues';
            }
        }

        return [
            'ok' => true,
            'bloque' => $bloque,
            'message' => $message,
            'montant_bc' => $bc['montant_ht'] ?? 0,
            'montant_recu_acepte' => $montantTheorique,
            'montant_facture' => $montantFacture,
            'ecart' => $ecart,
            'ecart_relatif' => $ecartRelatif,
            'tolerance' => $tolerance,
            'lignes' => $detailsLignes,
            'lignes_ecart' => $lignesEcart
        ];
    }

    /**
     * Récupérer la tolérance configurée pour le rapprochement.
     */
    protected function getToleranceConfig(): float
    {
        // À stocker en base ou config
        // Pour l'instant : 1% par défaut
        return 0.01;
    }

    /**
     * Valider une facture bloquée après vérification manuelle.
     */
    public function debloquerFacture(int $factureId, int $utilisateurId, string $commentaire): array
    {
        $facture = $this->factureModel->find($factureId);
        if (!$facture) {
            return ['ok' => false, 'message' => 'Facture introuvable.'];
        }

        if ($facture['statut'] !== 'BLOQUEE') {
            return ['ok' => false, 'message' => 'Cette facture n\'est pas bloquée.'];
        }

        $this->factureModel->update($factureId, ['statut' => 'A_PAYER']);

        // Historique
        $this->db->table('historique_facture')->insert([
            'facture_id'      => $factureId,
            'ancien_statut'   => 'BLOQUEE',
            'nouveau_statut'  => 'A_PAYER',
            'changement_par'  => $utilisateurId,
            'commentaire'     => 'Débloquée manuellement : ' . $commentaire,
            'date_changement' => date('Y-m-d H:i:s')
        ]);

        // Audit
        $this->auditModel->log($utilisateurId, 'facture.debloquer', 'facture', $factureId, [
            'commentaire' => $commentaire
        ]);

        return ['ok' => true, 'message' => 'Facture débloquée, prête pour paiement.'];
    }

    /**
     * Enregistrer un paiement partiel ou total sur une facture.
     */
    public function enregistrerPaiement(int $factureId, float $montant, string $modePaiement, string $reference, int $utilisateurId): array
    {
        $facture = $this->factureModel->find($factureId);
        if (!$facture) {
            return ['ok' => false, 'message' => 'Facture introuvable.'];
        }

        if ($facture['statut'] === 'BLOQUEE') {
            return ['ok' => false, 'message' => 'Facture bloquée : impossible de payer.'];
        }

        // Calculer le total déjà payé
        $totalPaye = $this->db->table('paiement_fournisseur')
            ->where('facture_id', $factureId)
            ->sum('montant') ?? 0;

        $nouveauTotal = $totalPaye + $montant;
        $montantTTC = (float) $facture['montant_ttc'];

        // Insérer le paiement
        $this->db->table('paiement_fournisseur')->insert([
            'facture_id'      => $factureId,
            'montant'         => $montant,
            'mode_paiement'   => $modePaiement,
            'reference'       => $reference,
            'date_paiement'   => date('Y-m-d'),
            'utilisateur_id'  => $utilisateurId,
            'created_at'      => date('Y-m-d H:i:s')
        ]);

        // Mettre à jour le statut de la facture
        $nouveauStatut = $nouveauTotal >= $montantTTC ? 'PAYEE' : 'PARTIELLEMENT_PAYEE';
        $this->factureModel->update($factureId, ['statut' => $nouveauStatut]);

        // Historique
        $this->db->table('historique_facture')->insert([
            'facture_id'      => $factureId,
            'ancien_statut'   => $facture['statut'],
            'nouveau_statut'  => $nouveauStatut,
            'changement_par'  => $utilisateurId,
            'commentaire'     => 'Paiement ' . number_format($montant, 2) . ' Ar (' . $modePaiement . ') : ' . $reference,
            'date_changement' => date('Y-m-d H:i:s')
        ]);

        // Audit
        $this->auditModel->log($utilisateurId, 'facture.paiement', 'facture', $factureId, [
            'montant' => $montant,
            'mode' => $modePaiement,
            'reference' => $reference,
            'nouveau_statut' => $nouveauStatut
        ]);

        return [
            'ok' => true,
            'message' => 'Paiement enregistré. Statut facture : ' . $nouveauStatut,
            'nouveau_statut' => $nouveauStatut,
            'total_paye' => $nouveauTotal,
            'reste_a_payer' => $montantTTC - $nouveauTotal
        ];
    }

    /**
     * Lister les factures à payer.
     */
    public function listerAPayer(): array
    {
        return $this->factureModel->db->table('facture f')
            ->select('f.*, fo.nom AS fournisseur_nom, bl.reference AS bc_reference')
            ->join('fournisseur fo', 'fo.id = f.fournisseur_id')
            ->join('bon_commande bl', 'bl.id = f.bon_commande_id')
            ->whereIn('f.statut', ['A_PAYER', 'PARTIELLEMENT_PAYEE', 'BLOQUEE'])
            ->orderBy('f.date_facture', 'ASC')
            ->findAll();
    }

    /**
     * Notifier la finance pour une facture bloquée.
     */
    protected function notifierFinance(int $factureId, string $message): void
    {
        $users = $this->db->table('utilisateur u')
            ->select('u.id')
            ->join('role r', 'r.id = u.role_id')
            ->where('r.libelle', 'finance')
            ->where('u.actif', 1)
            ->findAll();

        foreach ($users as $user) {
            $this->notificationModel->insert([
                'utilisateur_id' => (int) $user['id'],
                'message'        => mb_substr($message, 0, 255),
                'lien'           => '/facture/show/' . $factureId,
                'lu'             => 0,
                'created_at'     => date('Y-m-d H:i:s')
            ]);
        }
    }

    /**
     * Créer un avoir fournisseur (suite bon de retour).
     */
    public function creerAvoir(int $factureId, float $montant, string $motif, int $utilisateurId): array
    {
        $facture = $this->factureModel->find($factureId);
        if (!$facture) {
            return ['ok' => false, 'message' => 'Facture introuvable.'];
        }

        // Insérer l'avoir (facture négative)
        $this->db->table('avoir_fournisseur')->insert([
            'facture_id'     => $factureId,
            'fournisseur_id' => $facture['fournisseur_id'],
            'montant_ht'     => $montant,
            'taux_tva'       => $facture['taux_tva'] ?? 20.00,
            'montant_tva'    => round($montant * (($facture['taux_tva'] ?? 20.00) / 100), 2),
            'montant_ttc'    => round($montant * (1 + (($facture['taux_tva'] ?? 20.00) / 100)), 2),
            'motif'          => $motif,
            'statut'         => 'EN_ATTENTE',
            'date_creation'  => date('Y-m-d H:i:s'),
            'utilisateur_id' => $utilisateurId
        ]);

        $avoirId = $this->db->insertID();

        // Audit
        $this->auditModel->log($utilisateurId, 'avoir.creer', 'avoir_fournisseur', $avoirId, [
            'facture_id' => $factureId,
            'montant' => $montant,
            'motif' => $motif
        ]);

        return [
            'ok' => true,
            'message' => 'Avoir n°' . $avoirId . ' créé.',
            'avoir_id' => $avoirId
        ];
    }
}