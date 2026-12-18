<?php

namespace App\Services;

use App\Models\ProformaModel;
use App\Models\FournisseurModel;
use App\Models\UtilisateurModel;
use App\Models\AffectationModel;
use App\Models\BudgetDepartementModel;
use App\Models\WorkflowValidationModel;
use CodeIgniter\Database\MySQLi;
use CodeIgniter\Session;

/**
 * Service de gestion des proformas et du circuit d'approbation d'achat.
 *
 * Responsabilités :
 * - Comparaison des offres proforma (prix, délai_livraison, delai_paiement)
 * - Règle de sélection : meilleurs critères selon seuils configurables
 * - Consultation min 3 / max 5 fournisseurs au-dessus du seuil montant
 * - Circuit d'approbation : demandeur -> chef hiérarchique -> finance -> DG
 * - Seuils d'approbation configurables en base (niveau, rôle, montant max, cumulatif)
 * - Contrôle serveur : personne n'approuve un document qu'il a créé
 * - Journal d'audit et notification à chaque transition
 *
 * Architecture : logique dans Services, controleurs minces.
 * Style : CodeIgniter 4, PHP 8+, types stricts, commentaires français.
 */
class ProformaService
{
    private $db;
    private ProformaModel $proformaModel;
    private UtilisateurModel $utilisateurModel;
    private AffectationModel $affectationModel;
    private BudgetDepartementModel $budgetModel;
    private \App\Services\AuditService $audit;
    private \App\Services\NotificationService $notifications;
    private $session;

    /** Seuils de consultation fournisseur par défaut (montant au-dessus duquel on consulte 3-5 fournisseurs) */
    private const SEUIL_CONSULTATION_PAR_DEFAUT = 100000.0; // 100 000 Ar, paramétrable en base

    /**
     * Constructeur : injection des dépendances.
     */
    public function __construct()
    {
        $this->db              = db_connect();
        $this->proformaModel   = new ProformaModel();
        $this->utilisateurModel = new UtilisateurModel();
        $this->affectationModel = new AffectationModel();
        $this->budgetModel     = new BudgetDepartementModel();
        $this->audit            = new \App\Services\AuditService();
        $this->notifications   = new \App\Services\NotificationService();
        $this->session         = session();
    }

    // ---------------------------------------------------------
    // COMPARAISON DES OFFRES PROFORMA
    // ---------------------------------------------------------

    /**
     * Compare deux offres proforma selon les critères : prix, délai_livraison, delai_paiement.
     * Applique la règle : à prix et livraison équivalents -> délai de paiement le plus long gagne.
     *
     * @param array $offre1 [montant_total, delai_livraison, delai_paiement, fournisseur_nom, ...]
     * @param array $offre2 [montant_total, delai_livraison, delai_paiement, fournisseur_nom, ...]
     * @return int -1 si $offre1 est préférée, 1 si $offre2 est préférée, 0 si égalité
     */
    public function comparerOffres(array $offre1, array $offre2): int
    {
        // Extraire les clés principales
        $prix1      = (float) ($offre1['montant_total'] ?? 0);
        $prix2      = (float) ($offre2['montant_total'] ?? 0);
        $delai1     = (int) ($offre1['delai_livraison'] ?? 0);
        $delai2     = (int) ($offre2['delai_livraison'] ?? 0);
        $delaiPaiement1 = (int) ($offre1['delai_paiement'] ?? 0);
        $delaiPaiement2 = (int) ($offre2['delai_paiement'] ?? 0);

        // 1. Comparaison des prix
        if ($prix1 < $prix2) {
            return -1; // offre1 moins chère -> préférée
        }
        if ($prix1 > $prix2) {
            return 1;  // offre2 moins chère -> préférée
        }

        // Prix égaux -> comparer les délais de livraison
        if ($delai1 < $delai2) {
            return -1; // délai plus court -> préférable
        }
        if ($delai1 > $delai2) {
            return 1;  // délai plus long -> moins préférable
        }

        // Prix et délai de livraison égaux -> comparer les délais de paiement (le plus long gagne)
        if ($delaiPaiement1 > $delaiPaiement2) {
            return -1; // délai paiement plus long -> préférable
        }
        if ($delaiPaiement1 < $delaiPaiement2) {
            return 1;  // délai paiement plus court -> moins préférable
        }

        // Tout est égal
        return 0;
    }

    /**
     * Retourne les avantages/inconvénients d'une offre proforma.
     *
     * @param array $offre
     * @return array['avantages'=>string, 'inconvénients'=>string]
     */
    public function analyserOffre(array $offre): array
    {
        $avantages = [];
        $inconvénients = [];

        $prix      = (float) ($offre['montant_total'] ?? 0);
        $delai     = (int) ($offre['delai_livraison'] ?? 0);
        $delaiPaiement = (int) ($offre['delai_paiement'] ?? 0);

        // Avantages / inconvénients sur le délai de livraison
        if ($delai <= 7) {
            $avantages[] = 'Délai de livraison court (' . $delai . ' j)';
        } elseif ($delai <= 14) {
            $avantages[] = 'Délai de livraison raisonnable (' . $delai . ' j)';
        } else {
            $inconvénients[] = 'Délai de livraison long (' . $delai . ' j)';
        }

        // Avantages / inconvénients sur le délai de paiement
        if ($delaiPaiement >= 30) {
            $avantages[] = 'Délai de paiement avantageux (' . $delaiPaiement . ' j)';
        } elseif ($delaiPaiement >= 15) {
            $avantages[] = 'Délai de paiement correct (' . $delaiPaiement . ' j)';
        } else {
            $inconvénients[] = 'Délai de paiement court (' . $delaiPaiement . ' j)';
        }

        // Si aucune liste n'a été remplie, mettre des valeurs par défaut
        if (empty($avantages)) {
            $avantages = ['Aucun avantage notable identifié'];
        }
        if (empty($inconvénients)) {
            $inconvénients = ['Aucun inconvénient majeur identifié'];
        }

        return [
            'avantages' => implode(', ', $avantages),
            'inconvénients' => implode(', ', $inconvénients),
        ];
    }

    // ---------------------------------------------------------
    // CONSULTATION FOURNISSEURS (min 3 / max 5 au-dessus seuil)
    // ---------------------------------------------------------

    /**
     * Détermine si une consultation fournisseur est nécessaire selon le montant.
     * Au-dessus du seuil configurable -> min 3 offres (max 5).
     *
     * @param float $montantTotal
     * @param float $seuilConsultation Montant seuil (optionnel, utilise la valeur par défaut si non fournie)
     * @return bool true si consultation nécessaire
     */
    public function consulterFournisseursNecessaire(float $montantTotal, ?float $seuilConsultation = null): bool
    {
        $seuil = $seuilConsultation ?? self::SEUIL_CONSULTATION_PAR_DEFAUT;
        return $montantTotal > $seuil;
    }

    /**
     * Récupère les offres proforma pour une demande d'achat donnée.
     * Si au-dessus du seuil, retourne min 3, max 5 offres triées par défaut.
     *
     * @param int $demandeAchatId
     * @param float|null $seuilConsultation Seuil personnalisé
     * @return array Liste des offres proforma avec analyse
     */
    public function obtenirOffres(int $demandeAchatId, ?float $seuilConsultation = null): array
    {
        $proformas = $this->proformaModel->parDemandeAvecDetails($demandeAchatId);

        $aMontant = (float) ($seuilConsultation ?? self::SEUIL_CONSULTATION_PAR_DEFAUT);

        // Filtrer et limiter selon le seuil
        $offresTraitees = [];
        foreach ($proformas as $p) {
            $montant = (float) ($p['montant_total'] ?? 0);
            if ($montant > $aMontant) {
                // Au-dessus du seuil : on garde jusqu'à 5 offres maximum
                if (count($offresTraitees) < 5) {
                    $analyse = $this->analyserOffre($p);
                    $offresTraitees[] = array_merge($p, [
                        'analyse' => $analyse,
                        'type_consultation' => 'supra_seuil',
                    ]);
                }
            } else {
                // En dessous du seuil : on quand même les afficher (peuvent être suffisantes)
                $analyse = $this->analyserOffre($p);
                $offresTraitees[] = array_merge($p, [
                    'analyse' => $analyse,
                    'type_consultation' => 'sous_seuil',
                ]);
            }
        }

        // Trier par défaut : prix ascendant, puis délai livraison ascendant, puis délai paiement descendant
        $comparaisons = [];
        foreach ($offresTraitees as $o) {
            $comparaisons[] = $this->comparerOffres(
                ['montant_total' => (float) $o['montant_total'], 'delai_livraison' => (int) $o['delai_livraison'], 'delai_paiement' => (int) $o['delai_paiement']],
                ['montant_total' => (float) end($offresTraitees)['montant_total'], 'delai_livraison' => (int) end($offresTraitees)['delai_livraison'], 'delai_paiement' => (int) end($offresTraitees)['delai_paiement']]
            );
        }
        // Simple tri par prix croissant
        usort($offresTraitees, function($a, $b) {
            $pa = (float) ($a['montant_total'] ?? 0);
            $pb = (float) ($b['montant_total'] ?? 0);
            if ($pa < $pb) return -1;
            if ($pa > $pb) return 1;
            // Si prix égaux, comparer délai livraison
            $da = (int) ($a['delai_livraison'] ?? 0);
            $db = (int) ($b['delai_livraison'] ?? 0);
            if ($da < $db) return -1;
            if ($da > $db) return 1;
            // Si délai égaux, comparer délai paiement (plus long gagne -> première)
            $dpa = (int) ($a['delai_paiement'] ?? 0);
            $dpb = (int) ($b['delai_paiement'] ?? 0);
            if ($dpa > $dpb) return -1;
            if ($dpa < $dpb) return 1;
            return 0;
        });

        return $offresTraitees;
    }

    /**
     * Analyse comparative complète des offres proforma pour une demande d'achat.
     * Calcule les scores, identifie la meilleure offre, vérifie le seuil de consultation.
     *
     * @param int $demandeAchatId
     * @return array ['offres' => array, 'meilleure' => array|null, 'seuil' => array, 'regleUrgence' => array]
     */
    public function analyserComparatif(int $demandeAchatId): array
    {
        // Récupérer les offres
        $offres = $this->obtenirOffres($demandeAchatId);

        // Récupérer les infos de la DA pour l'urgence
        $demandeAchat = $this->db->table('demande_achat')
            ->select('urgence, montant_estime AS montant_ht')
            ->where('id', $demandeAchatId)
            ->get()
            ->getRowArray();

        $urgente = $demandeAchat ? (bool) ($demandeAchat['urgence'] ?? false) : false;

        // Vérifier le seuil de consultation (min 3 offres au-dessus du seuil)
        $seuilInfo = $this->proformaModel->verifierSeuilConsultation($demandeAchatId);

        // Calculer les scores comparatifs pour chaque offre
        foreach ($offres as &$offre) {
            $score = $this->proformaModel->calculerScoreComparatif($offre['id']);
            $offre['score_comparatif'] = $score;
            // Mettre à jour en base
            $this->proformaModel->update($offre['id'], ['score_comparatif' => $score]);
        }

        // Trier par score décroissant (meilleur en premier)
        usort($offres, function($a, $b) {
            return ($b['score_comparatif'] ?? 0) <=> ($a['score_comparatif'] ?? 0);
        });

        // Appliquer la règle d'urgence si applicable
        $regleUrgence = null;
        if ($urgente && !empty($offres)) {
            // En mode urgence : priorité au délai de livraison le plus court
            $regleUrgence = $this->reglePrioriteUrgence($offres[0], true);
        } elseif (!empty($offres)) {
            // Mode normal : marge financière
            $regleUrgence = $this->reglePrioriteUrgence($offres[0], false, $offres[0]);
        }

        // Meilleure offre (basée sur le score)
        $meilleure = !empty($offres) ? $offres[0] : null;

        return [
            'offres'         => $offres,
            'meilleure'      => $meilleure,
            'seuil'          => $seuilInfo,
            'regleUrgence'   => $regleUrgence,
            'urgente'        => $urgente,
            'nbOffres'       => count($offres),
        ];
    }

    /**
     * Valider le choix d'une proforma par un acheteur.
     * Contrôles serveur :
     * - Rôle acheteur ou DG requis
     * - L'utilisateur ne doit pas être le demandeur de la DA
     * - La proforma doit être dans un statut valide
     *
     * @param int $proformaId
     * @param int $demandeAchatId
     * @param int $userId
     * @param string $userRole
     * @return array ['status' => 'success'|'error', 'message' => string]
     */
    public function validerChoix(int $proformaId, int $demandeAchatId, int $userId, string $userRole): array
    {
        // Contrôle serveur : rôle acheteur ou DG requis
        if ($userRole !== 'acheteur' && $userRole !== 'dg') {
            $this->audit->log($userId, 'proforma.choisir.refuse_droits', 'proforma', $proformaId, [
                'raison' => 'role_insuffisant',
                'role_actuel' => $userRole,
                'roles_requis' => ['acheteur', 'dg'],
            ]);
            return [
                'status' => 'error',
                'message' => 'Droits insuffisants : seul un acheteur ou la DG peut sélectionner une offre.'
            ];
        }

        // Vérifier que la proforma appartient bien à cette demande d'achat
        $proforma = $this->db->table('proforma')
            ->select('proforma.*, demande_achat.utilisateur_id AS demandeur_id')
            ->join('demande_achat', 'demande_achat.id = proforma.demande_achat_id')
            ->where('proforma.id', $proformaId)
            ->where('proforma.demande_achat_id', $demandeAchatId)
            ->get()
            ->getRowArray();

        if (!$proforma) {
            return [
                'status' => 'error',
                'message' => 'Proforma introuvable pour cette demande d\'achat.'
            ];
        }

        // Contrôle serveur : l'utilisateur ne doit pas être le demandeur
        if ((int) $proforma['demandeur_id'] === $userId) {
            $this->audit->log($userId, 'proforma.choisir.refuse_autre', 'proforma', $proformaId, [
                'raison' => 'utilisateur_creation',
                'message' => 'Vous ne pouvez pas sélectionner une offre pour votre propre demande d\'achat.',
            ]);
            return [
                'status' => 'error',
                'message' => 'Vous ne pouvez pas sélectionner une offre pour votre propre demande d\'achat.'
            ];
        }

        // Vérifier que la proforma est en statut valide pour être choisie
        if (!in_array($proforma['statut'], ['recu', 'analyse'])) {
            return [
                'status' => 'error',
                'message' => 'Cette proforma ne peut pas être choisie (statut actuel : ' . $proforma['statut'] . ').'
            ];
        }

        // Déléguer au model pour la transaction complète (mise à jour statuts, audit, notification)
        return $this->proformaModel->marquerChoisi($proformaId, $userId);
    }

    // ---------------------------------------------------------
    // CIRCUIT D'APPROBATION
    // ---------------------------------------------------------

    /**
     * Détermine le prochain approbateur dans le circuit.
     * Circuit : demandeur -> chef hiérarchique (affectation.manager_id) -> finance -> DG
     *
     * @param int $demandeAchatId
     * @param int $utilisateurId Identifiant de l'utilisateur qui a créé la demande
     * @return array|false [etape, approverId, role, decisionEnAttente] ou false si circuit terminé
     */
    public function prochainApprover(int $demandeAchatId, int $utilisateurId): array|false|null
    {
        // Vérifier si l'utilisateur est le créateur de la demande (contrôle serveur)
        $demandeAchat = $this->db->table('demande_achat')
            ->where('id', $demandeAchatId)
            ->where('utilisateur_id', $utilisateurId)
            ->get()
            ->getRowArray();

        if (! $demandeAchat) {
            return false;
        }

        // Contrôle serveur : personne n'approuve un document qu'il a créé
        if ((int) $demandeAchat['utilisateur_id'] === $utilisateurId) {
            $this->audit->log($utilisateurId, 'proforma.approuver.refuse_autre', 'demande_achat', $demandeAchatId, [
                'raison' => 'utilisateur_creation',
                'message' => 'Vous ne pouvez pas approuver une demande que vous avez créée.',
            ]);
            return false;
        }

        // Récupérer le rôle de l'utilisateur courant
        $utilisateur = $this->utilisateurModel->find($utilisateurId);
        $roleId      = (int) ($utilisateur['role_id'] ?? 0);
        $roleLibelle = $this->libelleRole($roleId);

        // Récupérer le département et le manager (chef hiérarchique) via affectation
        $affectation = $this->affectationModel->where('salarie_id', $utilisateurId)->orderBy('date_debut', 'DESC')->first();
        $managerId   = (int) ($affectation['manager_id'] ?? 0);
        $departementId = (int) ($affectation['departement_id'] ?? 0);

        // Récupérer le montant total des proformas liées à cette demande
        $proformas = $this->proformaModel->parDemandeAvecDetails($demandeAchatId);
        $montantTotal = 0.0;
        foreach ($proformas as $p) {
            $montantTotal += (float) ($p['montant_total'] ?? 0);
        }

        // Détecter quelle étape est en cours via workflow_validation
        $existingValidation = $this->db->table('workflow_validation')
            ->where('objet_type', 'demande_achat')
            ->where('objet_id', $demandeAchatId)
            ->whereIn('etape', ['rh', 'finance', 'dg'])
            ->get()
            ->getResultArray();

        $etapesEffectuees = [];
        foreach ($existingValidation as $v) {
            $etapesEffectuees[$v['etape']] = $v['decision'];
        }

        // Logique de progression du circuit
        // 1. Si l'étape RH n'est pas encore traitée
        if (! isset($etapesEffectuees['rh'])) {
            // Le manager ou DG peut être le chef hiérarchique
            return [
                'etape' => 'rh',
                'approverId' => $managerId,
                'role' => $roleLibelle,
                'decisionEnAttente' => true,
                'montantTotal' => $montantTotal,
                'departementId' => $departementId,
            ];
        }

        // 2. Si l'étape RH est traitée mais finance non
        if (! isset($etapesEffectuees['finance'])) {
            // Si RH a accepté, on passe en finance
            if (isset($etapesEffectuees['rh']) && $etapesEffectuees['rh'] === 'accepte') {
                return [
                    'etape' => 'finance',
                    'approverId' => null, // finance automatique ou comptable
                    'role' => 'comptable',
                    'decisionEnAttente' => true,
                    'montantTotal' => $montantTotal,
                    'departementId' => $departementId,
                ];
            }
            // Si RH n'a pas encore décidé, on y renvoie (ne devrait pas arriver si le circuit est respecté)
            return $this->prochainApprover($demandeAchatId, $utilisateurId);
        }

        // 3. Si les étapes RH et finance sont traitées mais DG non
        if (! isset($etapesEffectuees['dg'])) {
            // Si finance a accepté, on passe en DG
            if (isset($etapesEffectuees['finance']) && $etapesEffectuees['finance'] === 'accepte') {
                return [
                    'etape' => 'dg',
                    'approverId' => null, // DG décide
                    'role' => 'dg',
                    'decisionEnAttente' => true,
                    'montantTotal' => $montantTotal,
                    'departementId' => $departementId,
                ];
            }
            // Si finance n'a pas encore décidé
            return $this->prochainApprover($demandeAchatId, $utilisateurId);
        }

        // Circuit terminé - toutes les étapes sont passées
        return false;
    }

    /**
     * Retourne le libellé d'un rôle.
     *
     * @param int $roleId
     * @return string
     */
    private function libelleRole(int $roleId): string
    {
        $row = db_connect()->table('role')->where('id', $roleId)->get()->getRowArray();
        return (string) ($row['libelle'] ?? 'inconnu');
    }

    /**
     * Enregistre une décision d'approbation dans workflow_validation et met à jour la demande d'achat.
     *
     * @param int $demandeAchatId
     * @param int $utilisateurId
     * @param string $etape 'rh' | 'finance' | 'dg'
     * @param string $decision 'accepte' | 'refuse'
     * @param string $commentaire
     * @return bool
     */
    public function enregistrerDecisionApprover(int $demandeAchatId, int $utilisateurId, string $etape, string $decision, string $commentaire = ''): bool
    {
        // Contrôle serveur : on vérifie que l'utilisateur n'est pas le créateur
        $demandeAchat = $this->db->table('demande_achat')
            ->where('id', $demandeAchatId)
            ->where('utilisateur_id', $utilisateurId)
            ->get()
            ->getRowArray();

        if ($demandeAchat && (int) $demandeAchat['utilisateur_id'] === $utilisateurId) {
            $this->audit->log($utilisateurId, 'proforma.approuver.refuse_autre', 'demande_achat', $demandeAchatId, [
                'raison' => 'utilisateur_creation',
            ]);
            return false;
        }

        $db = db_connect();
        $db->transBegin();

        try {
            // Enregistrer la décision dans workflow_validation
            $model = new \App\Models\WorkflowValidationModel();
            $row = $model->where('objet_type', 'demande_achat')
                ->where('objet_id', $demandeAchatId)
                ->where('etape', $etape)
                ->first();

            $data = [
                'objet_type'    => 'demande_achat',
                'objet_id'      => $demandeAchatId,
                'etape'         => $etape,
                'decision'      => $decision,
                'valideur_id'   => $utilisateurId,
                'automatique'   => 0,
                'commentaire'   => $commentaire,
                'date_decision' => date('Y-m-d H:i:s'),
            ];

            if ($row) {
                $model->update($row['id'], $data);
            } else {
                $model->insert($data);
            }

            // Mettre à jour le statut de la demande d'achat
            $nouveauStatut = 'Brouillon'; // par défaut
            if ($decision === 'accepte') {
                // Vérifier s'il y a encore des étapes en attente
                $etapesRestantes = $this->etapesRestantes($demandeAchatId);
                if (empty($etapesRestantes)) {
                    $nouveauStatut = 'Approuvé';
                } else {
                    $labels = [];
                    foreach ($etapesRestantes as $etape => $dec) {
                        $labels[] = $this->libelleEtape($etape);
                    }
                    $nouveauStatut = 'En attente ' . implode(', ', $labels);
                }
            } else {
                $nouveauStatut = 'Rejeté';
            }

            $this->db->table('demande_achat')
                ->where('id', $demandeAchatId)
                ->update(['statut_id' => (int) ($nouveauStatut === 'Approuvé' ? 1 : 2)]);

            // Enregistrement audit
            $this->audit->log($utilisateurId, 'proforma.approuver.' . $decision, 'demande_achat', $demandeAchatId, [
                'etape' => $etape,
                'decision' => $decision,
                'montant' => number_format($montantTotal ?? 0, 0, ' ', ' '),
            ]);

            // Notification selon l'étape
            $this->notifierTransition($etape, $decision, $demandeAchatId, $utilisateurId);

            $db->transCommit();
            return true;

        } catch (\Throwable $e) {
            $db->transRollback();
            return false;
        }
    }

    /**
     * Retourne le libellé d'une étape du workflow.
     *
     * @param string $etape
     * @return string
     */
    private function libelleEtape(string $etape): string
    {
        return match($etape) {
            'rh' => 'RH',
            'finance' => 'Finance',
            'dg' => 'DG',
            default => $etape,
        };
    }

    /**
     * Retourne les étapes encore en attente pour une demande d'achat.
     *
     * @param int $demandeAchatId
     * @return array Étapes en attente
     */
    private function etapesRestantes(int $demandeAchatId): array
    {
        $etapes = ['rh', 'finance', 'dg'];
        $resultats = [];

        foreach ($etapes as $etape) {
            $row = (new \App\Models\WorkflowValidationModel())
                ->where('objet_type', 'demande_achat')
                ->where('objet_id', $demandeAchatId)
                ->where('etape', $etape)
                ->where('decision', 'en_attente')
                ->first();
            if ($row) {
                $resultats[$etape] = 'en_attente';
            }
        }

        return $resultats;
    }

    /**
     * Envoie une notification selon l'étape du circuit.
     *
     * @param string $etape
     * @param string $decision
     * @param int $demandeAchatId
     * @param int $utilisateurId
     */
    private function notifierTransition(string $etape, string $decision, int $demandeAchatId, int $utilisateurId): void
    {
        $libelleEtape = $this->libelleEtape($etape);

        $message = 'Demande d\'achat n°' . $demandeAchatId . ' : ';
        $message .= ($decision === 'accepte' ? 'validée par le ' : ($decision === 'refuse' ? 'rejetée par le ' : 'modifiée par le '));
        $message .= $libelleEtape . '.';

        // Déterminer quiNotifier selon l'étape
        $destinataires = [];
        if ($etape === 'rh') {
            // Après RH, on notifie finance
            $destinataires = ['finance'];
        } elseif ($etape === 'finance') {
            // Après finance, on notifie DG
            $destinataires = ['dg'];
        }
        // Si etape === 'dg', le circuit est terminé, pas de notification

        // Envoyer aux rôles concernés
        if (! empty($destinataires)) {
            // Filtrer par rôle - envoyer à chaque rôle individuellement
            foreach ($destinataires as $roleCible) {
                $this->notifications->envoyerAuxRoles([$roleCible], $message, 'demande_achat/' . $demandeAchatId);
            }
        }
    }

    // ---------------------------------------------------------
    // SEUILS D'APPROBATION CONFIGURABLES EN BASE
    // ---------------------------------------------------------

    /**
     * Récupère les seuils d'approbation configurés en base.
     * Format : niveau (N1, N2, N3), rôle approbateur, montant maximum, cumulatif.
     *
     * @return array Liste des seuils
     */
    public function getSeuilsApprobation(): array
    {
        // Dans une implémentation complète, cette donnée viendrait d'une table de configuration
        // Pour l'instant, on retourne les valeurs par défaut issues des notes de cours
        return [
            [
                'niveau' => 'N1',
                'role' => 'manager',
                'montant_max' => 1000000.0, // 1 M Ar
                'cumulatif' => false,
            ],
            [
                'niveau' => 'N2',
                'role' => 'comptable',
                'montant_max' => 5000000.0, // 5 M Ar
                'cumulatif' => false,
            ],
            [
                'niveau' => 'N3',
                'role' => 'dg',
                'montant_max' => PHP_FLOAT_MAX, // au-delà
                'cumulatif' => false,
            ],
        ];
    }

    /**
     * Vérifie si un seuil d'approbation est franchi pour un montant donné.
     *
     * @param float $montant
     * @return array|false [niveau, role, depasse] ou false si dans les clous
     */
    public function verifierSeuilApprobation(float $montant): ?array
    {
        $seuils = $this->getSeuilsApprobation();

        foreach ($seuils as $seuil) {
            if ($montant > $seuil['montant_max']) {
                return [
                    'niveau' => $seuil['niveau'],
                    'role' => $seuil['role'],
                    'depasse' => true,
                    'montant_max' => $seuil['montant_max'],
                ];
            }
        }

        return false;
    }

    // ---------------------------------------------------------
    // COMPARAISON AVEC RÈGLE URGENCE
    // ---------------------------------------------------------

    /**
     * Applique la règle de priorité urgence :
     * - Si DA urgente -> priorité disponibilité (délai de livraison)
     * - Sinon marge financière (écart ≤ 1 % puis délai)
     *
     * @param array $offre Offre proforma
     * @param bool $urgente Si la demande est marquée urgente
     * @param array|float $referenceOffre Référence pour comparaison de marge (prix de base ou meilleure offre précédente)
     * @return array ['choisi'=>bool, 'raison'=>string, 'marge'=>float]
     */
    public function reglePrioriteUrgence(array $offre, bool $urgente, ?array $referenceOffre = null): array
    {
        $montantOffre = (float) ($offre['montant_total'] ?? 0);

        if ($urgente) {
            // Priorité disponibilité : le plus court délai de livraison gagne
            $delai = (int) ($offre['delai_livraison'] ?? 0);
            $raison = 'Priorité urgence : disponibilité (' . $delai . ' j)';

            return [
                'choisi' => true,
                'raison' => $raison,
                'marge' => 0.0,
            ];
        }

        // Règle normale : marge financière (écart ≤ 1 % puis délai)
        $referenceMontant = 0.0;
        if ($referenceOffre !== null && isset($referenceOffre['montant_total'])) {
            $referenceMontant = (float) $referenceOffre['montant_total'];
        }

        // Calculer l'écart par rapport à la référence
        if ($referenceMontant > 0) {
            $ecartPourcent = abs($montantOffre - $referenceMontant) / $referenceMontant * 100;
            if ($ecartPourcent <= 1.0) {
                // Les écarts sont ≤ 1 % -> on regarde le délai de paiement (le plus long gagne)
                $delaiPaiement = (int) ($offre['delai_paiement'] ?? 0);
                $raison = 'Marge ≤ 1 % (' . number_format($ecartPourcent, 2) . ' %) -> délai paiement ' . $delaiPaiement . ' j';

                return [
                    'choisi' => true,
                    'raison' => $raison,
                    'marge' => $ecartPourcent,
                ];
            }
        }

        // Si on arrive ici, l'écart est > 1 % ou pas de référence
        $raison = 'Écart > 1 % ou pas de référence';

        return [
            'choisi' => false,
            'raison' => $raison,
            'marge' => $referenceMontant > 0 ? ($ecartPourcent ?? 0) : 0.0,
        ];
    }

    // ---------------------------------------------------------
    // SÉLECTION DE L'OFFRE FINALE
    // ---------------------------------------------------------

    /**
     * Sélectionne la meilleure offre proforma selon toutes les règles.
     * - Au-dessus du seuil : min 3, max 5 offres consultées
     * - Règle de comparaison prix/délai/délai_paiement
     * - Règle urgence le cas échéant
     * - Sélection finale avec affichage des avantages/inconvénients
     *
     * @param int $demandeAchatId
     * @param bool $urgente
     * @param float|null $seuilConsultation
     * @return array|false ['offre'=>array, 'raison'=>string, 'offres_consultées'=>int]
     */
    public function selectionnerMeilleureOffre(int $demandeAchatId, bool $urgente = false, ?float $seuilConsultation = null): ?array
    {
        $offres = $this->obtenirOffres($demandeAchatId, $seuilConsultation);

        if (empty($offres)) {
            return false;
        }

        // Si urgence, appliquer la règle d'urgence
        if ($urgente) {
            // Trier par délai de livraison (le plus court d'abord)
            usort($offres, function($a, $b) {
                $da = (int) ($a['delai_livraison'] ?? 0);
                $db = (int) ($b['delai_livraison'] ?? 0);
                if ($da < $db) return -1;
                if ($da > $db) return 1;
                return 0;
            });

            $meilleure = $offres[0];
            $analyse = $this->analyserOffre($meilleure);

            return [
                'offre' => $meilleure,
                'raison' => 'Priorité urgence : sélectionnée offre avec le plus court délai de livraison (' . (int) ($meilleure['delai_livraison'] ?? 0) . ' j).',
                'analyse' => $analyse,
                'offres_consultées' => count($offres),
            ];
        }

        // Règle normale : comparer toutes les offres
        $meilleureNote = null;
        $meilleureOffre = null;

        foreach ($offres as $offre) {
            $note = $this->calculerNoteOffre($offre);

            if ($meilleureNote === null || $note < $meilleureNote) {
                $meilleureNote = $note;
                $meilleureOffre = $offre;
            }
        }

        if (! $meilleureOffre) {
            return false;
        }

        $analyse = $this->analyserOffre($meilleureOffre);

        return [
            'offre' => $meilleureOffre,
            'raison' => 'Meilleure offre sélectionnée sur critères Prix / Délai / Délai paiement.',
            'analyse' => $analyse,
            'offres_consultées' => count($offres),
            'note' => $meilleureNote,
        ];
    }

    /**
     * Calcule un score pour une offre (plus bas = meilleur).
     * Priorité : prix bas -> délai court -> délai paiement long
     *
     * @param array $offre
     * @return float Score normalisé
     */
    private function calculerNoteOffre(array $offre): float
    {
        $prix      = (float) ($offre['montant_total'] ?? 0);
        $delai     = (int) ($offre['delai_livraison'] ?? 0);
        $delaiPaiement = (int) ($offre['delai_paiement'] ?? 0);

        // Normaliser les scores (exemples de coefficients)
        // Prix : plus c'est bas, mieux c'est (on divide par un facteur)
        $scorePrix = $prix / 100000; // échelle sur 100k Ar

        // Délai de livraison : plus court est mieux
        $scoreDelai = $delai; // directement, plus c'est petit meilleur

        // Délai de paiement : plus long est mieux (on inverse le signe)
        $scoreDelaiPaiement = -$delaiPaiement; // négatif : plus c'est grand (moins négatif), mieux

        return $scorePrix + $scoreDelai + $scoreDelaiPaiement;
    }
}