<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Paiement #' . $paiement['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Paiement #<?= $paiement['id'] ?></h2>
        <small>Fournisseur: <?= esc($paiement['fournisseur']['nom'] ?? '—') ?></small>
    </div>
    <div class="col-md-4 text-right">
        <a href="/paiement" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
    </div>
</div>

<!-- Résumé -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="panel panel-primary">
            <div class="panel-body text-center">
                <h4>Montant total</h4>
                <h2><?= number_format($paiement['montant'], 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-body text-center">
                <h4>Affecté</h4>
                <h2 class="text-success"><?= number_format($paiement['montant_affecte'] ?? 0, 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-body text-center">
                <h4>Non affecté</h4>
                <h2 class="text-warning"><?= number_format(($paiement['montant_non_affecte'] ?? 0) ?? 0, 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-<?= $paiement['mode_paiement'] === 'CHEQUE' ? 'info' : 'default' ?>">
            <div class="panel-body text-center">
                <h4>Mode</h4>
                <h3><?= esc($paiement['mode_paiement']) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <dl class="dl-horizontal">
            <dt>Date paiement</dt>
            <dd><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></dd>
            <dt>Référence</dt>
            <dd><?= esc($paiement['reference']) ?></dd>
            <dt>Enregistré par</dt>
            <dd><?= esc(($paiement['user_prenom'] ?? '') . ' ' . ($paiement['user_nom'] ?? '')) ?></dd>
            <dt>Date création</dt>
            <dd><?= date('d/m/Y H:i', strtotime($paiement['created_at'])) ?></dd>
        </dl>
    </div>
</div>

<!-- Affectations -->
<div class="panel panel-default">
    <div class="panel-heading">
        Répartition sur les factures
        <?php if (($paiement['montant_non_affecte'] ?? 0) > 0.01): ?>
        <a href="/paiement/affecter/<?= $paiement['id'] ?>" class="btn btn-xs btn-info pull-right">
            <i class="fa fa-plus"></i> Affecter le reste
        </a>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <?php if (empty($paiement['affectations'])): ?>
        <div class="alert alert-info">Aucune affectation pour ce paiement.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Avoirs</th>
                        <th>Montant appliqué</th>
                        <th>Statut règlement</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($paiement['affectations'] as $a): ?>
                    <tr>
                        <td>
                            <a href="/facture/show/<?= $a['facture_fournisseur_id'] ?>"><?= esc($a['numero_facture']) ?></a>
                        </td>
                        <td><?= date('d/m/Y', strtotime($a['date_facture'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($a['date_echeance'] ?? '')) ?></td>
                        <td class="text-right"><?= number_format($a['montant_ttc'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($a['avoirs'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right text-success"><strong><?= number_format($a['montant_applique'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $regBadges = ['À_PAYER' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'SOLDEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                                $badge = $regBadges[$a['statut_reglement']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $a['statut_reglement'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-right">Total affecté</th>
                        <th class="text-right"><strong><?= number_format($paiement['montant_affecte'] ?? 0, 2, ',', ' ') ?></strong></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
