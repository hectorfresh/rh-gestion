<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Fournisseurs']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Liste des fournisseurs</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/fournisseur/creer" class="btn btn-primary">
            <i class="glyphicon glyphicon-plus"></i> Nouveau fournisseur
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
                <th>Nom</th>
                <th>Délai paiement (j)</th>
                <th>Contact</th>
                <th>Email</th>
                <th>Téléphone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($fournisseurs as $f): ?>
            <tr>
                <td><?= $f['id'] ?></td>
                <td><?= esc($f['nom']) ?></td>
                <td><?= $f['delai_paiement_jours'] ?? 30 ?></td>
                <td><?= esc($f['contact']) ?></td>
                <td><?= esc($f['email']) ?></td>
                <td><?= esc($f['telephone']) ?></td>
                <td>
                    <a href="/fournisseur/detail/<?= $f['id'] ?>" class="btn btn-xs btn-info">Detail</a>
                    <?php if(session()->get('role') === 'admin' || session()->get('role') === 'dg'): ?>
                    <a href="/fournisseur/edit/<?= $f['id'] ?>" class="btn btn-xs btn-primary">Modifier</a>
                    <form method="POST" action="/fournisseur/delete/<?= $f['id'] ?>" style="display:inline;"
                          onclick="return confirm('Supprimer ce fournisseur ?')">
                        <button type="submit" class="btn btn-xs btn-danger">Suppr</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if(empty($fournisseurs)): ?>
<div class="alert alert-info text-center">
    Aucun fournisseur enregistré.
</div>
<?php endif; ?>

<?= $this->endSection() ?>
