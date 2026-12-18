<?php namespace App\Controllers;

use App\Controllers\BaseController;

class DashboardRoleController extends BaseController
{
    protected $userId;
    protected $userRole;
    protected $roleId;

    protected function init()
    {
        $this->userId   = (session()->get('user')['id'] ?? null);
        $this->userRole = mb_strtolower((session()->get('user')['role'] ?? null) ?? '');
        $this->roleId   = session()->get('role_id') ?? 0;
    }

    /**
     * Point d'entrée : redirige vers le dashboard selon le rôle
     */
    public function index()
    {
        $this->init();

        switch ($this->userRole) {
            case 'dg':
                return $this->dashboardDG();
            case 'finance':
                return $this->dashboardFinance();
            case 'acheteur':
                return $this->dashboardAcheteur();
            case 'magasinier':
                return $this->dashboardMagasinier();
            case 'commercial':
                return $this->dashboardCommercial();
            case 'manager':
            case 'chef_hierarchique':
                return $this->dashboardManager();
            case 'employe':
            case 'employee':
            default:
                return $this->dashboardEmploye();
        }
    }

    // =====================================================================
    // DG : Vue globale stratégique
    // =====================================================================
    public function dashboardDG()
    {
        $this->init();

        $kpis = $this->getKpisDG();
        $notifications = $this->getNotifications('dg');

        $data = [
            'titre'        => 'Tableau de bord - Direction Générale',
            'active'       => 'dashboard',
            'kpis'         => $kpis,
            'notifications'=> $notifications,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('dashboard/dg', $data);
    }

    // =====================================================================
    // FINANCE : Comptabilité, trésorerie, facturation
    // =====================================================================
    public function dashboardFinance()
    {
        $this->init();

        $kpis = $this->getKpisFinance();
        $notifications = $this->getNotifications('finance');
        $echeances = $this->getEcheancesFinance();

        $data = [
            'titre'        => 'Tableau de bord - Finance',
            'active'       => 'dashboard',
            'kpis'         => $kpis,
            'notifications'=> $notifications,
            'echeances'    => $echeances,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('dashboard/finance', $data);
    }

    // =====================================================================
    // ACHETEUR : Processus achat, fournisseurs, BC
    // =====================================================================
    public function dashboardAcheteur()
    {
        $this->init();

        $kpis = $this->getKpisAcheteur();
        $notifications = $this->getNotifications('acheteur');
        $daEnCours = $this->getDAEnCours();

        $data = [
            'titre'        => 'Tableau de bord - Acheteur',
            'active'       => 'dashboard',
            'kpis'         => $kpis,
            'notifications'=> $notifications,
            'daEnCours'    => $daEnCours,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('dashboard/acheteur', $data);
    }

    // =====================================================================
    // MAGASINIER : Stock, réceptions, inventaires
    // =====================================================================
    public function dashboardMagasinier()
    {
        $this->init();

        $kpis = $this->getKpisMagasinier();
        $notifications = $this->getNotifications('magasinier');
        $alertesStock = $this->getAlertesStock();

        $data = [
            'titre'        => 'Tableau de bord - Magasinier',
            'active'       => 'dashboard',
            'kpis'         => $kpis,
            'notifications'=> $notifications,
            'alertesStock' => $alertesStock,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('dashboard/magasinier', $data);
    }

    // =====================================================================
    // COMMERCIAL : Ventes, clients, encaissements
    // =====================================================================
    public function dashboardCommercial()
    {
        $this->init();

        $kpis = $this->getKpisCommercial();
        $notifications = $this->getNotifications('commercial');
        $echeances = $this->getEcheancesCommercial();

        $data = [
            'titre'        => 'Tableau de bord - Commercial',
            'active'       => 'dashboard',
            'kpis'         => $kpis,
            'notifications'=> $notifications,
            'echeances'    => $echeances,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('dashboard/commercial', $data);
    }

    // =====================================================================
    // MANAGER : Validation équipe, suivi
    // =====================================================================
    public function dashboardManager()
    {
        $this->init();

        $kpis = $this->getKpisManager();
        $notifications = $this->getNotifications('manager');
        $validationsEnAttente = $this->getValidationsEnAttente();

        $data = [
            'titre'              => 'Tableau de bord - Manager',
            'active'             => 'dashboard',
            'kpis'               => $kpis,
            'notifications'      => $notifications,
            'validationsEnAttente'=> $validationsEnAttente,
            'currentUser'        => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('dashboard/manager', $data);
    }

    // =====================================================================
    // EMPLOYÉ : Ses demandes, congés, pointages
    // =====================================================================
    public function dashboardEmploye()
    {
        $this->init();

        $kpis = $this->getKpisEmploye();
        $notifications = $this->getNotifications('employe');
        $mesDA = $this->getMesDA();

        $data = [
            'titre'        => 'Mon tableau de bord',
            'active'       => 'dashboard',
            'kpis'         => $kpis,
            'notifications'=> $notifications,
            'mesDA'        => $mesDA,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('dashboard/employe', $data);
    }

    // =====================================================================
    // MÉTHODES KPI PAR RÔLE
    // =====================================================================

    private function getKpisDG(): array
    {
        $db = db_connect();

        // DA en cours
        $daEnCours = $db->table('demande_achat')
            ->whereIn('statut_achat', ['BROUILLON', 'EN_ATTENTE', 'APPROUVE_RH', 'APPROUVE_DG'])
            ->countAllResults();

        // Engagements vs Budget
        $engagements = $db->table('engagement_budgetaire')
            ->selectSum('montant_engage', 'total')
            ->get()->getRowArray();
        $budget = $db->table('budget_departement')
            ->selectSum('montant_annuel', 'total')
            ->get()->getRowArray();

        // Factures bloquées
        $facturesBloquees = $db->table('facture_fournisseur')
            ->where('statut_validation', 'BLOQUEE')
            ->countAllResults();

        // Stock sous seuil
        $stockAlerte = $db->table('article a')
            ->select('a.id')
            ->join('mouvement_stock ms', 'ms.produit_id = a.id', 'left')
            ->where('a.actif', 1)
            ->where('a.seuil_mini >', 0)
            ->groupBy('a.id')
            ->having('COALESCE(SUM(CASE WHEN ms.type_mouvement = "Entrée" THEN ms.quantite ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN ms.type_mouvement = "Sortie" THEN ms.quantite ELSE 0 END), 0) <= MIN(a.seuil_mini)')
            ->countAllResults();

        return [
            ['titre' => 'DA en cours', 'valeur' => $daEnCours, 'icone' => 'fa-file-text', 'couleur' => 'primary', 'lien' => '/demande_achat'],
            ['titre' => 'Engagements / Budget', 'valeur' => ($engagements['total'] ?? 0) . ' / ' . ($budget['total'] ?? 0), 'icone' => 'fa-money', 'couleur' => 'success', 'unite' => 'Ar', 'lien' => '/admin/budgets'],
            ['titre' => 'Factures bloquées', 'valeur' => $facturesBloquees, 'icone' => 'fa-exclamation-triangle', 'couleur' => 'danger', 'lien' => '/facture/controle'],
            ['titre' => 'Stocks sous seuil', 'valeur' => $stockAlerte, 'icone' => 'fa-exclamation-circle', 'couleur' => 'warning', 'lien' => '/stock/alertes'],
        ];
    }

    private function getKpisFinance(): array
    {
        $db = db_connect();

        // Factures à valider (N2)
        $aValider = $db->table('facture_fournisseur')
            ->where('statut_validation', 'EN_ATTENTE')
            ->countAllResults();

        // Factures bloquées
        $bloquees = $db->table('facture_fournisseur')
            ->where('statut_validation', 'BLOQUEE')
            ->countAllResults();

        // Factures à payer (échéance <= J+7)
        $aPayer = $db->table('facture_fournisseur f')
            ->where('f.statut_validation', 'VALIDEE')
            ->whereIn('f.statut_reglement', ['À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])
            ->where('f.date_echeance <=', date('Y-m-d', strtotime('+7 days')))
            ->countAllResults();

        // Engagements budgétaires
        $engagements = $db->table('engagement_budgetaire')
            ->selectSum('montant_engage', 'total')
            ->get()->getRowArray();

        // Budget restant
        $budget = $db->table('budget_departement')
            ->selectSum('montant_annuel', 'total')
            ->get()->getRowArray();

        return [
            ['titre' => 'Factures à valider (N2)', 'valeur' => $aValider, 'icone' => 'fa-check-circle', 'couleur' => 'primary', 'lien' => '/facture?statut_validation=EN_ATTENTE'],
            ['titre' => 'Factures bloquées', 'valeur' => $bloquees, 'icone' => 'fa-ban', 'couleur' => 'danger', 'lien' => '/facture/controle'],
            ['titre' => 'À payer (J+7)', 'valeur' => $aPayer, 'icone' => 'fa-money', 'couleur' => 'warning', 'lien' => '/paiement_fournisseur/a_payer'],
            ['titre' => 'Engagements / Budget', 'valeur' => number_format(($engagements['total'] ?? 0) / max(1, ($budget['total'] ?? 1)) * 100, 1) . '%', 'icone' => 'fa-percent', 'couleur' => 'info', 'lien' => '/admin/budgets'],
        ];
    }

    private function getKpisAcheteur(): array
    {
        $db = db_connect();

        // DA en attente stock
        $daAttenteStock = $db->table('demande_achat')
            ->where('statut_achat', 'EN_ATTENTE_STOCK')
            ->countAllResults();

        // DA à vérifier/confirmer
        $daAVerifier = $db->table('demande_achat')
            ->whereIn('statut_id', [9, 10, 11])
            ->countAllResults();

        // Consultations en cours
        $consultations = $db->table('consultation')
            ->whereIn('statut', ['EN_ATTENTE', 'EN_COURS'])
            ->countAllResults();

        // Choix fournisseur en attente DG
        $choixAttente = $db->table('choix_fournisseur')
            ->where('statut', 'EN_ATTENTE')
            ->countAllResults();

        return [
            ['titre' => 'DA en attente stock', 'valeur' => $daAttenteStock, 'icone' => 'fa-warehouse', 'couleur' => 'info', 'lien' => '/demande_achat/mes/validation'],
            ['titre' => 'DA à vérifier/confirmer', 'valeur' => $daAVerifier, 'icone' => 'fa-search', 'couleur' => 'warning', 'lien' => '/demande_achat/mes'],
            ['titre' => 'Consultations en cours', 'valeur' => $consultations, 'icone' => 'fa-comments', 'couleur' => 'primary', 'lien' => '/achats'],
            ['titre' => 'Choix fournisseur en attente DG', 'valeur' => $choixAttente, 'icone' => 'fa-gavel', 'couleur' => 'danger', 'lien' => '/approuval/etapes'],
        ];
    }

    private function getKpisMagasinier(): array
    {
        $db = db_connect();

        // Réceptions à contrôler
        $receptionsControle = $db->table('reception')
            ->where('statut', 'EN_COURS')
            ->countAllResults();

        // Réclamations ouvertes
        $reclamations = $db->table('reclamation')
            ->whereIn('statut', ['OUVERTE', 'EN_COURS'])
            ->countAllResults();

        // Retours en cours
        $retours = $db->table('retour_fournisseur')
            ->where('statut', 'EN_COURS')
            ->countAllResults();

        // Inventaires en cours
        $inventaires = $db->table('inventaire')
            ->where('statut', 'EN_COURS')
            ->countAllResults();

        return [
            ['titre' => 'Réceptions à contrôler', 'valeur' => $receptionsControle, 'icone' => 'fa-clipboard-check', 'couleur' => 'primary', 'lien' => '/bon_reception'],
            ['titre' => 'Réclamations ouvertes', 'valeur' => $reclamations, 'icone' => 'fa-exclamation-triangle', 'couleur' => 'danger', 'lien' => '/reclamation'],
            ['titre' => 'Retours fournisseur en cours', 'valeur' => $retours, 'icone' => 'fa-undo', 'couleur' => 'warning', 'lien' => '/retour'],
            ['titre' => 'Inventaires en cours', 'valeur' => $inventaires, 'icone' => 'fa-clipboard-list', 'couleur' => 'info', 'lien' => '/inventaire'],
        ];
    }

    private function getKpisCommercial(): array
    {
        $db = db_connect();

        // Devis envoyés en attente réponse
        $devisAttente = $db->table('devis')
            ->where('statut', 'ENVOYE')
            ->countAllResults();

        // Commandes en préparation
        $commandesPrepa = $db->table('commande_client')
            ->whereIn('statut', ['VALIDEE', 'EN_PREPARATION'])
            ->countAllResults();

        // Factures à encaisser (échéance <= J+7)
        $aEncaisser = $db->table('facture_client f')
            ->whereIn('f.statut', ['EMITTEE', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])
            ->where('f.date_echeance <=', date('Y-m-d', strtotime('+7 days')))
            ->countAllResults();

        // Factures en retard
        $retard = $db->table('facture_client')
            ->where('statut', 'EN_RETARD')
            ->countAllResults();

        return [
            ['titre' => 'Devis en attente', 'valeur' => $devisAttente, 'icone' => 'fa-file-text', 'couleur' => 'info', 'lien' => '/devis?statut=ENVOYE'],
            ['titre' => 'Commandes en prépa', 'valeur' => $commandesPrepa, 'icone' => 'fa-cog', 'couleur' => 'primary', 'lien' => '/commande_client?statut=EN_PREPARATION'],
            ['titre' => 'À encaisser (J+7)', 'valeur' => $aEncaisser, 'icone' => 'fa-money', 'couleur' => 'warning', 'lien' => '/facture_client/a_encaisser'],
            ['titre' => 'Factures en retard', 'valeur' => $retard, 'icone' => 'fa-exclamation-triangle', 'couleur' => 'danger', 'lien' => '/facture_client/retards'],
        ];
    }

    private function getKpisManager(): array
    {
        $db = db_connect();

        // DA en attente validation N1 (son équipe)
        $equipeIds = array_column($db->table('utilisateur')->where('manager_id', $this->userId)->get()->getResultArray(), 'id');
        $equipeIds[] = $this->userId;

        $daEnAttente = 0;
        if (!empty($equipeIds)) {
            $daEnAttente = $db->table('demande_achat')
                ->whereIn('utilisateur_id', $equipeIds)
                ->whereIn('statut_id', [3, 4, 5]) // en attente de validation N1/N2/N3
                ->countAllResults();
        }

        // Congés en attente validation
        $congesAttente = $db->table('demande_conge dc')
            ->join('statut_conge sc', 'sc.id = dc.statut_id')
            ->where('sc.libelle', 'En attente')
            ->countAllResults();

        // Propositions à valider
        $propositions = $db->table('proposition_embauche')
            ->where('statut', 'envoyee')
            ->countAllResults();

        return [
            ['titre' => 'DA équipe à valider', 'valeur' => $daEnAttente, 'icone' => 'fa-check', 'couleur' => 'primary', 'lien' => '/demande_achat/mes/validation'],
            ['titre' => 'Congés équipe à valider', 'valeur' => $congesAttente, 'icone' => 'fa-calendar', 'couleur' => 'info', 'lien' => '/conges/validation'],
            ['titre' => 'Propositions RH à valider', 'valeur' => $propositions, 'icone' => 'fa-handshake', 'couleur' => 'warning', 'lien' => '/propositions/file-rh'],
        ];
    }

    private function getKpisEmploye(): array
    {
        $db = db_connect();

        // Mes DA en cours
        $mesDA = $db->table('demande_achat')
            ->where('utilisateur_id', $this->userId)
            ->whereNotIn('statut_id', [6, 7]) // ni rejetée ni annulée
            ->countAllResults();

        // Mes congés en attente
        $mesConges = $db->table('demande_conge dc')
            ->join('salarie sa', 'sa.id = dc.salarie_id')
            ->join('statut_conge sc', 'sc.id = dc.statut_id')
            ->where('sa.utilisateur_id', $this->userId)
            ->where('sc.libelle', 'En attente')
            ->countAllResults();

        // Soldes congés
        $droits = $db->table('solde_conge sc')
            ->join('salarie sa', 'sa.id = sc.salarie_id')
            ->where('sa.utilisateur_id', $this->userId)
            ->where('sc.annee', date('Y'))
            ->get()->getResultArray();

        return [
            ['titre' => 'Mes DA en cours', 'valeur' => $mesDA, 'icone' => 'fa-file-text', 'couleur' => 'primary', 'lien' => '/demande_achat/mes'],
            ['titre' => 'Mes congés en attente', 'valeur' => $mesConges, 'icone' => 'fa-calendar', 'couleur' => 'info', 'lien' => '/conges/mes'],
        ];
    }

    // =====================================================================
    // NOTIFICATIONS & AUTRES DONNÉES
    // =====================================================================

    private function getNotifications(string $role): array
    {
        $db = db_connect();
        $notifs = [];

        // Notifications génériques selon rôle
        switch ($role) {
            case 'finance':
                $aValider = $db->table('facture_fournisseur')->where('statut_validation', 'EN_ATTENTE')->countAllResults();
                if ($aValider) $notifs[] = ['type' => 'primary', 'message' => "$aValider facture(s) en attente de validation (N2)", 'lien' => '/facture?statut_validation=EN_ATTENTE', 'icone' => 'fa-check-circle'];
                $bloquees = $db->table('facture_fournisseur')->where('statut_validation', 'BLOQUEE')->countAllResults();
                if ($bloquees) $notifs[] = ['type' => 'danger', 'message' => "$bloquees facture(s) bloquée(s) (rapprochement 3-voies)", 'lien' => '/facture/controle', 'icone' => 'fa-ban'];
                break;

            case 'acheteur':
                $daAttente = $db->table('demande_achat')->where('statut_achat', 'EN_ATTENTE_STOCK')->countAllResults();
                if ($daAttente) $notifs[] = ['type' => 'info', 'message' => "$daAttente DA en attente de vérification stock", 'lien' => '/demande_achat/mes/validation', 'icone' => 'fa-warehouse'];
                $choix = $db->table('choix_fournisseur')->where('statut', 'EN_ATTENTE')->countAllResults();
                if ($choix) $notifs[] = ['type' => 'warning', 'message' => "$choix choix fournisseur en attente DG", 'lien' => '/approuval/etapes', 'icone' => 'fa-gavel'];
                break;

            case 'magasinier':
                $rec = $db->table('reception')->whereIn('statut', ['CONFORME', 'PBM', 'RECU_PARTIAL'])->countAllResults();
                if ($rec) $notifs[] = ['type' => 'primary', 'message' => "$rec réception(s) à contrôler", 'lien' => '/bon_reception', 'icone' => 'fa-truck'];
                $recs = $db->table('reclamation')->whereIn('statut', ['OUVERTE', 'EN_COURS'])->countAllResults();
                if ($recs) $notifs[] = ['type' => 'danger', 'message' => "$recs réclamation(s) ouverte(s)", 'lien' => '/reclamation', 'icone' => 'fa-exclamation-triangle'];
                break;

            case 'commercial':
                $devis = $db->table('devis')->where('statut', 'ENVOYE')->countAllResults();
                if ($devis) $notifs[] = ['type' => 'info', 'message' => "$devis devis en attente de réponse client", 'lien' => '/devis?statut=ENVOYE', 'icone' => 'fa-file-text'];
                $retard = $db->table('facture_client')->where('statut', 'EN_RETARD')->countAllResults();
                if ($retard) $notifs[] = ['type' => 'danger', 'message' => "$retard facture(s) client en retard", 'lien' => '/facture_client/retards', 'icone' => 'fa-exclamation-triangle'];
                break;

            case 'manager':
            case 'chef_hierarchique':
                $equipeIds = array_column($db->table('utilisateur')->where('manager_id', $this->userId)->get()->getResultArray(), 'id');
                $equipeIds[] = $this->userId;
                if (!empty($equipeIds)) {
                    $da = $db->table('demande_achat')->whereIn('utilisateur_id', $equipeIds)->whereIn('statut_id', [3, 4, 5])->countAllResults();
                    if ($da) $notifs[] = ['type' => 'primary', 'message' => "$da DA de votre équipe en attente de validation", 'lien' => '/demande_achat/mes/validation', 'icone' => 'fa-check'];
                }
                break;
        }

        return $notifs;
    }

    private function getEcheancesFinance(): array
    {
        return $this->getEcheancesGenerique('paiement_fournisseur');
    }

    private function getEcheancesCommercial(): array
    {
        return $this->getEcheancesGenerique('facture_client');
    }

    private function getEcheancesGenerique(string $type): array
    {
        $db = db_connect();
        $table = $type === 'paiement_fournisseur' ? 'facture_fournisseur' : 'facture_client';
        $dateField = $type === 'paiement_fournisseur' ? 'date_echeance' : 'date_echeance';

        $tiersTable = $type === 'paiement_fournisseur' ? 'fournisseur fo' : 'client fo';
        $tiersFk    = $type === 'paiement_fournisseur' ? 'f.fournisseur_id' : 'f.client_id';

        return $db->table($table . ' f')
            ->select('f.*, fo.nom AS fournisseur_nom')
            ->join($tiersTable, "fo.id = $tiersFk", 'left')
            ->whereIn($type === 'paiement_fournisseur' ? 'f.statut_reglement' : 'f.statut', ['À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])
            ->where('f.date_echeance <=', date('Y-m-d', strtotime('+7 days')))
            ->orderBy('f.date_echeance', 'ASC')
            ->limit(10)
            ->get()->getResultArray();
    }

    private function getAlertesStock(): array
    {
        $db = db_connect();
        return $db->table('article a')
            ->select('a.id, a.code, a.libelle, a.seuil_mini,
                COALESCE(SUM(CASE WHEN ms.type_mouvement = "Entrée" THEN ms.quantite ELSE 0 END), 0)
                - COALESCE(SUM(CASE WHEN ms.type_mouvement = "Sortie" THEN ms.quantite ELSE 0 END), 0) AS stock_actuel')
            ->join('mouvement_stock ms', 'ms.produit_id = a.id', 'left')
            ->where('a.actif', 1)
            ->where('a.seuil_mini >', 0)
            ->groupBy('a.id')
            ->having('stock_actuel <= MIN(a.seuil_mini)')
            ->orderBy('stock_actuel', 'ASC')
            ->limit(10)
            ->get()->getResultArray();
    }

    private function getDAEnCours(): array
    {
        $db = db_connect();
        return $db->table('demande_achat da')
            ->select('da.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, d.libelle AS departement')
            ->join('utilisateur u', 'u.id = da.utilisateur_id')
            ->join('departement d', 'd.id = da.departement_id', 'left')
            ->whereNotIn('da.statut_id', [6, 7])
            ->orderBy('da.created_at', 'DESC')
            ->limit(10)
            ->get()->getResultArray();
    }

    private function getValidationsEnAttente(): array
    {
        $db = db_connect();
        $equipeIds = array_column($db->table('utilisateur')->where('manager_id', $this->userId)->get()->getResultArray(), 'id');
        $equipeIds[] = $this->userId;

        $validations = [];
        if (!empty($equipeIds)) {
            $validations = $db->table('demande_achat da')
                ->select('da.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom')
                ->join('utilisateur u', 'u.id = da.utilisateur_id')
                ->whereIn('da.utilisateur_id', $equipeIds)
                ->whereIn('da.statut_id', [3, 4, 5])
                ->orderBy('da.created_at', 'ASC')
                ->get()->getResultArray();
        }
        return $validations;
    }

    private function getMesDA(): array
    {
        $db = db_connect();
        return $db->table('demande_achat da')
            ->select('da.*, d.libelle AS departement')
            ->join('departement d', 'd.id = da.departement_id', 'left')
            ->where('da.utilisateur_id', $this->userId)
            ->whereNotIn('da.statut_id', [6, 7])
            ->orderBy('da.created_at', 'DESC')
            ->limit(10)
            ->get()->getResultArray();
    }

    // =====================================================================
    // EXPORT CSV
    // =====================================================================

    public function exportCsv($type)
    {
        $this->init();

        switch ($type) {
            case 'da':
                $donnees = $this->getDAEnCours();
                $filename = 'da_en_cours_' . date('Ymd') . '.csv';
                break;
            case 'factures':
                $donnees = $this->getEcheancesFinance();
                $filename = 'factures_a_payer_' . date('Ymd') . '.csv';
                break;
            case 'stock':
                $donnees = $this->getAlertesStock();
                $filename = 'stock_alerte_' . date('Ymd') . '.csv';
                break;
            case 'encaissements':
                $donnees = $this->getEcheancesCommercial();
                $filename = 'factures_a_encaisser_' . date('Ymd') . '.csv';
                break;
            default:
                return $this->respond(['status' => 'error', 'message' => 'Type export invalide'], 422);
        }

        $this->genererCsv($donnees, $filename);
    }

    private function genererCsv(array $donnees, string $filename): void
    {
        if (empty($donnees)) {
            throw new \RuntimeException('Aucune donnée à exporter');
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        // BOM UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // En-têtes
        fputcsv($output, array_keys($donnees[0]), ';');

        // Données
        foreach ($donnees as $row) {
            fputcsv($output, $row, ';');
        }

        fclose($output);
        exit;
    }
}