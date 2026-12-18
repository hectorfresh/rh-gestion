<?php namespace App\Services;

use App\Models\DemandeAchatModel;
use App\Models\DemandeAchatLigneModel;
use App\Models\ArticleModel;
use App\Models\UtilisateurModel;
use App\Models\NotificationModel;
use App\Models\WorkflowValidationModel;
use App\Models\AuditLogModel;

/**
 * Service de gestion des demandes d'achat.
 * Règles : DA -> stock vérifié -> validation approbation -> BC -> réception -> facture -> paiement.
 */
class DemandeAchatService
{
    protected $daModel;
    protected $ligneModel;
    protected $articleModel;
    protected $userModel;
    protected $workflowModel;
    protected $auditModel;
    protected $notificationModel;
    protected $db;

    public function __construct()
    {
        $this->daModel = new DemandeAchatModel();
        $this->ligneModel = new DemandeAchatLigneModel();
        $this->articleModel = new ArticleModel();
        $this->userModel = new UtilisateurModel();
        $this->workflowModel = new WorkflowValidationModel();
        $this->auditModel = new AuditLogModel();
        $this->notificationModel = new NotificationModel();
        $this->db = db_connect();
    }

    /**
     * Créer une nouvelle demande d'achat.
     * Validation serveur : demandeur ≠ soi-même, départements autorisés.
     */
    public function creerDemande(array $data, int $createurId): array
    {
        // Récupérer les informations de l'utilisateur
        $utilisateur = $this->userModel->find($createurId);
        if (!$utilisateur) {
            return ['ok' => false, 'message' => 'Utilisateur introuvable.'];
        }

        // Récupérer le département de l'utilisateur
        $salarie = $this->userModel->table('salarie')
            ->where('utilisateur_id', $createurId)
            ->where('actif', 1)
            ->first();

        $departementId = $salarie ? (int) $salarie['departement_id'] : 0;

        // Valider que les lignes sont fournies
        $lignesData = $data['lignes'] ?? [];
        if (empty($lignesData)) {
            return ['ok' => false, 'message' => 'Au moins une ligne doit être spécifiée.'];
        }

        // Calculer le montant estimé (Σ qté × prix_reference)
        $montantEstime = 0;
        foreach ($lignesData as $l) {
            $articleId = (int) ($l['article_id'] ?? 0);
            $quantite = (int) ($l['quantite'] ?? 0);
            if ($articleId > 0 && $quantite > 0) {
                $article = $this->articleModel->find($articleId);
                if ($article) {
                    $prixRef = (float) ($article['prix_reference'] ?? 0);
                    $montantEstime += $quantite * $prixRef;
                }
            }
        }

        // Préparer les données de la DA
        $daData = [
            'utilisateur_id' => $createurId,
            'departement_id' => $data['departement_id'] ?? $departementId,
            'urgence' => !empty($data['urgence']) ? 1 : 0,
            'justification' => $data['justification'] ?? '',
            'montant_estime' => $montantEstime,
            'centre_cout' => $data['centre_cout'] ?? 'rh',
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Insérer la DA
        $resultat = $this->daModel->insertDemande($daData, $createurId, 'employee');
        if (!$resultat['ok']) {
            return $resultat;
        }

        $demandeId = $resultat['id'];

        // Insérer les lignes
        foreach ($lignesData as $l) {
            $articleId = (int) ($l['article_id'] ?? 0);
            $quantite = (int) ($l['quantite'] ?? 0);

            // Vérifier le stock
            $stockDisponible = 0; // À implémenter avec StockService
            $qteADemander = $quantite;

            // Si stock insuffisant, qte_a_acheter = totalité, sinon différence
            $lData = [
                'demande_achat_id' => $demandeId,
                'article_id' => $articleId,
                'quantite' => $quantite,
                'qte_stock_couverte' => 0, // À calculer avec StockService
                'qte_a_acheter' => $qteADemander
            ];
            $this->ligneModel->insert($lData);
        }

        // Notifier le chef hiérarchique
        $this->notifierChefHierarchique($demandeId, $createurId);

        // Audit
        $this->auditModel->log($createurId, 'demande_achat.creer', 'demande_achat', $demandeId, [
            'departement_id' => $departementId,
            'montant_estime' => $montantEstime,
            'lignes_count' => count($lignesData)
        ]);

        return [
            'ok' => true,
            'message' => 'Demande d\'achat #' . $demandeId . ' créée avec succès.',
            'demande_id' => $demandeId,
            'montant_estime' => $montantEstime,
            'lignes_count' => count($lignesData)
        ];
    }

    /**
     *Notifier le chef hiérarchique.
     */
    protected function notifierChefHierarchique(int $demandeId, int $createurId): void
    {
        $demande = $this->daModel->avecLignes($demandeId);
        if (!$demande) return;

        // Trouver le chef hiérarchique
        $chefId = $this->daModel->trouverChefHierarchique($demande['utilisateur_id']);

        if ($chefId) {
            $message = 'Nouvelle demande d\'achat #' . $demandeId . ' à valider (N1 - Chef hiérarchique).';
            $this->envoyerNotification($chefId, $message, '/demande_achat/' . $demandeId);
        }
    }

    /**
     *Envoyer une notification.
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
     * Récupérer mes demandes (celles de l'utilisateur connecté).
     */
    public function mesDemandes(): array
    {
        $userId = session()->get('id') ?? 0;
        return $this->daModel->db->table('demande_achat da')
            ->select('da.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, d.libelle AS departement_libelle')
            ->join('utilisateur u', 'u.id = da.utilisateur_id')
            ->join('departement d', 'd.id = da.departement_id', 'left')
            ->where('da.utilisateur_id', $userId)
            ->orderBy('da.created_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Récupérer mes DA en attente validation (pour chef hiérarchique).
     */
    public function mesDAValidation(): array
    {
        $userId = session()->get('id') ?? 0;
        $role = session()->get('role') ?? 'employee';

        // Récupérer les configs de seuil
        $configs = $this->daModel->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('actif', 1)
            ->orderBy('level')
            ->get()->getResultArray();

        // Récupérer toutes les DA en cours
        $das = $this->daModel->db->table('demande_achat da')
            ->select('da.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, d.libelle AS departement_libelle')
            ->join('utilisateur u', 'u.id = da.utilisateur_id')
            ->join('departement d', 'd.id = da.departement_id', 'left')
            ->whereIn('da.statut_id', [1, 2]) // Brouillon, Soumis (approximatif)
            ->orderBy('da.created_at', 'DESC')
            ->get()->getResultArray();

        // Filtrer selon les rôles
        $resultats = [];
        foreach ($das as $da) {
            $peutTraiter = $this->peutTraiterDemande($da['id'], $role);
            if ($peutTraiter) {
                $resultats[] = $da;
            }
        }

        return $resultats;
    }

    /**
     * Vérifier si l'utilisateur peut traiter cette DA.
     */
    protected function peutTraiterDemande(int $demandeId, string $role): bool
    {
        $demande = $this->daModel->avecLignes($demandeId);
        if (!$demande) return false;


        // Contrôle serveur : on ne peut pas approuver sa propre demande
        if ((int) $demande['utilisateur_id'] === session()->get('id') ?? 0) {
            return false;
        }

        // Le DG peut tout traiter
        if ($role === 'dg') {
            return true;
        }

        // Vérifier selon le montant et le rôle
        $montant = (float) ($demande['montant_estime'] ?? 0);
        $config = $this->daModel->db->table('approval_config')
            ->where('document_type', 'demande_achat')
            ->where('montant_max >', 0)
            ->orderBy('level')
            ->get()->getRowArray();

        if (!$config) return false;

        $montantMax = (float) $config['montant_max'];
        $roleApprouve = $config['role_approver'] ?? '';

        if ($montant <= $montantMax) {
            if ($role === $roleApprouve) {
                return true;
            }
            if ($config['level'] == 1 && $role === 'chef_hierarchique') {
                return true;
            }
        }

        return false;
    }

    /**
     * Obtenir le détail d'une demande avec parcours de validation.
     */
    public function detailDemande(int $demandeId): array
    {
        $demande = $this->daModel->avecLignes($demandeId);
        if (!$demande) {
            return ['ok' => false, 'message' => 'Demande introuvable.'];
        }

        // Lignes de la demande
        $demande['lignes'] = $this->daModel->getLignes($demandeId);

        // Récupérer les étapes d'approbation
        $etapes = $this->daModel->getEtapesApprobation($demandeId);

        // Récupérer l'historique
        $historique = $this->daModel->db->table('historique_da h')
            ->select('h.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, h.motif_code AS motif')
            ->join('utilisateur u', 'u.id = h.changement_par', 'left')
            ->where('h.demande_achat_id', $demandeId)
            ->orderBy('h.date_changement', 'ASC')
            ->get()->getResultArray();

        return [
            'ok' => true,
            'demande' => $demande,
            'etapes' => $etapes,
            'historique' => $historique,
            'montant_estime' => $demande['montant_estime'] ?? 0,
            'urgente' => !empty($demande['urgence'])
        ];
    }

    /**
     * Valider une DA (étape approbation).
     */
    public function validerDemande(int $demandeId, int $validateurId, string $role, string $decision, ?string $motif = null): array
    {
        // Vérifier les droits
        if (!$this->peutTraiterDemande($demandeId, $role)) {
            return ['ok' => false, 'message' => 'Vous n\'êtes pas autorisé à valider cette demande.'];
        }

        // Mettre à jour le statut
        $nouveauStatut = $decision === 'approuver' ? 'SOUMIS' : 'REJETE';
        $resultat = $this->daModel->mettreAJourStatut($demandeId, $nouveauStatut, $validateurId, $role, $motif);

        if ($resultat && $decision === 'approuver') {
            // Vérifier si toutes les étapes sont complètes
            $etapesCompletes = $this->verifierToutesEtapesCompletes($demandeId);

            if ($etapesCompletes) {
                // Promouvoir à "COMMANDÉ" et créer le BC
                // Note : le BC sera créé par l'approbation finale (DG)
                $this->notifierProchainEtapes($demandeId, $role);
            }
        }

        return $resultat;
    }

    /**
     * Vérifier si toutes les étapes d'approbation sont complètes.
     */
    protected function verifierToutesEtapesCompletes(int $demandeId): bool
    {
        $etapes = $this->daModel->getEtapesApprobation($demandeId);
        $toutesAcceptees = true;

        foreach ($etapes as $etape) {
            if ($etape['decision'] !== 'accepte') {
                $toutesAcceptees = false;
                break;
            }
        }
        return $toutesAcceptees && count($etapes) > 0;
    }

    /**
     *Notifier les prochaines étapes.
     */
    protected function notifierProchainEtapes(int $demandeId, string $roleActuel): void
    {
        $etapes = $this->daModel->getEtapesApprobation($demandeId);

        foreach ($etapes as $etape) {
            $roleProchain = $etape['valideur_id'] ? null : null; // À déterminer
            // Simplifié : notifier le prochain selon le circuit
        }
    }
}



