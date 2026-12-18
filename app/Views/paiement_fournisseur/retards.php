<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Factures en retard']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Factures fournisseurs en retard</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/paiement_fournisseur/echeancier" class="btn btn-default"><i class="fa fa-arrow-left"></i> Échéancier</a>
        <a href="/paiement_fournisseur/a_payer" class="btn btn-info">
            <i class="fa fa-list"></i> Toutes à payer
        </a>
    </div>
</div>

<?php if (empty($factures)): ?>
<div class="alert alert-success">
    <i class="fa fa-check-circle"></i> Aucune facture en retard ! Toutes les échéances sont respectées.
</div>
<?php else: ?>
<!-- Résumé retards -->
<?php
$totalRetard = 0; $nbFactures = count($factures);
foreach($factures as $f) { $totalRetard += (float)($f['reste_a_payer'] ?? 0); }
?>
<div class="row mb-3">
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h3 class="text-danger"><?= $nbFactures ?></h3>
                <small>Factures en retard</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-danger">
            <div class="panel-body text-center">
                <h3><?= number_format($totalRetard, 2, ',', ' ') ?></h3>
                <small>Montant total en retard</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h3>
                    <?php
                    $fournisseursRetard = array_unique(array_column($factures, 'fournisseur_id'));
                    echo count($fournisseursRetard);
                    ?>
                </h3>
                <small>Fournisseurs concernés</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h3>
                    <?php
                    $maxRetard = 0;
                    foreach($factures as $f) {
                        $j = floor((strtotime(date('Y-m-d')) - strtotime($f['date_echeance'])) / 86400);
                        if ($j > $maxRetard) $maxRetard = $j;
                    }
                    echo $maxRetard;
                    ?>
                </h3>
                <small>Retard max (jours)</small>
            </div>
        </div>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableRetards">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Fournisseur</th>
                        <th>Date facture</th>
                        <th>Échéance</th>
                        <th>Jours de retard</th>
                        <th>TTC</th>
                        <th>Avoirs</th>
                        <th>Payé</th>
                        <th>Reste à payer</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($factures as $f):
                        $reste = (float) ($f['reste_a_payer'] ?? 0);
                        $joursRetard = floor((strtotime(date('Y-m-d')) - strtotime($f['date_echeance'])) / 86400);
                    ?>
                    <tr class="danger">
                        <td>
                            <a href="/facture/show/<?= $f['id'] ?>"><?= esc($f['numero_facture']) ?></a>
                        </td>
                        <td><?= esc($f['fournisseur_nom']) ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td class="text-danger"><?= date('d/m/Y', strtotime($f['date_echeance'])) ?></td>
                        <td class="text-danger"><strong><?= $joursRetard ?></strong> jour(s)</td>
                        <td class="text-right"><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['total_avoirs'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['total_paye'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right text-danger"><strong><?= number_format($reste, 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php if ($reste > 0.01): ?>
                            <a href="/paiement_fournisseur/creer?fournisseur_id=<?= $f['fournisseur_id'] ?>" class="btn btn-xs btn-danger" title="Payer d'urgence">
                                <i class="fa fa-bolt"></i> Payer maintenant
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    $('#tableRetards').DataTable({
        order: [[4, 'desc']], // Plus de retard d'abord
        pageLength: 50
    });
});
</script>

<?= $this->endSection() ?>
