<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?php
$role = session()->get('user')['role'] ?? '';
?>
<div class="app-page-header">
    <div>
        <h1><i class="fa fa-list text-warning"></i> <?= esc($titre ?? 'Besoins') ?></h1>
        <p class="page-subtitle">Expression du besoin en personnel et suivi des validations.</p>
    </div>
    <div>
        <?php if (in_array($role, ['manager', 'dg'], true)): ?>
            <a href="<?= base_url('besoins/creer') ?>" class="btn btn-warning">
                <i class="fa fa-plus"></i> Nouveau besoin
            </a>
        <?php endif; ?>
        <?php if (! empty($nb_file_rh) && in_array($role, ['rh', 'dg'], true)): ?>
            <a href="<?= base_url('besoins/file-rh') ?>" class="btn btn-default">
                File RH (<?= (int) $nb_file_rh ?>)
            </a>
        <?php endif; ?>
        <?php if (! empty($nb_file_dg) && $role === 'dg'): ?>
            <a href="<?= base_url('besoins/file-dg') ?>" class="btn btn-default">
                File DG (<?= (int) $nb_file_dg ?>)
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="app-card">
    <?php if (empty($besoins)): ?>
        <div class="empty-state"><i class="fa fa-inbox"></i>Aucun besoin pour le moment.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Poste</th>
                        <th>Département</th>
                        <th>Demandeur</th>
                        <th>Nb</th>
                        <th>Statut</th>
                        <th>Créé le</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($besoins as $b): ?>
                    <tr>
                        <td><strong>#<?= (int) $b['id'] ?></strong></td>
                        <td>
                            <?= esc($b['poste']) ?>
                            <br><small class="text-muted"><?= esc(ucfirst((string) $b['type_besoin'])) ?></small>
                        </td>
                        <td><?= esc($b['departement']) ?></td>
                        <td><?= esc(($b['demandeur_prenom'] ?? '') . ' ' . ($b['demandeur_nom'] ?? '')) ?></td>
                        <td><?= (int) $b['nombre'] ?></td>
                        <td><span class="badge"><?= esc($b['statut']) ?></span></td>
                        <td><?= tf_datetime($b['date_creation']) ?></td>
                        <td class="text-right">
                            <a href="<?= base_url('besoins/' . (int) $b['id']) ?>" class="btn btn-xs btn-default">
                                <i class="fa fa-eye"></i> Voir
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
