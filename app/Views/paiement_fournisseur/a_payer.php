<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Factures à payer']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Factures à payer (validées, non soldées)</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/paiement_fournisseur" class="btn btn-default"><i class="fa fa-arrow-left"></i> Paiements</a>
        <a href="/paiement_fournisseur/echeancier" class="btn btn-warning">
            <i class="fa fa-calendar"></i> Échéancier
        </a>
        <a href="/paiement_fournisseur/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouveau paiement
        </a>
    </div>
</div>

<!-- Filtre fournisseur -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Fournisseur</label>
                <select name="fournisseur_id" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <?php foreach($fournisseurs as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= ($filtreFournisseur ?? '') == $f['id'] ? 'selected' : '' ?>>
                        <?= esc($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<!-- Résumé -->
<?php
$totalTTC = 0; $totalPaye = 0; $totalAvoirs = 0; $totalReste = 0; $totalRetard = 0;
foreach($factures as $f) {
    $totalTTC += (float)$f['montant_ttc'];
    $totalPaye += (float)$f['total_paye'];
    $totalAvoirs += (float)$f['total_avoirs'];
    $totalReste += (float)$f['reste_a_payer'];
    if ($f['en_retard']) $totalRetard += (float)$f['reste_a_payer'];
}
?>
<div class="row mb-3">
    <div class="col-md-3">
        <div class="panel panel-primary">
            <div class="panel-body text-center">
                <h3><?= number_format($totalTTC, 2, ',', ' ') ?></h3>
                <small>Total TTC</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-body text-center">
                <h3><?= number_format($totalPaye, 2, ',', ' ') ?></h3>
                <small>Déjà payé</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-body text-center">
                <h3><?= number_format($totalAvoirs, 2, ',', ' ') ?></h3>
                <small>Avoirs</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-danger">
            <div class="panel-body text-center">
                <h3><?= number_format($totalReste, 2, ',', ' ') ?></h3>
                <small>Reste à payer <span class="text-danger">(<?= number_format($totalRetard, 2, ',', ' ') ?> en retard)</span></small>
            </div>
        </div>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableAPayer">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Fournisseur</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Avoirs</th>
                        <th>Payé</th>
                        <th>Reste à payer</th>
                        <th>Statut</th>
                        <th>Retard</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($factures as $f):
                        $enRetard = $f['en_retard'] ?? false;
                        $reste = (float) ($f['reste_a_payer'] ?? 0);
                    ?>
                    <tr class="<?= $enRetard ? 'danger' : '' ?>">
                        <td>
                            <a href="/facture/show/<?= $f['id'] ?>"><?= esc($f['numero_facture']) ?></a>
                        </td>
                        <td><?= esc($f['fournisseur_nom']) ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td class="<?= $enRetard ? 'text-danger' : '' ?>">
                            <?= date('d/m/Y', strtotime($f['date_echeance'])) ?>
                        </td>
                        <td class="text-right"><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['total_avoirs'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['total_paye'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right text-danger"><strong><?= number_format($reste, 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $regBadges = ['À_PAYER' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'SOLDEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                                $badge = $regBadges[$f['statut_reglement']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $f['statut_reglement'] ?></span>
                        </td>
                        <td>
                            <?php if ($enRetard): ?>
                            <span class="label label-danger"><i class="fa fa-exclamation-triangle"></i> EN RETARD</span>
                            <br><small><?= floor((strtotime(date('Y-m-d')) - strtotime($f['date_echeance'])) / 86400) ?> j</small>
                            <?php else: ?>
                            <span class="label label-success"><i class="fa fa-check"></i> OK</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($reste > 0.01): ?>
                            <a href="/paiement_fournisseur/creer?fournisseur_id=<?= $f['fournisseur_id'] ?>" class="btn btn-xs btn-success" title="Payer cette facture">
                                <i class="fa fa-money"></i> Payer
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

<script>
$(document).ready(function() {
    $('#tableAPayer').DataTable({
        order: [[3, 'asc']], // Trier par échéance
        pageLength: 50,
        columnDefs: [
            { targets: [4,5,6,7], className: 'text-right' }
        ]
    });
});
</script>

<?= $this->endSection() ?>
