<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Tableau de bord - Acheteur']) ?>

<!-- Notifications -->
<?php if (!empty($notifications)): ?>
<div class="alert alert-info">
    <h4><i class="fa fa-bell"></i> Notifications</h4>
    <ul class="list-unstyled mb-0">
        <?php foreach($notifications as $n): ?>
        <li class="media">
            <div class="media-left"><i class="fa <?= $n['icone'] ?> fa-lg text-<?= $n['type'] ?>"></i></div>
            <div class="media-body">
                <strong><?= esc($n['message']) ?></strong>
                <?php if (!empty($n['lien'])): ?>
                <a href="<?= $n['lien'] ?>" class="btn btn-xs btn-<?= $n['type'] ?> pull-right">Voir</a>
                <?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<!-- KPIs -->
<div class="row">
    <?php foreach($kpis as $kpi): ?>
    <?= view('partials/kpi_card', $kpi) ?>
    <?php endforeach; ?>
</div>

<!-- DA en cours -->
<div class="row mt-3">
    <div class="col-md-8">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Demandes d'achat en cours</h3>
                <a href="/demande_achat/mes" class="btn btn-xs btn-default pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <?php if (!empty($daEnCours)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>Référence</th><th>Demandeur</th><th>Département</th><th>Statut</th><th>Date</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($daEnCours, 0, 10) as $da): ?>
                            <tr>
                                <td><?= esc($da['reference'] ?? 'DA-' . $da['id']) ?></td>
                                <td><?= esc(($da['demandeur_prenom'] ?? '') . ' ' . ($da['demandeur_nom'] ?? '')) ?></td>
                                <td><?= esc($da['departement'] ?? '—') ?></td>
                                <td><?= view('partials/badge_statut', ['statut' => $da['statut_libelle'] ?? 'EN_ATTENTE', 'config' => 'achat']) ?></td>
                                <td><?= date('d/m/Y', strtotime($da['created_at'])) ?></td>
                                <td>
                                    <a href="/demande_achat/show/<?= $da['id'] ?>" class="btn btn-xs btn-default"> <i class="fa fa-eye"></i> Ouvrir </a>
                                    <?php if (in_array($da['statut_achat'] ?? '', ['EN_ATTENTE_STOCK', 'A_VERIFIER', 'A_CONFIRMER'])): ?>
                                    <a href="/achats/<?= $da['id'] ?>/stock" class="btn btn-xs btn-primary"><i class="fa fa-warehouse"></i> Stock</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Aucune DA en cours</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Actions rapides</h3>
            </div>
            <div class="panel-body">
                <div class="list-group">
                    <a href="/demande_achat/creer" class="list-group-item"><i class="fa fa-plus"></i> Nouvelle DA</a>
                    <a href="/demande_achat/mes/validation" class="list-group-item"><i class="fa fa-warehouse"></i> Vérifier stock DA</a>
                    <a href="/achats" class="list-group-item"><i class="fa fa-shopping-basket"></i> Service achat (offres/choix)</a>
                    <a href="/bon_commande" class="list-group-item"><i class="fa fa-file-text"></i> Créer BC</a>
                    <a href="/reclamation" class="list-group-item"><i class="fa fa-exclamation-triangle"></i> Réclamations</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Consultations en cours -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Consultations / Choix fournisseur en cours</h3>
                <a href="/achats" class="btn btn-xs btn-default pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Achats pour le détail des consultations et choix fournisseur</p>
            </div>
        </div>
    </div>
</div>

<!-- Export -->
<div class="row mt-3">
    <div class="col-md-12 text-right">
        <a href="/dashboard/export/da" class="btn btn-default"><i class="fa fa-download"></i> Export DA en cours (CSV)</a>
    </div>
</div>

<?= $this->endSection() ?>
