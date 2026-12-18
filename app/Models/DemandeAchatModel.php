<?php namespace App\Models;

use CodeIgniter\Model;

class DemandeAchatModel extends Model
{
    protected $table            = 'demande_achat';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'utilisateur_id',
        'departement_id',
        'justification',
        'statut_id',
        'centre_cout',
        'urgence',
        'created_at'
    ];

    /**
     * Récupérer une demande avec ses lignes.
     */
    public function avecLignes($id)
    {
        $db = $this->db;
        $sql = "
            SELECT da.*,
                   u.nom AS demandeur_nom,
                   u.prenom AS demandeur_prenom,
                   d.libelle AS departement_libelle,
                   sb.libelle AS statut_libelle
            FROM demande_achat da
            JOIN utilisateur u ON u.id = da.utilisateur_id
            LEFT JOIN departement d ON d.id = da.departement_id
            LEFT JOIN statut_da sb ON sb.id = da.statut_id
            WHERE da.id = ?
        ";
        return $db->query($sql, [$id])->getRowArray();
    }

    /**
     * Récupérer les lignes d'une demande d'achat.
     */
    public function getLignes($demandeId)
    {
        return $this->db->table('demande_achat_ligne dal')
            ->select('dal.*, a.code AS reference, a.libelle AS designation, a.unite_mesure')
            ->join('article a', 'a.id = dal.article_id')
            ->where('dal.demande_achat_id', $demandeId)
            ->get()->getResultArray();
    }

    /**
     * Insérer une nouvelle demande d'achat.
     * Inclut la création des étapes d'approbation automatiques.
     */
    public function insertDemande(array $data, int $createurId, string $roleCreateur): array
    {
        $db = $this->db;
        $db->transBegin();

        try {
            // 1. Insérer la demande
            $demandeId = (int) $this->insert($data);

            // 2. Créer les étapes d'approbation (N1, N2, N3)
            $this->creerEtapesApprobation($demandeId);

            // 3. Positionner le statut initial
            $statutInitial = $this->statutBesoin('Brouillon');
            $this->update($demandeId, ['statut_id' => (int) $statutInitial['id']]);

            $db->transCommit();

            return [
                'ok' => true,
                'message' => 'Demande d\'achat #' . $demandeId . ' créée.',
                'id' => $demandeId
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            return [
                'ok' => false,
                'message' => 'Erreur lors de la création : ' . $e->getMessage()
            ];
        }
    }

    /**
     * Créer les étapes d'approbation automatique (N1, N2, N3).
     */
    protected function creerEtapesApprobation(int $demandeId): void
    {
        $workflowModel = new \App\Models\WorkflowValidationModel();

        // Récupérer les configs de seuil
        $configs = $this->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->whereIn('level', [1, 2, 3])
            ->orderBy('ordre')
            ->get()->getResultArray();

        foreach ($configs as $config) {
            $valeurParAutomatique = $config['automatique'] ?? 0;

            $data = [
                'objet_type' => 'demande_achat',
                'objet_id' => $demandeId,
                'etape' => 'rh', // Sera remplacé par niveau dans la boucle
                'decision' => 'en_attente',
                'valideur_id' => null,
                'automatique' => $valeurParAutomatique,
                'commentaire' => '',
                'details_json' => json_encode([
                    'montant_max' => $config['montant_max'] ?? 0,
                    'role_approver' => $config['role_approver'] ?? 'chef_hierarchique'
                ]),
                'date_decision' => null
            ];

            // L'étape dépend du niveau
            $etape = match ($config['level']) {
                1 => 'rh',       // N1 = RH (en fait chef hiérarchique)
                2 => 'finance',  // N2 = Finance
                3 => 'dg',       // N3 = DG
                default => 'rh'
            };

            $data['etape'] = $etape;

            // Vérifier si l'étape existe déjà
            $existant = $workflowModel->where('objet_type', 'demande_achat')
                ->where('objet_id', $demandeId)
                ->where('etape', $etape)
                ->first();

            if (!$existant) {
                $workflowModel->insert($data);
            }
        }
    }

    /**
     * Récupérer les décisions d'approbation en cours.
     */
    public function getEtapesApprobation(int $demandeId): array
    {
        $workflowModel = new \App\Models\WorkflowValidationModel();
        $rows = $workflowModel->where('objet_type', 'demande_achat')
            ->where('objet_id', $demandeId)
            ->orderBy('id', 'ASC')
            ->findAll();

        $result = [];
        foreach ($rows as $row) {
            $result[$row['etape']] = $row;
        }
        return $result;
    }

    /**
     * Vérifier si l'utilisateur peut approuver ce document.
     * Règle serveur : personne n'approuve un document qu'il a créé.
     */
    public function peutApprouver(int $demandeId, int $utilisateurId, string $role): bool
    {
        $demande = $this->avecLignes($demandeId);

        if (!$demande) return false;

        // CONTROLE SERVEUR : on ne peut pas approuver sa propre demande
        if ((int) $demande['utilisateur_id'] === $utilisateurId) {
            return false;
        }

        // Le DG peut tout approuver
        if ($role === 'dg') {
            return true;
        }

        // Récupérer le montant de la demande
        $montant = (float) ($demande['montant_ht'] ?? 0);

        // Récupérer les configs de seuil
        $configs = $this->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('montant_max >', 0)
            ->orderBy('level')
            ->get()->getResultArray();

        foreach ($configs as $config) {
            $montantMax = (float) $config['montant_max'];

            // Si le montant est inférieur ou égal au seuil de ce niveau
            if ($montant <= $montantMax) {
                // Vérifier si le rôle peut approuver à ce niveau
                $roleApprouve = $config['role_approver'] ?? '';
                if ($role === $roleApprouve) {
                    return true;
                }
                // Sous-seuil : chef hiérarchique peut toujours décider
                if ($config['level'] == 1 && $role === 'chef_hierarchique') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Mettre à jour le statut et enregistrer l'étape d'approbation.
     */
    public function mettreAJourStatut(int $demandeId, string $nouveauStatut, int $utilisateurId, string $role, ?string $motif = null): bool
    {
        $demande = $this->avecLignes($demandeId);
        if (!$demande) return false;

        // Contrôle serveur : on ne peut pas modifier sa propre demande
        if ((int) $demande['utilisateur_id'] === $utilisateurId) {
            return false;
        }

        // Mettre à jour le statut
        $statutModel = new \App\Models\StatutBesoinModel();
        $statutId = $statutModel->where('libelle', $nouveauStatut)->value('id');
        if ($statutId) {
            $this->update($demandeId, ['statut_id' => $statutId]);
        }

        // Enregistrer dans l'historique
        $this->db->table('historique_da')->insert([
            'demande_achat_id' => $demandeId,
            'ancien_statut' => $demande['statut_libelle'] ?? 'Inconnu',
            'nouveau_statut' => $nouveauStatut,
            'changement_par' => $utilisateurId,
            'motif_code' => $motif,
            'commentaire' => $motif ? 'Motif : ' . $motif : null,
            'date_changement' => date('Y-m-d H:i:s')
        ]);

        // Enregistrer l'étape d'approbation dans workflow_validation
        $this->enregistrerEtapeApprobation($demandeId, $role, $utilisateurId, $nouveauStatut);

        // Notifier le prochain approbateur
        $this->notifierProchainApprobateur($demandeId, $role);

        return true;
    }

    /**
     * Enregistrer une étape d'approbation dans workflow_validation.
     */
    protected function enregistrerEtapeApprobation(int $demandeId, string $role, int $utilisateurId, string $nouveauStatut): void
    {
        $workflowModel = new \App\Models\WorkflowValidationModel();

        // Déterminer quelle étape (N1, N2, N3) selon le montant
        $montant = (float) ($demande['montant_ht'] ?? 0);
        $config = $this->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('montant_max >', 0)
            ->orderBy('level')
            ->limit(1)
            ->first();

        $level = 1; // par défaut N1
        $etape = 'rh'; // par défaut RH

        if ($config) {
            $level = $config['level'];
            $etape = match ($level) {
                1 => 'rh',
                2 => 'finance',
                3 => 'dg',
                default => 'rh'
            };
        }

        // Vérifier si l'étape existe déjà
        $existant = $workflowModel->where('objet_type', 'demande_achat')
            ->where('objet_id', $demandeId)
            ->where('etape', $etape)
            ->first();

        $data = [
            'objet_type' => 'demande_achat',
            'objet_id' => $demandeId,
            'etape' => $etape,
            'decision' => $nouveauStatut === 'Approuvé' ? 'accepte' : 'refuse',
            'valideur_id' => $utilisateurId,
            'automatique' => 0,
            'commentaire' => $motif ?? '',
            'date_decision' => date('Y-m-d H:i:s')
        ];

        if ($existant) {
            $workflowModel->update($existant['id'], $data);
        } else {
            $workflowModel->insert($data);
        }
    }

    /**
     *Notifier le prochain approbateur.
     */
    protected function notifierProchainApprobateur(int $demandeId, string $roleActuel): void
    {
        $demande = $this->avecLignes($demandeId);
        if (!$demande) return;

        $nextApprover = null;
        $nextRole = null;
        $lien = '/demande_achat/' . $demandeId;

        // Déterminer qui est le prochain selon le circuit
        $configs = $this->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('montant_max >', 0)
            ->orderBy('level')
            ->get()->getResultArray();

        $montant = (float) ($demande['montant_ht'] ?? 0);

        // Trouver la première étape non validée
        foreach ($configs as $config) {
            $montantMax = (float) $config['montant_max'];
            $roleApprouve = $config['role_approver'] ?? '';

            if ($montant <= $montantMax && $roleApprouve) {
                // Vérifier si cette étape a déjà été validée
                $workflowModel = new \App\Models\WorkflowValidationModel();
                $etepeValidee = $workflowModel->where('objet_type', 'demande_achat')
                    ->where('objet_id', $demandeId)
                    ->where('etape', $config['role_approver'] ?? 'chef_hierarchique')
                    ->where('decision', 'accepte')
                    ->first();

                if (!$etepeValidee) {
                    $nextApprover = $config['role_approver'];
                    $nextRole = $config['role_approver'];
                    break;
                }
            }
        }

        // Si aucun trouvé, c'est le DG (dernière instance)
        if (!$nextApprover) {
            $nextRole = 'dg';
        }

        if ($nextRole && $nextApprover !== $roleActuel) {
            $message = 'Nouvelle demande d\'achat #' . $demandeId . ' en attente de votre validation (montant : ' . number_format($montant, 0, ' ', ' ') . ' Ar).';
            $notificationModel = new \App\Models\NotificationModel();
            $notificationModel->insert([
                'utilisateur_id' => 0, // Sera récupéré par le service
                'message' => mb_substr($message, 0, 255),
                'lien' => $lien,
                'lu' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }

    /**
     * Obtenir le statut de la demande avec contexte d'approbation.
     */
    public function getStatutAvecContexte(int $demandeId): array
    {
        $demande = $this->avecLignes($demandeId);
        $etapes = $this->getEtapesApprobation($demandeId);

        return [
            'id' => $demande['id'] ?? 0,
            'utilisateur_id' => $demande['utilisateur_id'] ?? 0,
            'departement_id' => $demande['departement_id'] ?? 0,
            'statut_id' => $demande['statut_id'] ?? 0,
            'statut_libelle' => $demande['statut_libelle'] ?? 'Inconnu',
            'montant_ht' => $demande['montant_ht'] ?? 0,
            'urgence' => $demande['urgence'] ?? 0,
            'justification' => $demande['justification'] ?? '',
            'etapes_approbation' => $etapes,
            'can_edit' => (int) $demande['utilisateur_id'] === (int) session()->get('id') ?? 0 ? 1 : 0
        ];
    }
}