<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Circuit d\'approbation']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Circuit d'approbation - Demande #<?= $demandeId ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/proforma/<?= $demandeId ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
    </div>
</div>

<?php if(!empty($prochain)): ?>
<div class="alert alert-info">
    <strong>Prochaine étape :</strong> <?= $prochain['role'] ?? 'Non défini' ?><br>
    <strong>Montant :</strong> <?= number_format($prochain['montant'] ?? 0, 0, ' ', ' ') ?> Ar<br>
    <strong>Seuil :</strong> <?= number_format($prochain['seuil'] ?? 0, 0, ' ', ' ') ?> Ar
</div>

<div class="panel panel-default">
    <div class="panel-heading">Détail du circuit</div>
    <div class="panel-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Niveau</th>
                    <th>Rôle</th>
                    <th>Seuil max</th>
                    <th>Cumulatif</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php if(!empty($prochain['etapes'])): ?>
                    <?php foreach($prochain['etapes'] as $etape): ?>
                    <tr>
                        <td>N<?= $etape['level'] ?? 1 ?></td>
                        <td><?= $etape['role_approver'] ?? 'inconnu' ?></td>
                        <td><?= number_format($etape['montant_max'] ?? 0, 0, ' ', ' ') ?> Ar</td>
                        <td><?= $etape['cumulatif'] ? 'Oui' : 'Non' ?></td>
                        <td>
                            <?php if($etape['est_actuelle']): ?>
                                <span class="label label-info">En cours</span>
                            <?php else: ?>
                                <span class="label label-default">En attente</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="alert alert-warning">
    Aucune étape d'approbation trouvée pour cette demande.
</div>
<?php endif; ?>

<?= $this->endSection() ?>
