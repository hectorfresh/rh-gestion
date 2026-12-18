<?php namespace App\Services;

use App\Models\DemandeAchatModel;
use App\Models\WorkflowValidationModel;
use App\Models\AuditLogModel;
use App\Models\NotificationModel;
use App\Models\UtilisateurModel;

/**
 * Service d'approbation générique pour les documents (DA, BC, facture).
 * Utilise la table approval_step et les seuils configurables dans approval_config.
 */
class ApprovalService
{
    protected $daModel;
    protected $workflowModel;
    protected $auditModel;
    protected $notificationModel;
    protected $db;

    public function __construct()
    {
        $this->daModel = new DemandeAchatModel();
        $this->workflowModel = new WorkflowValidationModel();
        $this->auditModel = new AuditLogModel();
        $this->notificationModel = new NotificationModel();
        $this->db = db_connect();
    }

    /**
     * Obtenir les étapes d'approbation en cours pour un document.
     * Détermine les étapes suivantes basées sur le montant et les seuils configurés.
     */
    public function obtenirEtapesEnCours(string $documentType, int $documentId, int $currentUserId): array
    {
        $configs = $this->db->table('seuil_approbation')
            ->select('id, niveau AS level, role_approver, montant_max, cumulatif, actif')
            ->where('actif', 1)
            ->orderBy('niveau')
            ->get()->getResultArray();

        $etapes = [];
        $montant = 0;

        // Récupérer le montant du document
        switch ($documentType) {
            case 'demande_achat':
                $demande = $this->daModel->avecLignes($documentId);
                $montant = $demande ? (float)($demande['montant_estime'] ?? 0) : 0;
                break;
            case 'bon_commande':
                // À impléter
                $montant = 0;
                break;
            case 'facture_fournisseur':
                // À impléter
                $montant = 0;
                break;
            default:
                $montant = 0;
        }

        // Déterminer les étapes applicables
        $etapesApplicables = [];
        foreach ($configs as $config) {
            $montantMax = (float) $config['montant_max'];
            $cumulatif = $config['cumulatif'] ?? 0;

            // Condition : montant <= montant_max OU c'est le niveau maximal
            $applicable = ($montant <= $montantMax) || ($config['level'] == 3);

            if ($applicable) {
                $etapesApplicables[] = $config;
            }
        }

        // Récupérer les étapes déjà validées/rejetées
        $etapesValidees = $this->workflowModel
            ->select('workflow_validation.*, etape AS level')
            ->where('objet_type', $documentType)
            ->where('objet_id', $documentId)
            ->whereIn('decision', ['accepte', 'refuse'])
            ->orderBy('level', 'ASC')
            ->findAll();

        $etapesValideesMap = [];
        foreach ($etapesValidees as $e) {
            $details = !empty($e['details_json']) ? json_decode($e['details_json'], true) : [];
            $etapesValideesMap[$e['level']] = [
                'decision' => $e['decision'],
                'valideur_id' => $e['valideur_id'],
                'date_decision' => $e['date_decision'],
                'commentaire' => $e['commentaire'],
                'level' => $e['level'],
                'montant_max' => $details['montant_max'] ?? 0,
                'role_approver' => $details['role_approver'] ?? '',
            ];
        }

        // Déterminer l'étape suivante à valider
        $etapeSuivante = null;
        foreach ($etapesApplicables as $config) {
            $level = $config['level'];
            // Vérifier si cette niveau a déjà été validé ou rejeté
            if (!isset($etapesValideesMap[$level])) {
                $etapeSuivante = $config;
                break;
            }
        }

        // Si aucune étape trouvée, c'est que toutes sont complètes
        if (!$etapeSuivante) {
            return [
                'ok' => true,
                'etapes' => $etapesValideesMap,
                'etapeSuivante' => null,
                'toutesCompletes' => true,
                'montant' => $montant
            ];
        }

        // Déterminer le rôle de l'approbateur
        $roleApprovateur = match ($etapeSuivante['level']) {
            1 => 'chef_hierarchique',
            2 => 'finance',
            3 => 'dg',
            default => 'chef_hierarchique'
        };

        return [
            'ok' => true,
            'etapes' => $etapesValideesMap,
            'etapeSuivante' => [
                'level' => $etapeSuivante['level'],
                'role_approver' => $roleApprovateur,
                'montant_max' => $etapeSuivante['montant_max'],
                'cumulatif' => $etapeSuivante['cumulatif'] ?? 0
            ],
            'toutesCompletes' => false,
            'montant' => $montant
        ];
    }

    /**
     * Enregistrer une décision d'approbation.
     * Contrôles : appruteur ≠ créateur, niveau doit suivre la chaîne, rejet arrête la chaîne.
     */
    public function enregistrerDecision(string $documentType, int $documentId, int $approverId, string $decision, string $commentaire = ''): array
    {
        // Contrôle serveur : on ne peut pas approuver/rejeter sa propre demande
        $demande = null;
        if ($documentType === 'demande_achat') {
            $demande = $this->daModel->avecLignes($documentId);
        }

        if ($demande && (int)$demande['utilisateur_id'] === (int)$approverId) {
            return ['ok' => false, 'message' => 'Vous ne pouvez pas approuver ou rejeter votre propre demande.'];
        }

        // Déterminer le niveau et le montant
        $montant = 0;
        $level = 1;
        if ($documentType === 'demande_achat') {
            if ($demande) {
                $montant = (float)($demande['montant_estime'] ?? 0);
                $level = 1; // par défaut
            }
        }

        // Trouver le config pour ce montant
        $config = $this->db->table('seuil_approbation')
            ->select('id, niveau AS level, role_approver, montant_max, cumulatif')
            ->where('actif', 1)
            ->where('montant_max >=', $montant)
            ->orderBy('niveau')
            ->get()->getRowArray();

        if ($config) {
            $level = $config['level'];
        }

        // Vérifier la chaîne d'approbation
        $etapesExistantes = $this->workflowModel->where('objet_type', $documentType)
            ->where('objet_id', $documentId)
            ->where('level', '<', $level)
            ->whereIn('decision', ['accepte', 'refuse'])
            ->countAllResults();

        // Si c'est le premier niveau (N1), aucune condition préalable
        // Sinon, il doit y avoir au moins une étape validée avant
        if ($level > 1 && $etapesExistantes < 1) {
            return ['ok' => false, 'message' => 'Impossible de valider ce niveau : une étape précédente doit être complétée d\'abord.'];
        }

        // Enregistrer la décision dans workflow_validation
        $workflowModel = new WorkflowValidationModel();

        $etapeName = match ($level) {
            1 => 'rh',
            2 => 'finance',
            3 => 'dg',
            default => 'rh'
        };

        $data = [
            'objet_type' => $documentType,
            'objet_id' => $documentId,
            'etape' => $etapeName,
            'decision' => $decision === 'approuver' ? 'accepte' : 'refuse',
            'valideur_id' => $approverId,
            'automatique' => 0,
            'commentaire' => $commentaire,
            'date_decision' => date('Y-m-d H:i:s'),
            'level' => $level
        ];

        // Vérifier si l'étape existe déjà
        $existant = $workflowModel->where('objet_type', $documentType)
            ->where('objet_id', $documentId)
            ->where('etape', $etapeName)
            ->first();

        if ($existant) {
            $workflowModel->update($existant['id'], $data);
        } else {
            $workflowModel->insert($data);
        }

        // Audit
        $this->auditModel->log($approverId, 'approval.' . $decision, $documentType, $documentId, [
            'level' => $level,
            'montant' => $montant,
            'commentaire' => $commentaire
        ]);

        // Si rejet, arrêter la chaîne (marquer toutes les étapes suivantes comme non pertinentes)
        if ($decision === 'refuse') {
            $this->marquerEtapesSuivantesRejetes($documentType, $documentId, $level);
        }

        // Notifier le demandeur
        $this->notifierDecision($documentType, $documentId, $approverId, $decision, $commentaire);

        return [
            'ok' => true,
            'message' => 'Décision enregistrée avec succès.',
            'level' => $level,
            'decision' => $decision,
            'montant' => $montant
        ];
    }

    /**
     * Marquer les étapes suivantes comme rejetées lorsqu'une étape est rejetée.
     */
    protected function marquerEtapesSuivantesRejetes(string $documentType, int $documentId, int $levelArrete): array
    {
        $configs = $this->db->table('approval_config')
            ->where('document_type', $documentType)
            ->where('level', '>', $levelArrete)
            ->orderBy('level')
            ->get()->getResultArray();

        foreach ($configs as $config) {
            $etapeName = match ($config['level']) {
                1 => 'rh',
                2 => 'finance',
                3 => 'dg',
                default => 'rh'
            };

            $workflowModel = new WorkflowValidationModel();
            $existant = $workflowModel->where('objet_type', $documentType)
                ->where('objet_id', $documentId)
                ->where('etape', $etapeName)
                ->first();

            if ($existant) {
                $workflowModel->update($existant['id'], [
                    'decision' => 'refuse',
                    'commentaire' => 'Chaîne arrêtée suite à un rejet au niveau N' . $config['level'],
                    'date_decision' => date('Y-m-d H:i:s')
                ]);
            }
        }
    }

    /**
     * Notifier le demandeur de la décision.
     */
    protected function notifierDecision(string $documentType, int $documentId, int $approverId, string $decision, string $commentaire): void
    {
        $message = 'Votre demande #' . $documentId . ' a été ' . ($decision === 'approuver' ? 'approuvée' : 'rejetée') . ' par le service achat.';

        // Trouver le demandeur
        if ($documentType === 'demande_achat') {
            $demande = $this->daModel->avecLignes($documentId);
            if ($demande && $demande['utilisateur_id']) {
                $this->notificationModel->insert([
                    'utilisateur_id' => $demande['utilisateur_id'],
                    'message' => mb_substr($message, 0, 255),
                    'lien' => '/demande_achat/detail/' . $documentId,
                    'lu' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
    }

    /**
     * Obtenir le statut global d'un document.
     */
    public function obtenirStatutGlobal(string $documentType, int $documentId): array
    {
        $workflowModel = new WorkflowValidationModel();
        $etapes = $workflowModel
            ->select('workflow_validation.*, etape AS level')
            ->where('objet_type', $documentType)
            ->where('objet_id', $documentId)
            ->orderBy('level', 'ASC')
            ->findAll();

        $toutesAcceptees = true;
        $rejet = false;
        $toutesValidees = true;

        foreach ($etapes as $e) {
            if ($e['decision'] === 'refuse') {
                $rejet = true;
                $toutesAcceptees = false;
                break;
            }
            if ($e['decision'] !== 'accepte') {
                $toutesAcceptees = false;
            }
        }

        if (!$rejet && $toutesAcceptees && count($etapes) > 0) {
            $toutesValidees = true;
        }

        return [
            'document_type' => $documentType,
            'document_id' => $documentId,
            'statut_global' => $rejet ? 'REJETE' : ($toutesValidees ? 'APPROUVE' : 'EN_ATTENTE'),
            'etapes' => $etapes,
            'nb_etapes' => count($etapes)
        ];
    }

    /**
     * Vérifier si un utilisateur peut approuver ce document.
     */
    public function peutApprouver(string $documentType, int $documentId, int $userId, string $role): bool
    {
        // Contrôle serveur : on ne peut pas approuver sa propre demande
        if ($documentType === 'demande_achat') {
            $demande = $this->daModel->avecLignes($documentId);
            if ($demande && (int)$demande['utilisateur_id'] === (int)$userId) {
                return false;
            }
        }

        // Le DG peut tout approuver (sauf son propre document)
        if ($role === 'dg') {
            // Vérifier ce n'est pas son propre document
            if ($documentType === 'demande_achat') {
                $demande = $this->daModel->avecLignes($documentId);
                if ($demande && (int)$demande['utilisateur_id'] === (int)$userId) {
                    return false;
                }
            }
            return true;
        }

        // Vérifier selon les seuils
        $config = $this->db->table('seuil_approbation')
            ->select('id, niveau AS level, role_approver, montant_max, cumulatif')
            ->where('actif', 1)
            ->orderBy('niveau')
            ->get()->getRowArray();

        if (!$config) return false;

        $montant = 0;
        if ($documentType === 'demande_achat') {
            if ($demande) {
                $montant = (float)($demande['montant_estime'] ?? 0);
            }
        }

        $montantMax = (float)($config['montant_max'] ?? 0);
        $roleApprouve = $config['role_approver'] ?? '';

        if ($montant <= $montantMax) {
            if ($role === $roleApprouve) {
                return true;
            }
            // Chef hiérarchique au niveau 1
            if ($config['level'] == 1 && $role === 'chef_hierarchique') {
                return true;
            }
        }

        return false;
    }
}