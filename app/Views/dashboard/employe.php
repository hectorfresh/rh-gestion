<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Mon tableau de bord']) ?>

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

<!-- Mes DA en cours -->
<div class="row mt-3">
    <div class="col-md-8">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Mes demandes d'achat en cours</h3>
                <a href="/demande_achat/mes" class="btn btn-xs btn-default pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <?php if (!empty($mesDA)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>Référence</th><th>Justification</th><th>Statut</th><th>Date</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($mesDA, 0, 10) as $da): ?>
                            <tr>
                                <td><?= esc($da['reference'] ?? 'DA-' . $da['id']) ?></td>
                                <td><?= esc(mb_substr($da['justification'] ?? '', 0, 50)) ?></td>
                                <td><?= view('partials/badge_statut', ['statut' => $da['statut_libelle'] ?? 'EN_ATTENTE', 'config' => 'achat']) ?></td>
                                <td><?= date('d/m/Y', strtotime($da['created_at'])) ?></td>
                                <td>
                                    <a href="/demande_achat/show/<?= $da['id'] ?>" class="btn btn-xs btn-default"> <i class="fa fa-eye"></i> Ouvrir </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Aucune demande en cours</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Mes congés</h3>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Congés > Mes congés</p>
            </div>
        </div>
    </div>
</div>

<!-- Actions rapides -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Actions rapides</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <a href="/demande_achat/creer" class="btn btn-primary btn-block mb-2"><i class="fa fa-plus"></i> Nouvelle DA</a>
                    </div>
                    <div class="col-md-3">
                        <a href="/conges/creer" class="btn btn-info btn-block mb-2"><i class="fa fa-calendar"></i> Demander congé</a>
                    </div>
                    <div class="col-md-3">
                        <a href="/pointages/mes" class="btn btn-default btn-block mb-2"><i class="fa fa-clock-o"></i> Mes pointages</a>
                    </div>
                    <div class="col-md-3">
                        <a href="/besoins/creer" class="btn btn-success btn-block mb-2"><i class="fa fa-list-ol"></i> Nouveau besoin</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
