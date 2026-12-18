<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Tableau de bord - Magasinier']) ?>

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

<!-- Alertes Stock -->
<div class="row mt-3">
    <div class="col-md-8">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Produits sous seuil d'alerte</h3>
                <a href="/stock/alertes" class="btn btn-xs btn-warning pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <?php if (!empty($alertesStock)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>Code</th><th>Article</th><th>Seuil</th><th>Stock actuel</th><th>Manquant</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($alertesStock, 0, 10) as $a): ?>
                            <tr class="danger">
                                <td><?= esc($a['code']) ?></td>
                                <td><?= esc($a['libelle']) ?></td>
                                <td><?= number_format((float) ($a['seuil_alerte'] ?? 0), 0, ' ', ' ') ?></td>
                                <td class="text-danger"><strong><?= number_format((float) ($a['stock_actuel'] ?? 0), 0, ' ', ' ') ?></strong></td>
                                <td class="text-danger"><strong><?= number_format((float) ($a['seuil_alerte'] ?? 0) - (float) ($a['stock_actuel'] ?? 0), 0, ' ', ' ') ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Tous les stocks sont au-dessus des seuils</p>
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
                    <a href="/bon_reception" class="list-group-item"><i class="fa fa-truck"></i> Réceptions à contrôler</a>
                    <a href="/bon_reception" class="list-group-item"><i class="fa fa-plus"></i> Nouvelle réception</a>
                    <a href="/reclamation" class="list-group-item"><i class="fa fa-exclamation-triangle"></i> Réclamations</a>
                    <a href="/retour" class="list-group-item"><i class="fa fa-undo"></i> Retours fournisseur</a>
                    <a href="/inventaire/creer" class="list-group-item"><i class="fa fa-clipboard-list"></i> Nouvel inventaire</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Réceptions à contrôler -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Réceptions à contrôler</h3>
                <a href="/bon_reception" class="btn btn-xs btn-primary pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Réceptions pour le détail</p>
            </div>
        </div>
    </div>
</div>

<!-- Export -->
<div class="row mt-3">
    <div class="col-md-12 text-right">
        <a href="/dashboard/export/stock" class="btn btn-danger"><i class="fa fa-download"></i> Export Stock alerte (CSV)</a>
    </div>
</div>

<?= $this->endSection() ?>
