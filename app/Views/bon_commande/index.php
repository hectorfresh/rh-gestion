<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Bons de commande']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Bons de commande</h2>
    </div>
    <div class="col-md-6 text-right">
        <!-- Les BC sont créés automatiquement après approbation DA -->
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
                <th>Référence</th>
                <th>DA</th>
                <th>Fournisseur</th>
                <th>Date création</th>
                <th>HT</th>
                <th>TTC</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($bcList as $bc): ?>
            <tr class="<?= $bc['statut'] === 'CLOTURE' ? 'success' : ($bc['statut'] === 'RECU_PARTIAL' ? 'info' : ($bc['statut'] === 'VALIDE' ? '' : 'warning')) ?>">
                <td>#<?= $bc['id'] ?></td>
                <td><?= esc($bc['reference']) ?></td>
                <td><a href="/proforma/<?= $bc['demande_achat_id'] ?>">DA #<?= $bc['demande_achat_id'] ?></a></td>
                <td><?= esc($bc['fournisseur_nom']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($bc['date_creation'])) ?></td>
                <td><?= number_format($bc['montant_ht'], 0, ' ', ' ') ?> Ar</td>
                <td><strong><?= number_format($bc['montant_ttc'], 0, ' ', ' ') ?> Ar</strong></td>
                <td>
                    <?php if($bc['statut'] === 'VALIDE'): ?>
                        <span class="label label-success">Validé</span>
                    <?php elseif($bc['statut'] === 'RECU_PARTIAL'): ?>
                        <span class="label label-info">Reçu partiel</span>
                    <?php elseif($bc['statut'] === 'CLOTURE'): ?>
                        <span class="label label-default">Clôturé</span>
                    <?php else: ?>
                        <span class="label label-warning"><?= esc($bc['statut']) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="/bon_commande/show/<?= $bc['id'] ?>" class="btn btn-xs btn-info">
                        <i class="glyphicon glyphicon-eye-open"></i> Voir
                    </a>
                    <a href="/bon_commande/pdf/<?= $bc['id'] ?>" class="btn btn-xs btn-primary">
                        <i class="glyphicon glyphicon-print"></i> PDF
                    </a>
                    <?php if($bc['statut'] === 'VALIDE'): ?>
                    <a href="/bon_commande/creer_reception/<?= $bc['id'] ?>" class="btn btn-xs btn-success">
                        <i class="glyphicon glyphicon-plus"></i> Réception
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if(empty($bcList)): ?>
<div class="alert alert-info text-center">
    Aucun bon de commande. Les BC sont créés automatiquement après approbation d'une DA.
</div>
<?php endif; ?>

<?= $this->endSection() ?>
