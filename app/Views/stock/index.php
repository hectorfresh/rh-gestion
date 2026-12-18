<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'État des stocks']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>État global des stocks</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/stock/alertes" class="btn btn-warning">
            <i class="fa fa-exclamation-triangle"></i> Voir les alertes
        </a>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableStockGlobal">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Article</th>
                        <th>Unité</th>
                        <th>Seuil</th>
                        <th class="text-center">Disponible</th>
                        <th class="text-center">Quarantaine</th>
                        <th class="text-center">Réservé</th>
                        <th class="text-center">Total</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($stockGlobal as $s): ?>
                    <tr class="<?= $s['en_alerte'] ? 'danger' : '' ?>">
                        <td><?= esc($s['code']) ?></td>
                        <td><?= esc($s['libelle']) ?></td>
                        <td><?= esc($s['unite_mesure']) ?></td>
                        <td><?= number_format($s['seuil_alerte'], 0, ' ', ' ') ?></td>
                        <td class="text-center">
                            <strong><?= number_format($s['stock_disponible'], 0, ' ', ' ') ?></strong>
                        </td>
                        <td class="text-center">
                            <span class="label label-warning"><?= number_format($s['stock_quarantaine'], 0, ' ', ' ') ?></span>
                        </td>
                        <td class="text-center">
                            <span class="label label-info"><?= number_format($s['stock_reserve'], 0, ' ', ' ') ?></span>
                        </td>
                        <td class="text-center">
                            <strong><?= number_format($s['stock_total'], 0, ' ', ' ') ?></strong>
                        </td>
                        <td>
                            <?php if ($s['en_alerte']): ?>
                            <span class="label label-danger"><i class="fa fa-exclamation"></i> SOUS SEUIL</span>
                            <?php elseif ($s['stock_disponible'] === 0): ?>
                            <span class="label label-warning"><i class="fa fa-ban"></i> Rupture</span>
                            <?php else: ?>
                            <span class="label label-success"><i class="fa fa-check"></i> OK</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/stock/article/<?= $s['article_id'] ?>" class="btn btn-xs btn-default" title="Détail">
                                <i class="fa fa-eye"></i> Détail
                            </a>
                            <a href="/stock/mouvements/<?= $s['article_id'] ?>" class="btn btn-xs btn-info" title="Mouvements">
                                <i class="fa fa-exchange"></i> Ouvrir
                            </a>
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
    $('#tableStockGlobal').DataTable({
        order: [[7, 'desc']],
        pageLength: 50,
        columnDefs: [
            { targets: [4,5,6,7], className: 'text-right' }
        ]
    });
});
</script>

<?= $this->endSection() ?>
