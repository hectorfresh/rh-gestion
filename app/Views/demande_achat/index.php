<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Demandes d\'achat']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Mes demandes d'achat</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/demande_achat/creer" class="btn btn-primary">
            <i class="glyphicon glyphicon-plus"></i> Nouvelle demande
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
                <th>Date</th>
                <th>Dépôt</th>
                <th>Montant estimé</th>
                <th>Urgence</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($das as $da): ?>
            <tr class="<?= $da['statut_libelle'] === 'Brouillon' ? 'info' : '' ?>">
                <td>#<?= $da['id'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($da['created_at'])) ?></td>
                <td><?= $da['departement_libelle'] ?></td>
                <td><?= number_format($da['montant_estime'], 0, ' ', ' ') ?> Ar</td>
                <td><?= $da['urgence'] ? 'OUI' : 'NON' ?></td>
                <td>
                    <?php
                    $statuts = ['Brouillon' => 'info', 'SOUMIS' => 'warning', 'APPROUVE' => 'success', 'REJETE' => 'danger'];
                    echo '<span class="label ' . ($statuts[$da['statut_libelle'] ?? ''] ?? 'default') . '">' . ucfirst($da['statut_libelle'] ?? '-') . '</span>';
                    ?>
                </td>
                <td>
                    <a href="/demande_achat/detail/<?= $da['id'] ?>" class="btn btn-xs btn-info">Detail</a>
                    <?php if($da['statut_libelle'] === 'Brouillon'): ?>
                    <?php if($da['utilisateur_id'] == session()->get('id')): ?>
                    <form method="post" action="/demande_achat/<?= $da['id'] ?>/valider" style="display:inline">
    <?= csrf_field() ?><button class="btn btn-xs btn-primary">Valider</button>
</form>
                    <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if(empty($das)): ?>
<div class="alert alert-info text-center">
    Aucune demande d'achat.
</div>
<?php endif; ?>

<?= $this->endSection() ?>
