<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Encaissement #' . $encaissement['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Encaissement #<?= $encaissement['id'] ?></h2>
        <small>Client: <?= esc($encaissement['client']['nom'] ?? '—') ?></small>
    </div>
    <div class="col-md-4 text-right">
        <a href="/encaissement" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
    </div>
</div>

<!-- Résumé -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="panel panel-primary">
            <div class="panel-body text-center">
                <h4>Montant total</h4>
                <h2><?= number_format($encaissement['montant'], 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-body text-center">
                <h4>Affecté</h4>
                <h2 class="text-success"><?= number_format($encaissement['total_affecte'], 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-body text-center">
                <h4>Non affecté</h4>
                <h2 class="text-warning"><?= number_format($encaissement['non_affecte'], 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-<?= $encaissement['mode_paiement'] === 'CHEQUE' ? 'info' : 'default' ?>">
            <div class="panel-body text-center">
                <h4>Mode</h4>
                <h3><?= esc($encaissement['mode_paiement']) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <dl class="dl-horizontal">
            <dt>Date encaissement</dt>
            <dd><?= date('d/m/Y', strtotime($encaissement['date_encaissement'])) ?></dd>
            <dt>Référence</dt>
            <dd><?= esc($encaissement['reference'] ?? '—') ?></dd>
        </dl>
    </div>
</div>

<!-- Affectations -->
<div class="panel panel-default">
    <div class="panel-heading">Répartition sur les factures</div>
    <div class="panel-body">
        <?php if (empty($encaissement['affectations'])): ?>
        <div class="alert alert-info">Aucune affectation pour cet encaissement.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Montant appliqué</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($encaissement['affectations'] as $a): ?>
                    <tr>
                        <td>
                            <a href="/facture_client/show/<?= $a['facture_client_id'] ?>"><?= esc($a['facture_reference']) ?></a>
                        </td>
                        <td><?= date('d/m/Y', strtotime($a['date_facture'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($a['date_echeance'] ?? '')) ?></td>
                        <td class="text-right"><?= number_format($a['montant_ttc'], 2, ',', ' ') ?></td>
                        <td class="text-right text-success"><strong><?= number_format($a['montant_applique'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $regBadges = ['EMITTEE' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'PAYEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                                $badge = $regBadges[$a['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $a['statut'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-right">Total</th>
                        <th class="text-right"><strong><?= number_format($encaissement['total_affecte'], 2, ',', ' ') ?></strong></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
