<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Réceptions']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Liste des réceptions</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/bon_commande" class="btn btn-primary">
            <i class="glyphicon glyphicon-plus"></i> Nouveau BC
        </a>
    </div>
</div>

<?php if(session()->getFlashdata('success')): ?>
<div class="alert alert-success">
    <?= session()->getFlashdata('success') ?>
</div>
<?php endif; ?>

<?php if(session()->getFlashdata('error')): ?>
<div class="alert alert-danger">
    <?= session()->getFlashdata('error') ?>
</div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-bordered table-striped table-hover">
        <thead>
            <tr>
                <th>ID</th>
                <th>Date réception</th>
                <th>BC</th>
                <th>Réceptionnaire</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($receptions as $r): ?>
            <tr class="<?= $r['statut'] === 'PBM' ? 'warning' : ($r['statut'] === 'RECU_PARTIAL' ? 'info' : '') ?>">
                <td>#<?= $r['id'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($r['date_reception'])) ?></td>
                <td>
                    <a href="/bon_commande/show/<?= $r['bon_commande_id'] ?>">
                        <?= esc($r['bc_reference']) ?>
                    </a>
                </td>
                <td><?= esc($r['receptionnaire_prenom'] . ' ' . $r['receptionnaire_nom']) ?></td>
                <td>
                    <?php if($r['statut'] === 'CONFORME'): ?>
                        <span class="label label-success">CONFORME</span>
                    <?php elseif($r['statut'] === 'PBM'): ?>
                        <span class="label label-danger">PBM - Retour</span>
                    <?php elseif($r['statut'] === 'RECU_PARTIAL'): ?>
                        <span class="label label-warning">PARTIEL</span>
                    <?php else: ?>
                        <span class="label label-default"><?= esc($r['statut']) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="/bon_reception/show/<?= $r['id'] ?>" class="btn btn-xs btn-info">
                        <i class="glyphicon glyphicon-eye-open"></i> Voir
                    </a>
                    <?php if($r['statut'] === 'PBM'): ?>
                    <a href="/bon_reception/bon_retour/<?= $r['id'] ?>" class="btn btn-xs btn-danger">
                        <i class="glyphicon glyphicon-share"></i> Bon retour
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if(empty($receptions)): ?>
<div class="alert alert-info text-center">
    Aucune réception enregistrée.
</div>
<?php endif; ?>

<?= $this->endSection() ?>
