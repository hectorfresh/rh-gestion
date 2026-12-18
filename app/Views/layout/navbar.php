<?php
// app/Views/layout/navbar.php
// Barre latérale de navigation : les liens affichés dépendent du rôle connecté.

$user        = session()->get('user');
$roleLibelle = mb_strtolower((string) ($user['role'] ?? ''));
$roleId      = (int) ($user['role_id'] ?? 0);

// Rôle courant par libellé (les ids diffèrent d'une base à l'autre)
$estDg        = $roleLibelle === 'dg';
$estRh        = $roleLibelle === 'rh';
$estManager   = $roleLibelle === 'manager';
$estEmploye   = in_array($roleLibelle, ['employe', 'employee'], true);
$estAcheteur  = $roleLibelle === 'acheteur';
$estMagasinier= $roleLibelle === 'magasinier';
$estFinance   = $roleLibelle === 'finance';
$estCommercial= $roleLibelle === 'commercial';
$estCandidat  = $roleLibelle === 'candidat';

// URL courante (pour surligner le lien actif)
$courant = '/' . trim(uri_string(), '/');

// Construction des groupes de menus : [titre => [ [libellé, url, icône], ... ] ]
$groupes = [];

if (! $user) {
    // Visiteur non connecté
    $groupes['Accès'] = [
        ['libelle' => 'Offres d\'emploi', 'url' => '/annonces', 'icone' => 'fa-bullhorn'],
        ['libelle' => 'Connexion',        'url' => '/login',    'icone' => 'fa-sign-in'],
    ];
} else {
    $groupes['Général'] = [
        ['libelle' => 'Tableau de bord', 'url' => '/dashboard', 'icone' => 'fa-tachometer'],
    ];

    if ($estCandidat) {
        $groupes['Mon espace'] = [
            ['libelle' => 'Offres d\'emploi',  'url' => '/annonces',        'icone' => 'fa-bullhorn'],
            ['libelle' => 'Mes candidatures', 'url' => '/candidatures/mes','icone' => 'fa-file-text-o'],
            ['libelle' => 'Mes entretiens',   'url' => '/entretiens/mes',   'icone' => 'fa-calendar'],
        ];
    }

    // ----- Module RH -----
    if ($estDg || $estRh || $estManager || $estEmploye) {
        $rh = [];
        if ($estDg || $estRh || $estManager) $rh[] = ['libelle' => 'Salariés',        'url' => '/salaries',        'icone' => 'fa-users'];
        if ($estDg || $estRh)               $rh[] = ['libelle' => 'Contrats',         'url' => '/contrats',        'icone' => 'fa-file-text-o'];
        $rh[] = ['libelle' => 'Congés',            'url' => '/conges/mes',      'icone' => 'fa-plane'];
        if ($estDg || $estRh || $estManager) $rh[] = ['libelle' => 'Validation congés', 'url' => '/conges/validation', 'icone' => 'fa-check-square'];
        $rh[] = ['libelle' => 'Pointages',         'url' => '/pointages/mes',  'icone' => 'fa-clock-o'];
        if ($estDg || $estRh || $estManager) $rh[] = ['libelle' => 'Feuille de temps', 'url' => '/pointages/feuille', 'icone' => 'fa-table'];
        if ($estDg || $estRh || $estManager) $rh[] = ['libelle' => 'Anomalies pointage', 'url' => '/pointages/anomalies', 'icone' => 'fa-exclamation-triangle'];
        if ($estDg || $estRh)               $rh[] = ['libelle' => 'Dossiers',        'url' => '/dossiers',        'icone' => 'fa-folder-open'];
        if ($estDg || $estRh || $estManager) $rh[] = ['libelle' => 'Besoins',        'url' => '/besoins',         'icone' => 'fa-list-ol'];
        if ($estDg || $estRh)               $rh[] = ['libelle' => 'Annonces',        'url' => '/admin/annonces',  'icone' => 'fa-bullhorn'];
        if ($estDg || $estRh)               $rh[] = ['libelle' => 'Candidatures',    'url' => '/candidatures',    'icone' => 'fa-id-card'];
        if ($estDg || $estRh)               $rh[] = ['libelle' => 'Entretiens',      'url' => '/entretiens',      'icone' => 'fa-comments'];
        if ($estDg || $estRh)               $rh[] = ['libelle' => 'Propositions',    'url' => '/propositions',    'icone' => 'fa-handshake-o'];
        $groupes['Ressources humaines'] = $rh;
    }

    // ----- Module Achats -----
    if ($estDg || $estRh || $estAcheteur || $estMagasinier || $estFinance || $estManager) {
        $achats = [
            ['libelle' => 'Demandes d\'achat',   'url' => '/demande_achat',      'icone' => 'fa-shopping-basket'],
            ['libelle' => 'Service achat',       'url' => '/achats',             'icone' => 'fa-check-square-o'],
            ['libelle' => 'Proformas',           'url' => '/proforma',           'icone' => 'file-alt'],
            ['libelle' => 'Bons de commande',    'url' => '/bon_commande',       'icone' => 'fa-clipboard'],
            ['libelle' => 'Réceptions',          'url' => '/bon_reception',      'icone' => 'fa-truck'],
            ['libelle' => 'Réclamations',        'url' => '/reclamation',        'icone' => 'fa-exclamation-triangle'],
            ['libelle' => 'Retours fournisseur','url' => '/retour',             'icone' => 'fa-undo'],
            ['libelle' => 'Fournisseurs',        'url' => '/fournisseur',        'icone' => 'fa-handshake-o'],
            ['libelle' => 'Articles',            'url' => '/article',            'icone' => 'fa-cubes'],
        ];
        $groupes['Achats'] = $achats;
    }

    // ----- Module Stock -----
    if ($estDg || $estRh || $estMagasinier || $estAcheteur || $estManager) {
        $groupes['Stock'] = [
            ['libelle' => 'État des stocks', 'url' => '/stock',         'icone' => 'fa-warehouse'],
            ['libelle' => 'Alertes',         'url' => '/stock/alertes', 'icone' => 'fa-exclamation-triangle'],
            ['libelle' => 'Inventaires',     'url' => '/inventaire',    'icone' => 'fa-clipboard-list'],
        ];
    }

    // ----- Module Finance -----
    if ($estDg || $estRh || $estFinance) {
        $groupes['Finance'] = [
            ['libelle' => 'Factures fournisseurs', 'url' => '/facture',                     'icone' => 'fa-money'],
            ['libelle' => 'Paiements',             'url' => '/paiement_fournisseur',       'icone' => 'fa-credit-card'],
            ['libelle' => 'Factures à payer',      'url' => '/paiement_fournisseur/a_payer','icone' => 'fa-list-alt'],
            ['libelle' => 'Échéancier',            'url' => '/paiement_fournisseur/echeancier', 'icone' => 'fa-calendar'],
        ];
    }

    // ----- Module Ventes -----
    if ($estDg || $estRh || $estCommercial) {
        $groupes['Ventes'] = [
            ['libelle' => 'Clients',          'url' => '/client',          'icone' => 'fa-users'],
            ['libelle' => 'Devis',            'url' => '/devis',           'icone' => 'fa-file-text'],
            ['libelle' => 'Commandes',        'url' => '/commande_client', 'icone' => 'fa-shopping-cart'],
            ['libelle' => 'Livraisons',       'url' => '/livraison_client','icone' => 'fa-truck'],
            ['libelle' => 'Factures clients','url' => '/facture_client',  'icone' => 'fa-file-text-o'],
            ['libelle' => 'Encaissements',    'url' => '/encaissement',    'icone' => 'fa-money'],
        ];
    }

    // ----- Administration / paramétrage / audit -----
    if ($estDg || $estRh) {
        $groupes['Administration'] = [
            ['libelle' => 'Budgets',       'url' => '/admin/budgets',     'icone' => 'fa-money'],
            ['libelle' => 'Types de congé','url' => '/admin/types-conge','icone' => 'fa-tags'],
            ['libelle' => 'Journal d\'audit', 'url' => '/audit',         'icone' => 'fa-history'],
        ];
    }
}
?>
<!-- Barre latérale (sidebar) -->
<aside class="app-sidebar">
    <div class="app-sidebar-brand">
        <span class="app-logo-square">TF</span>
        <div>
            <strong>TalentFlow</strong>
            <small>SIRH</small>
        </div>
    </div>

    <?php foreach ($groupes as $titre => $liens): ?>
        <div class="app-menu-group">
            <span class="app-menu-group-title"><?= esc($titre) ?></span>
            <ul class="app-menu-list">
                <?php foreach ($liens as $lien): ?>
                    <?php $actif = $courant === $lien['url']; ?>
                    <li class="<?= $actif ? 'active' : '' ?>">
                        <a href="<?= site_url($lien['url']) ?>">
                            <i class="fa <?= esc($lien['icone']) ?>"></i>
                            <span><?= esc($lien['libelle']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>

    <div class="app-sidebar-footer">
        <?php if ($user): ?>
            <a href="<?= site_url('logout') ?>"><i class="fa fa-sign-out"></i> Déconnexion</a>
        <?php else: ?>
            <a href="<?= site_url('login') ?>"><i class="fa fa-sign-in"></i> Connexion</a>
        <?php endif; ?>
    </div>
</aside>
