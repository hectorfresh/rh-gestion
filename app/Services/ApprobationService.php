<?php namespace App\Services;

use App\Models\DemandeAchatModel;
use App\Models\ProformaModel;
use App\Models\BonCommandeModel;
use App\Models\WorkflowValidationModel;
use App\Models\BudgetDepartementModel;
use App\Models\UtilisateurModel;
use App\Models\RoleModel;
use App\Models\AuditLogModel;
use App\Models\NotificationModel;

/**
 * Service de gestion du circuit d'approbation configurable.
 * Remplace l'ancien WorkflowService pour les achats.
 */
class ApprobationService
{
    protected $daModel;
    protected $proformaModel;
    protected $bcModel;
    protected $workflowModel;
    protected $budgetModel;
    protected $userModel;
    protected $auditModel;
    protected $notificationModel;
    protected $db;

    public function __construct()
    {
        $this->daModel = new DemandeAchatModel();
        $this->proformaModel = new ProformaModel();
        $this->bcModel = new BonCommandeModel();
        $this->workflowModel = new WorkflowValidationModel();
        $this->budgetModel = new BudgetDepartementModel();
        $this->userModel = new UtilisateurModel();
        $this->auditModel = new AuditLogModel();
        $this->notificationModel = new NotificationModel();
        $this->db = db_connect();
    }

    /**
     * Initialiser le circuit d'approbation pour une DA après choix de proforma.
     * Crée les étapes N1, N2, N3 selon les seuils configurés.
     */
    public function initialiserCircuitApprobation(int $demandeId, int $proformaId, int $choisiPar): array
    {
        $demande = $this->daModel->avecLignes($demandeId);
        if (!$demande) {
            return ['ok' => false, 'message' => 'Demande d\'achat introuvable.'];
        }

        // Récupérer la proforma choisie
        $proforma = $this->proformaModel->find($proformaId);
        if (!$proforma || $proforma['est_choisi'] != 1) {
            return ['ok' => false, 'message' => 'Proforma non choisie ou introuvable.'];
        }

        $montant = (float) ($proforma['montant_total'] ?? 0);

        // Récupérer les configs d'approbation pour ce type de document
        $configs = $this->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('actif', 1)
            ->orderBy('ordre')
            ->get()->getResultArray();

        if (empty($configs)) {
            // Fallback : seuils par défaut
            $configs = [
                ['level' => 1, 'role_approver' => 'chef_hierarchique', 'montant_max' => 1000000, 'cumulatif' => 0, 'ordre' => 1],
                ['level' => 2, 'role_approver' => 'finance', 'montant_max' => 5000000, 'cumulatif' => 1, 'ordre' => 2],
                ['level' => 3, 'role_approver' => 'dg', 'montant_max' => 999999999, 'cumulatif' => 1, 'ordre' => 3],
            ];
        }

        // Déterminer les étapes applicables selon le montant
        $etapesApplicables = [];
        foreach ($configs as $config) {
            $montantMax = (float) $config['montant_max'];
            if ($montant <= $montantMax || $config['level'] == 3) {
                $etapesApplicables[] = $config;
            }
        }

        // Créer les entrées dans workflow_validation
        foreach ($etapesApplicables as $config) {
            $etape = match ($config['level']) {
                1 => 'rh',      // N1 = chef hiérarchique (via RH)
                2 => 'finance', // N2 = finance
                3 => 'dg',      // N3 = DG
                default => 'rh'
            };

            $existant = $this->workflowModel->where('objet_type', 'demande_achat')
                ->where('objet_id', $demandeId)
                ->where('etape', $etape)
                ->first();

            $detailsJson = json_encode([
                'montant_max' => $config['montant_max'],
                'role_approver' => $config['role_approver'],
                'cumulatif' => (bool) $config['cumulatif'],
                'proforma_id' => $proformaId
            ], JSON_UNESCAPED_UNICODE);

            $data = [
                'objet_type'   => 'demande_achat',
                'objet_id'     => $demandeId,
                'etape'        => $etape,
                'decision'     => 'en_attente',
                'valideur_id'  => null,
                'automatique'  => 0,
                'commentaire'  => '',
                'details_json' => $detailsJson,
                'date_decision'=> null
            ];

            if ($existant) {
                $this->workflowModel->update($existant['id'], $data);
            } else {
                $this->workflowModel->insert($data);
            }
        }

        // Mettre à jour le statut de la DA
        $statutModel = new \App\Models\StatutBesoinModel();
        $statutSoumis = $statutModel->where('libelle', 'SOUMIS')->first();
        if ($statutSoumis) {
            $this->daModel->update($demandeId, ['statut_id' => (int) $statutSoumis['id']]);
        }

        // Enregistrer dans l'historique
        $this->daModel->db->table('historique_da')->insert([
            'demande_achat_id' => $demandeId,
            'ancien_statut' => $demande['statut_libelle'] ?? 'Brouillon',
            'nouveau_statut' => 'SOUMIS',
            'changement_par' => $choisiPar,
            'motif_code' => 'soumission_approbation',
            'commentaire' => 'Demande soumise pour approbation après choix proforma #' . $proformaId,
            'date_changement' => date('Y-m-d H:i:s')
        ]);

        // Audit
        $this->auditModel->log($choisiPar, 'demande_achat.soumission', 'demande_achat', $demandeId, [
            'proforma_id' => $proformaId,
            'montant' => $montant,
            'etapes' => array_map(fn($e) => $e['role_approver'], $etapesApplicables)
        ]);

        // Notifier le premier approbateur (N1 - chef hiérarchique)
        $this->notifierPremierApprobateur($demandeId, $montant);

        return [
            'ok' => true,
            'message' => 'Circuit d\'approbation initialisé. ' . count($etapesApplicables) . ' étape(s).',
            'etapes' => $etapesApplicables,
            'prochaine_etape' => $etapesApplicables[0]['role_approver'] ?? 'chef_hierarchique'
        ];
    }

    /**
     * Traiter une décision d'approbation (accepter/refuser).
     */
    public function deciderApprobation(int $demandeId, int $approbateurId, string $roleApprobateur, string $decision, string $commentaire = ''): array
    {
        if (!in_array($decision, ['Approuvé', 'Rejeté'], true)) {
            return ['ok' => false, 'message' => 'Décision invalide.'];
        }

        // Vérifier les droits : personne n'approuve sa propre DA
        $demande = $this->daModel->avecLignes($demandeId);
        if (!$demande) {
            return ['ok' => false, 'message' => 'Demande d\'achat introuvable.'];
        }

        if ((int) $demande['utilisateur_id'] === $approbateurId) {
            return ['ok' => false, 'message' => 'Vous ne pouvez pas approuver votre propre demande.'];
        }

        // Déterminer quelle étape le demandeur peut traiter
        $montant = (float) ($demande['montant_ht'] ?? 0);
        $config = $this->trouverConfigPourMontant($montant);

        if (!$config) {
            return ['ok' => false, 'message' => 'Configuration d\'approbation introuvable.'];
        }

        // Vérifier que le rôle correspond
        $roleAttendu = $config['role_approver'] ?? '';
        if ($roleApprobateur !== $roleAttendu && $roleApprobateur !== 'dg') {
            return ['ok' => false, 'message' => 'Vous n\'êtes pas autorisé à décider à ce niveau.'];
        }

        // Trouver l'étape correspondante
        $etape = match ($config['level']) {
            1 => 'rh',
            2 => 'finance',
            3 => 'dg',
            default => 'rh'
        };

        $workflow = $this->workflowModel->where('objet_type', 'demande_achat')
            ->where('objet_id', $demandeId)
            ->where('etape', $etape)
            ->first();

        if (!$workflow) {
            return ['ok' => false, 'message' => 'Étape d\'approbation introuvable.'];
        }

        if ($workflow['decision'] !== 'en_attente') {
            return ['ok' => false, 'message' => 'Cette étape a déjà été décidée.'];
        }

        // Enregistrer la décision
        $data = [
            'decision'      => $decision === 'Approuvé' ? 'accepte' : 'refuse',
            'valideur_id'   => $approbateurId,
            'automatique'   => 0,
            'commentaire'   => $commentaire,
            'date_decision' => date('Y-m-d H:i:s')
        ];

        $this->workflowModel->update($workflow['id'], $data);

        // Audit
        $this->auditModel->log($approbateurId, 'approbation.' . $decision, 'demande_achat', $demandeId, [
            'etape' => $etape,
            'level' => $config['level'],
            'montant' => $montant,
            'commentaire' => $commentaire
        ]);

        if ($decision === 'Rejeté') {
            // Rejeter la demande entièrement
            return $this->rejeterDemande($demandeId, $approbateurId, $commentaire, $etape);
        }

        // Vérifier s'il y a une prochaine étape
        $prochaineEtape = $this->getProchaineEtape($demandeId, $config['level']);

        if (!$prochaineEtape) {
            // Plus d'étapes = Approuvé final
            return $this->validerDemandeFinale($demandeId, $approbateurId, $proformaId);
        }

        // Notifier le prochain approbateur
        $this->notifierApprobateur($demandeId, $prochaineEtape['role_approver'], $montant);

        return [
            'ok' => true,
            'message' => 'Décision enregistrée. Prochaine étape : ' . $prochaineEtape['role_approver'],
            'prochaine_etape' => $prochaineEtape['role_approver']
        ];
    }

    /**
     * Trouver la configuration applicable pour un montant donné.
     */
    protected function trouverConfigPourMontant(float $montant): ?array
    {
        return $this->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('actif', 1)
            ->where('montant_max >=', $montant)
            ->orderBy('level')
            ->get()->getRowArray();
    }

    /**
     * Récupérer la prochaine étape d'approbation.
     */
    protected function getProchaineEtape(int $demandeId, int $currentLevel): ?array
    {
        $demande = $this->daModel->avecLignes($demandeId);
        $montant = (float) ($demande['montant_ht'] ?? 0);

        $configs = $this->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('actif', 1)
            ->where('level >', $currentLevel)
            ->orderBy('level')
            ->get()->getResultArray();

        foreach ($configs as $config) {
            $montantMax = (float) $config['montant_max'];
            if ($montant <= $montantMax || $config['level'] == 3) {
                // Vérifier si cette étape est déjà traitée
                $etape = match ($config['level']) {
                    1 => 'rh',
                    2 => 'finance',
                    3 => 'dg',
                    default => 'rh'
                };

                $workflow = $this->workflowModel->where('objet_type', 'demande_achat')
                    ->where('objet_id', $demandeId)
                    ->where('etape', $etape)
                    ->first();

                if ($workflow && $workflow['decision'] === 'en_attente') {
                    return $config;
                }
            }
        }

        return null;
    }

    /**
     * Valider la demande définitivement - créer le BC.
     */
    protected function validerDemandeFinale(int $demandeId, int $approbateurId, int $proformaId): array
    {
        $demande = $this->daModel->avecLignes($demandeId);

        // Récupérer la proforma choisie
        $proforma = $this->proformaModel->find($proformaId);

        // Créer le BC
        $bcId = $this->bcModel->genererDepuisProforma($proformaId, 'BC-' . $proformaId);

        if (!$bcId) {
            return ['ok' => false, 'message' => 'Erreur lors de la création du Bon de Commande.'];
        }

        // Mettre à jour le statut de la DA
        $statutModel = new \App\Models\StatutBesoinModel();
        $statutCommande = $statutModel->where('libelle', 'COMMANDÉ')->first();
        if ($statutCommande) {
            $this->daModel->update($demandeId, ['statut_id' => (int) $statutCommande['id']]);
        }

        // Historique
        $this->daModel->db->table('historique_da')->insert([
            'demande_achat_id' => $demandeId,
            'ancien_statut' => $demande['statut_libelle'] ?? 'SOUMIS',
            'nouveau_statut' => 'COMMANDÉ',
            'changement_par' => $approbateurId,
            'motif_code' => 'approbation_finale',
            'commentaire' => 'Demande approuvée par la DG. BC #' . $bcId . ' créé.',
            'date_changement' => date('Y-m-d H:i:s')
        ]);

        // Audit
        $this->auditModel->log($approbateurId, 'demande_achat.approuve_final', 'demande_achat', $demandeId, [
            'bc_id' => $bcId,
            'proforma_id' => $proformaId,
            'montant' => $proforma['montant_total'] ?? 0
        ]);

        // Notifier le demandeur
        $this->notifierDemandeur($demandeId, 'Votre demande d\'achat #' . $demandeId . ' a été approuvée. BC #' . $bcId . ' créé.');

        // Notifier l'acheteur pour passer commande
        $this->notifierAcheteurs($demandeId, 'Nouveau BC #' . $bcId . ' à traiter.');

        return [
            'ok' => true,
            'message' => 'Demande approuvée définitivement. Bon de commande #' . $bcId . ' créé.',
            'bc_id' => $bcId
        ];
    }

    /**
     * Rejeter la demande.
     */
    protected function rejeterDemande(int $demandeId, int $approbateurId, string $commentaire, string $etape): array
    {
        $statutModel = new \App\Models\StatutBesoinModel();
        $statutRejete = $statutModel->where('libelle', 'REJETÉ')->first();

        if ($statutRejete) {
            $this->daModel->update($demandeId, ['statut_id' => (int) $statutRejete['id']]);
        }

        // Historique
        $demande = $this->daModel->avecLignes($demandeId);
        $this->daModel->db->table('historique_da')->insert([
            'demande_achat_id' => $demandeId,
            'ancien_statut' => $demande['statut_libelle'] ?? 'SOUMIS',
            'nouveau_statut' => 'REJETÉ',
            'changement_par' => $approbateurId,
            'motif_code' => 'rejet_' . $etape,
            'commentaire' => 'Rejeté à l\'étape ' . $etape . ' : ' . $commentaire,
            'date_changement' => date('Y-m-d H:i:s')
        ]);

        // Audit
        $this->auditModel->log($approbateurId, 'demande_achat.rejete', 'demande_achat', $demandeId, [
            'etape' => $etape,
            'commentaire' => $commentaire
        ]);

        // Notifier le demandeur
        $this->notifierDemandeur($demandeId, 'Votre demande d\'achat #' . $demandeId . ' a été rejetée : ' . $commentaire);

        return [
            'ok' => true,
            'message' => 'Demande rejetée.',
            'rejet' => true
        ];
    }

    /**
     * Notifier le premier approbateur (chef hiérarchique).
     */
    protected function notifierPremierApprobateur(int $demandeId, float $montant): void
    {
        $demande = $this->daModel->avecLignes($demandeId);
        if (!$demande) return;

        // Trouver le chef hiérarchique via affectation.manager_id
        $chefId = $this->trouverChefHierarchique($demande['utilisateur_id']);

        if ($chefId) {
            $message = 'Demande d\'achat #' . $demandeId . ' à valider (N1 - Chef hiérarchique). Montant : ' . number_format($montant, 0, ' ', ' ') . ' Ar.';
            $this->envoyerNotification($chefId, $message, '/approbation/' . $demandeId);
        }
    }

    /**
     * Notifier un approbateur spécifique.
     */
    protected function notifierApprobateur(int $demandeId, string $roleApprobateur, float $montant): void
    {
        // Récupérer les utilisateurs ayant ce rôle
        $users = $this->userModel->table('utilisateur u')
            ->select('u.id')
            ->join('role r', 'r.id = u.role_id')
            ->where('r.libelle', $roleApprobateur)
            ->where('u.actif', 1)
            ->findAll();

        $message = 'Demande d\'achat #' . $demandeId . ' en attente de votre validation (' . $roleApprobateur . '). Montant : ' . number_format($montant, 0, ' ', ' ') . ' Ar.';

        foreach ($users as $user) {
            $this->envoyerNotification((int) $user['id'], $message, '/approbation/' . $demandeId);
        }
    }

    /**
     * Notifier le demandeur.
     */
    protected function notifierDemandeur(int $demandeId, string $message): void
    {
        $demande = $this->daModel->avecLignes($demandeId);
        if ($demande && isset($demande['utilisateur_id'])) {
            $this->envoyerNotification((int) $demande['utilisateur_id'], $message, '/demande_achat/' . $demandeId);
        }
    }

    /**
     * Notifier les acheteurs.
     */
    protected function notifierAcheteurs(int $demandeId, string $message): void
    {
        $users = $this->userModel->table('utilisateur u')
            ->select('u.id')
            ->join('role r', 'r.id = u.role_id')
            ->where('r.libelle', 'acheteur')
            ->where('u.actif', 1)
            ->findAll();

        foreach ($users as $user) {
            $this->envoyerNotification((int) $user['id'], $message, '/bon_commande/' . $demandeId);
        }
    }

    /**
     * Trouver le chef hiérarchique d'un utilisateur via affectation.manager_id.
     */
    protected function trouverChefHierarchique(int $utilisateurId): ?int
    {
        $salarie = $this->userModel->table('salarie')
            ->where('utilisateur_id', $utilisateurId)
            ->where('actif', 1)
            ->first();

        if ($salarie && isset($salarie['manager_id']) && $salarie['manager_id']) {
            return (int) $salarie['manager_id'];
        }

        return null;
    }

    /**
     * Envoyer une notification générique.
     */
    protected function envoyerNotification(int $utilisateurId, string $message, string $lien): void
    {
        if ($utilisateurId <= 0) return;

        $this->notificationModel->insert([
            'utilisateur_id' => $utilisateurId,
            'message'        => mb_substr($message, 0, 255),
            'lien'           => $lien,
            'lu'             => 0,
            'created_at'     => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Obtenir l'état complet de l'approbation pour affichage.
     */
    public function getEtatApprobation(int $demandeId): array
    {
        $workflow = $this->workflowModel->where('objet_type', 'demande_achat')
            ->where('objet_id', $demandeId)
            ->orderBy('id', 'ASC')
            ->findAll();

        $etapes = [];
        foreach ($workflow as $w) {
            $details = !empty($w['details_json']) ? json_decode($w['details_json'], true) : [];

            $etapes[] = [
                'id' => $w['id'],
                'etape' => $w['etape'],
                'level' => $details['level'] ?? 0,
                'role_approver' => $details['role_approver'] ?? 'inconnu',
                'montant_max' => $details['montant_max'] ?? 0,
                'decision' => $w['decision'],
                'valideur_id' => $w['valideur_id'],
                'valideur_nom' => $w['valideur_id'] ? $this->userModel->find($w['valideur_id'])['nom'] ?? '' : '',
                'commentaire' => $w['commentaire'],
                'date_decision' => $w['date_decision'],
                'cumulatif' => $details['cumulatif'] ?? 0
            ];
        }

        // Calculer le statut global
        $statutGlobal = 'en_attente';
        $rejet = false;

        foreach ($etapes as $e) {
            if ($e['decision'] === 'refuse') {
                $statutGlobal = 'rejete';
                $rejet = true;
                break;
            }
            if ($e['decision'] === 'en_attente') {
                $statutGlobal = 'en_attente';
            }
        }

        if (!$rejet) {
            $toutesAcceptees = true;
            foreach ($etapes as $e) {
                if ($e['decision'] !== 'accepte') {
                    $toutesAcceptees = false;
                    break;
                }
            }
            if ($toutesAcceptees && count($etapes) > 0) {
                $statutGlobal = 'approuve';
            }
        }

        return [
            'demande_id' => $demandeId,
            'statut_global' => $statutGlobal,
            'etapes' => $etapes
        ];
    }

    /**
     * Vérifier si le budget est disponible pour le montant et le département.
     */
    public function verifierBudgetDisponible(int $departementId, float $montant, int $annee = null): array
    {
        if (!$annee) $annee = (int) date('Y');

        $budget = $this->budgetModel->budgetDisponible($departementId, $annee);

        return [
            'ok' => $budget['disponible'] >= $montant,
            'budget_annuel' => $budget['budget'],
            'masse_salariale' => $budget['masse'],
            'engagements' => $budget['engagements'],
            'disponible' => $budget['disponible'],
            'montant_demande' => $montant,
            'reste_apres' => $budget['disponible'] - $montant
        ];
    }
}