<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'BC #' . $bc['id']]) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Bon de commande #<?= $bc['id'] ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/bon_commande" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
        <a href="/bon_commande/pdf/<?= $bc['id'] ?>" class="btn btn-primary">
            <i class="glyphicon glyphicon-print"></i> PDF
        </a>
        <?php if($bc['statut'] === 'VALIDE'): ?>
        <a href="/bon_commande/creer_reception/<?= $bc['id'] ?>" class="btn btn-success">
            <i class="glyphicon glyphicon-plus"></i> Nouvelle réception
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Référence</dt>
                    <dd><?= esc($bc['reference']) ?></dd>
                    <dt>Date création</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($bc['date_creation'])) ?></dd>
                    <dt>Fournisseur</dt>
                    <dd><?= esc($bc['fournisseur_nom']) ?></dd>
                    <dt>Adresse</dt>
                    <dd><?= esc($bc['fournisseur_adresse']) ?></dd>
                    <dt>Contact</dt>
                    <dd><?= esc($bc['fournisseur_contact']) ?></dd>
                    <dt>Demandeur</dt>
                    <dd><?= esc($bc['demandeur_prenom'] . ' ' . $bc['demandeur_nom']) ?></dd>
                    <dt>Département</dt>
                    <dd><?= esc($bc['departement_libelle']) ?></dd>
                    <dt>Montant HT</dt>
                    <dd><?= number_format($bc['montant_ht'], 0, ' ', ' ') ?> Ar</dd>
                    <dt>TVA 20%</dt>
                    <dd><?= number_format($bc['montant_tva'], 0, ' ', ' ') ?> Ar</dd>
                    <dt>Montant TTC</dt>
                    <dd><strong><?= number_format($bc['montant_ttc'], 0, ' ', ' ') ?> Ar</strong></dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php if($bc['statut'] === 'VALIDE'): ?>
                            <span class="label label-success">Validé</span>
                        <?php elseif($bc['statut'] === 'RECU_PARTIAL'): ?>
                            <span class="label label-info">Reçu partiel</span>
                        <?php elseif($bc['statut'] === 'CLOTURE'): ?>
                            <span class="label label-default">Clôturé</span>
                        <?php else: ?>
                            <span class="label label-warning"><?= esc($bc['statut']) ?></span>
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Lignes du bon de commande</div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Référence</th>
                                <th>Qté</th>
                                <th>Prix unitaire</th>
                                <th>Total ligne</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($bc['lignes'] as $l): ?>
                            <tr>
                                <td><?= esc($l['designation']) ?></td>
                                <td><?= esc($l['reference']) ?></td>
                                <td><?= number_format($l['quantite_commandee'], 0, ' ', ' ') ?></td>
                                <td><?= number_format($l['prix_unitaire'], 2) ?> Ar</td>
                                <td><?= number_format($l['total_ligne'], 2) ?> Ar</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Réceptions associées -->
<?php
$receptions = model('App\Models\BonReceptionModel')
    ->where('bon_commande_id', $bc['id'])
    ->orderBy('date_reception', 'DESC')
    ->findAll();
?>
<?php if(!empty($receptions)): ?>
<div class="panel panel-default mt-3">
    <div class="panel-heading">Réceptions associées</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($receptions as $r): ?>
                    <tr class="<?= $r['statut'] === 'PBM' ? 'danger' : ($r['statut'] === 'RECU_PARTIAL' ? 'warning' : '') ?>">
                        <td>#<?= $r['id'] ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($r['date_reception'])) ?></td>
                        <td>
                            <?php if($r['statut'] === 'CONFORME'): ?>
                                <span class="label label-success">CONFORME</span>
                            <?php elseif($r['statut'] === 'PBM'): ?>
                                <span class="label label-danger">PBM</span>
                            <?php elseif($r['statut'] === 'RECU_PARTIAL'): ?>
                                <span class="label label-warning">PARTIEL</span>
                            <?php else: ?>
                                <span class="label label-default"><?= esc($r['statut']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/bon_reception/show/<?= $r['id'] ?>" class="btn btn-xs btn-info">Voir</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Factures associées -->
<?php
$factures = model('App\Models\FactureModel')
    ->where('bon_commande_id', $bc['id'])
    ->orderBy('date_facture', 'DESC')
    ->findAll();
?>
<?php if(!empty($factures)): ?>
<div class="panel panel-default mt-3">
    <div class="panel-heading">Factures associées</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>N° Facture</th>
                        <th>Date</th>
                        <th>Montant TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($factures as $f): ?>
                    <tr class="<?= ($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '') === 'BLOQUEE' ? 'danger' : (($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '') === 'PARTIELLEMENT_PAYEE' ? 'warning' : (($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '') === 'PAYEE' ? 'success' : '')) ?>">
                        <td>#<?= $f['id'] ?></td>
                        <td><?= esc($f['numero_facture']) ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td><?= number_format($f['montant_ttc'], 0, ' ', ' ') ?> Ar</td>
                        <td>
                            <?php if(($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '') === 'A_PAYER'): ?>
                                <span class="label label-info">À payer</span>
                            <?php elseif(($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '') === 'PARTIELLEMENT_PAYEE'): ?>
                                <span class="label label-warning">Partiellement payée</span>
                            <?php elseif(($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '') === 'PAYEE'): ?>
                                <span class="label label-success">Payée</span>
                            <?php elseif(($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '') === 'BLOQUEE'): ?>
                                <span class="label label-danger">Bloquée</span>
                            <?php else: ?>
                                <span class="label label-default"><?= esc(($f['statut'] ?? $f['statut_reglement'] ?? $f['statut_validation'] ?? '')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/facture/show/<?= $f['id'] ?>" class="btn btn-xs btn-info">Voir</a>
                            <a href="/facture/controle/<?= $f['id'] ?>" class="btn btn-xs btn-primary">3-Way</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
