<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Gestion des articles']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Liste des articles</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/article/creer" class="btn btn-primary">
            <i class="glyphicon glyphicon-plus"></i> Nouvel article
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
                <th>Code</th>
                <th>Libellé</th>
                <type>Type</th>
                <th>Unité</th>
                <th>Seuil mini</th>
                <th>Prix référence</th>
                <th>Stock dispo</th>
                <th>Stock quarantaine</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($articles as $a): ?>
            <tr>
                <td><?= esc($a['code']) ?></td>
                <td><?= esc($a['libelle']) ?></td>
                <td>
                    <?php
                    $types = ['matiere_premiere' => 'Matière première', 'consommable' => 'Consommable', 'produit_fini' => 'Produit fini'];
                    echo $types[$a['type']] ?? $a['type'];
                    ?>
                </td>
                <td><?= esc($a['unite_mesure']) ?></td>
                <td><?= number_format($a['seuil_alerte'], 0, ' ', ' ') ?></td>
                <td><?= number_format($a['prix_reference'], 0, ' ', ' ') ?> Ar</td>
                <td><?= number_format((float) ($a['stock_disponible'] ?? 0), 0, ' ', ' ') ?></td>
                <td><?= number_format((float) ($a['stock_quarantaine'] ?? 0), 0, ' ', ' ') ?></td>
                <td>
                    <a href="/article/detail/<?= esc($a['code']) ?>" class="btn btn-xs btn-info">Detail</a>
                    <?php if(session()->get('role') === 'admin' || session()->get('role') === 'dg'): ?>
                    <a href="/article/modifier/<?= esc($a['code']) ?>" class="btn btn-xs btn-primary">Modifier</a>
                    <form method="POST" action="/article/supprimer/<?= esc($a['code'] )?>
    <?= csrf_field() ?>" style="display:inline;"
                          onclick="return confirm('Supprimer cet article ?')">
                        <button type="submit" class="btn btn-xs btn-danger">Suppr</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if(empty($articles)): ?>
<div class="alert alert-info text-center">
    Aucun article enregistré.
</div>
<?php endif; ?>

<?= $this->endSection() ?>
