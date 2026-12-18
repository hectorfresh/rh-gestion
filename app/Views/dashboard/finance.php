<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Tableau de bord - Finance']) ?>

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

<!-- Échéances -->
<div class="row mt-3">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Factures à payer (échéance ≤ J+7)</h3>
                <a href="/paiement_fournisseur/a_payer" class="btn btn-xs btn-primary pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <?php if (!empty($echeances)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>Facture</th><th>Fournisseur</th><th>Échéance</th><th>TTC</th><th>Reste</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($echeances, 0, 5) as $e): ?>
                            <tr class="<?= $e['en_retard'] ?? false ? 'danger' : '' ?>">
                                <td><?= esc($e['numero_facture']) ?></td>
                                <td><?= esc($e['fournisseur_nom'] ?? '—') ?></td>
                                <td class="<?= !empty($e['en_retard']) ? 'text-danger' : '' ?>"><?= date('d/m/Y', strtotime($e['date_echeance'])) ?></td>
                                <td class="text-right"><?= number_format($e['montant_ttc'], 2, ',', ' ') ?></td>
                                <td class="text-right text-danger"><strong><?= number_format($e['reste_a_payer'] ?? 0, 2, ',', ' ') ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Aucune échéance proche</p>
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
                <p class="text-center text-muted">Consultez le contrôle 3-voies pour le détail</p>
            </div>
        </div>
    </div>
</div>

<!-- Budget -->
<div class="row mt-3">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Engagements budgétaires</h3>
                <a href="/admin/budgets" class="btn btn-xs btn-success pull-right">Gérer</a>
            </div>
            <div class="panel-body">
                <div class="progress" style="height: 30px;">
                    <?php
                    $engagements = 0; $budget = 1;
                    foreach($kpis as $k) {
                        if (strpos($k['titre'], 'Engagements') !== false) {
                            $parts = explode(' ', $k['valeur']);
                            $pct = (float)str_replace('%', '', $parts[0]);
                        }
                    }
                    ?>
                    <div class="progress-bar progress-bar-<?= $pct > 90 ? 'danger' : ($pct > 75 ? 'warning' : 'success') ?>"
                         role="progressbar" style="width: <?= $pct ?>%;">
                        <?= $pct ?>% du budget engagé
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Actions rapides</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-6">
                        <a href="/facture?statut_validation=EN_ATTENTE" class="btn btn-primary btn-block mb-2">
                            <i class="fa fa-check-circle"></i> Valider factures (N2)
                        </a>
                        <a href="/facture" class="btn btn-danger btn-block mb-2">
                            <i class="fa fa-ban"></i> Résoudre factures bloquées
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="/paiement_fournisseur/a_payer" class="btn btn-warning btn-block mb-2">
                            <i class="fa fa-money"></i> Payer factures (J+7)
                        </a>
                        <a href="/paiement_fournisseur/avoirs" class="btn btn-info btn-block mb-2">
                            <i class="fa fa-undo"></i> Gérer avoirs
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export -->
<div class="row mt-3">
    <div class="col-md-12 text-right">
        <a href="/dashboard/export/factures" class="btn btn-warning"><i class="fa fa-download"></i> Export Factures à payer (CSV)</a>
    </div>
</div>

<?= $this->endSection() ?>
