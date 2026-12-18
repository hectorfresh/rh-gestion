<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Situation par fournisseur']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Situation financière par fournisseur</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/paiement" class="btn btn-default"><i class="fa fa-arrow-left"></i> Paiements</a>
        <a href="/paiement/a_payer" class="btn btn-info">
            <i class="fa fa-list"></i> Factures à payer
        </a>
    </div>
</div>

<?php if (empty($situations)): ?>
<div class="alert alert-info">Aucun fournisseur avec factures validées.</div>
<?php else: ?>
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableSituation">
                <thead>
                    <tr>
                        <th>Fournisseur</th>
                        <th>Nb factures</th>
                        <th>Total TTC</th>
                        <th>Total payé</th>
                        <th>Total avoirs</th>
                        <th>Total dû</th>
                        <th>En retard</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($situations as $s):
                        $enRetard = ($s['en_retard'] ?? 0) > 0;
                    ?>
                    <tr class="<?= $enRetard ? 'danger' : '' ?>">
                        <td>
                            <strong><?= esc($s['fournisseur_nom']) ?></strong>
                        </td>
                        <td class="text-center"><?= $s['total_factures'] ?? 0 ?></td>
                        <td class="text-right"><?= number_format(($s['total_ttc'] ?? 0), 2, ',', ' ') ?></td>
                        <td class="text-right text-success"><?= number_format(($s['total_paye'] ?? 0), 2, ',', ' ') ?></td>
                        <td class="text-right text-warning"><?= number_format(($s['total_avoirs'] ?? 0), 2, ',', ' ') ?></td>
                        <td class="text-right text-danger"><strong><?= number_format(($s['total_dû'] ?? 0), 2, ',', ' ') ?></strong></td>
                        <td class="text-right">
                            <?php if ($enRetard): ?>
                            <span class="label label-danger"><?= number_format(($s['en_retard'] ?? 0), 2, ',', ' ') ?></span>
                            <?php else: ?>
                            <span class="label label-success">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/paiement/a_payer?fournisseur_id=<?= $s['fournisseur_id'] ?>" class="btn btn-xs btn-info" title="Factures à payer">
                                <i class="fa fa-list"></i> Ouvrir
                            </a>
                            <a href="/paiement/creer?fournisseur_id=<?= $s['fournisseur_id'] ?>" class="btn btn-xs btn-success" title="Nouveau paiement">
                                <i class="fa fa-plus"></i> Ouvrir
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Graphique résumé (optionnel) -->
<div class="row mt-3">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Top 5 fournisseurs par montant dû</div>
            <div class="panel-body">
                <canvas id="chartTopFournisseurs" height="300"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Répartition dû / payé / avoirs</div>
            <div class="panel-body">
                <canvas id="chartRepartition" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    $('#tableSituation').DataTable({
        order: [[5, 'desc']], // Total dû décroissant
        pageLength: 25,
        columnDefs: [
            { targets: [2,3,4,5], className: 'text-right' }
        ]
    });

    // Top 5 fournisseurs
    var top5 = <?= json_encode(array_slice(array_map(function($s) { return ['nom' => $s['fournisseur_nom'], 'du' => ($s['total_dû'] ?? 0)]; }, $situations), 0, 5)) ?>;
    new Chart(document.getElementById('chartTopFournisseurs'), {
        type: 'horizontalBar',
        data: {
            labels: top5.map(function(s) { return s.nom; }),
            datasets: [{
                label: 'Montant dû',
                data: top5.map(function(s) { return s.du; }),
                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                borderColor: 'rgba(220, 53, 69, 1)',
                borderWidth: 1
            }]
        },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false }
    });

    // Répartition globale
    var totalDu = 0, totalPaye = 0, totalAvoirs = 0;
    <?php foreach($situations as $s): ?>
    totalDu += <?= ($s['total_dû'] ?? 0) ?>;
    totalPaye += <?= ($s['total_paye'] ?? 0) ?>;
    totalAvoirs += <?= ($s['total_avoirs'] ?? 0) ?>;
    <?php endforeach; ?>
    new Chart(document.getElementById('chartRepartition'), {
        type: 'doughnut',
        data: {
            labels: ['Payé', 'Avoirs', 'Dû (reste)'],
            datasets: [{
                data: [totalPaye, totalAvoirs, totalDu],
                backgroundColor: ['#28a745', '#ffc107', '#dc3545']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
<?php endif; ?>

<?= $this->endSection() ?>
