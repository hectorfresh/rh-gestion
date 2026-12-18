<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Tableau de bord - Manager']) ?>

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

<!-- Validations en attente -->
<div class="row mt-3">
    <div class="col-md-8">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">DA de votre équipe en attente de validation (N1)</h3>
                <a href="/demande_achat/mes/validation" class="btn btn-xs btn-primary pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <?php if (!empty($validationsEnAttente)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>Référence</th><th>Demandeur</th><th>Département</th><th>Montant TTC</th><th>Date</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($validationsEnAttente, 0, 10) as $da): ?>
                            <tr>
                                <td><?= esc($da['reference'] ?? 'DA-' . $da['id']) ?></td>
                                <td><?= esc(($da['demandeur_prenom'] ?? '') . ' ' . ($da['demandeur_nom'] ?? '')) ?></td>
                                <td><?= esc($da['departement'] ?? '—') ?></td>
                                <td class="text-right"><?= number_format($da['montant_ttc'] ?? 0, 2, ',', ' ') ?></td>
                                <td><?= date('d/m/Y', strtotime($da['created_at'])) ?></td>
                                <td>
                                    <a href="/demande_achat/show/<?= $da['id'] ?>" class="btn btn-xs btn-default"> <i class="fa fa-eye"></i> Ouvrir </a>
                                    <form method="post" action="/demande_achat/<?= $da['id'] ?>/approuver" style="display:inline">
    <?= csrf_field() ?><button class="btn btn-xs btn-success"> <i class="fa fa-check"></i> Ouvrir </button>
</form>
                                    <form method="post" action="/demande_achat/<?= $da['id'] ?>/rejetter" style="display:inline">
    <?= csrf_field() ?><button class="btn btn-xs btn-danger"> <i class="fa fa-times"></i> Ouvrir </button>
</form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Aucune DA en attente de validation</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Congés équipe à valider</h3>
                <a href="/conges/validation" class="btn btn-xs btn-info pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Congés > Validation</p>
            </div>
        </div>
    </div>
</div>

<!-- Propositions RH -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Propositions RH à valider</h3>
                <a href="/propositions/file-rh" class="btn btn-xs btn-warning pull-right">Voir</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Propositions > File RH</p>
            </div>
        </div>
    </div>
</div>

<!-- Export -->
<div class="row mt-3">
    <div class="col-md-12 text-right">
        <a href="/dashboard/export/da" class="btn btn-default"><i class="fa fa-download"></i> Export DA équipe (CSV)</a>
    </div>
</div>

<?= $this->endSection() ?>
