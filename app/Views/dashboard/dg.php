<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Tableau de bord - Direction Générale']) ?>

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

<!-- Graphiques / Tableaux -->
<div class="row mt-3">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Achats en cours</h3>
                <a href="/demande_achat" class="btn btn-xs btn-default pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <?php if (!empty($daEnCours)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>Référence</th><th>Demandeur</th><th>Département</th><th>Statut</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($daEnCours, 0, 5) as $da): ?>
                            <tr>
                                <td><?= esc($da['reference'] ?? 'DA-' . $da['id']) ?></td>
                                <td><?= esc(($da['demandeur_prenom'] ?? '') . ' ' . ($da['demandeur_nom'] ?? '')) ?></td>
                                <td><?= esc($da['departement'] ?? '—') ?></td>
                                <td><?= view('partials/badge_statut', ['statut' => $da['statut_libelle'] ?? 'EN_ATTENTE', 'config' => 'achat']) ?></td>
                                <td><?= date('d/m/Y', strtotime($da['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Aucun achat en cours</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Factures bloquées (rapprochement 3-voies)</h3>
                <a href="/facture" class="btn btn-xs btn-danger pull-right">Résoudre</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Factures pour le détail</p>
            </div>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Stocks sous seuil d'alerte</h3>
                <a href="/stock/alertes" class="btn btn-xs btn-warning pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Stock pour le détail</p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Engagements budgétaires vs Budget</h3>
                <a href="/admin/budgets" class="btn btn-xs btn-success pull-right">Gérer</a>
            </div>
            <div class="panel-body">
                <div class="progress" style="height: 30px;">
                    <?php
                    $engagements = 0; $budget = 1;
                    foreach($kpis as $k) {
                        if (strpos($k['titre'], 'Engagements') !== false) {
                            $parts = explode('/', str_replace([' Ar', ' ', ','], '', (string) $k['valeur']));
                            if (count($parts) >= 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                                $engagements = (float) $parts[0];
                                $budget = (float) $parts[1];
                            }
                        }
                    }
                    $pct = $budget > 0 ? min(100, round($engagements / $budget * 100)) : 0;
                    ?>
                    <div class="progress-bar progress-bar-<?= $pct > 90 ? 'danger' : ($pct > 75 ? 'warning' : 'success') ?>"
                         role="progressbar" style="width: <?= $pct ?>%;">
                        <?= $pct ?>% (<?= number_format($engagements, 0, ',', ' ') ?> / <?= number_format($budget, 0, ',', ' ') ?> Ar)
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export -->
<div class="row mt-3">
    <div class="col-md-12 text-right">
        <a href="/dashboard/export/da" class="btn btn-default"><i class="fa fa-download"></i> Export DA en cours (CSV)</a>
        <a href="/dashboard/export/factures" class="btn btn-warning"><i class="fa fa-download"></i> Export Factures à payer (CSV)</a>
        <a href="/dashboard/export/stock" class="btn btn-danger"><i class="fa fa-download"></i> Export Stock alerte (CSV)</a>
    </div>
</div>

<?= $this->endSection() ?>
