<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'État approbation']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>État d'approbation - Demande #<?= $demandeId ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/proforma/<?= $demandeId ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
    </div>
</div>

<?php if(empty($etapes)): ?>
<div class="alert alert-info">
    Aucune étape d'approbation enregistrée pour cette demande.
</div>
<?php else: ?>
<div class="panel panel-default">
    <div class="panel-heading">Historique des décisions</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Étape</th>
                        <th>Décision</th>
                        <th>Approbateur</th>
                        <th>Date</th>
                        <th>Commentaire</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($etapes as $e): ?>
                    <tr>
                        <td><?= ucfirst($e['etape']) ?></td>
                        <td>
                            <?php if($e['decision'] === 'accepte'): ?>
                                <span class="label label-success">Approuvé</span>
                            <?php elseif($e['decision'] === 'refuse'): ?>
                                <span class="label label-danger">Rejeté</span>
                            <?php else: ?>
                                <span class="label label-warning">En attente</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($e['valideur_id']): ?>
                                <?php
                                $u = model('App\Models/UtilisateurModel')->find($e['valideur_id']);
                                echo $u ? esc($u['prenom'] . ' ' . $u['nom']) : 'N/A';
                                ?>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $e['date_decision'] ? date('d/m/Y H:i', strtotime($e['date_decision'])) : '—' ?></td>
                        <td><?= esc($e['commentaire'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
