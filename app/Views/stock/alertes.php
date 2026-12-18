<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Alertes stock']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Articles sous seuil d'alerte</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/stock" class="btn btn-default"><i class="fa fa-arrow-left"></i> État global</a>
    </div>
</div>

<?php if (empty($alertes)): ?>
<div class="alert alert-success">
    <i class="fa fa-check-circle"></i> Aucune alerte stock. Tous les articles sont au-dessus de leur seuil mini.
</div>
<?php else: ?>
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableAlertes">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Article</th>
                        <th>Unité</th>
                        <th>Seuil mini</th>
                        <th>Stock actuel</th>
                        <th>Manquant</th>
                        <th>Criticité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($alertes as $a):
                        $manquant = $a['seuil_alerte'] - $a['stock_disponible'];
                        $criticite = $manquant > $a['seuil_alerte'] * 0.5 ? 'CRITIQUE' : 'ATTENTION';
                    ?>
                    <tr class="<?= $criticite === 'CRITIQUE' ? 'danger' : 'warning' ?>">
                        <td><?= esc($a['reference']) ?></td>
                        <td><?= esc($a['designation']) ?></td>
                        <td><?= esc($a['unite_mesure']) ?></td>
                        <td><?= number_format($a['seuil_alerte'], 0, ' ', ' ') ?></td>
                        <td>
                            <strong class="text-danger"><?= number_format($a['stock_disponible'], 0, ' ', ' ') ?></strong>
                        </td>
                        <td>
                            <span class="label label-danger">-<?= number_format($manquant, 0, ' ', ' ') ?></span>
                        </td>
                        <td>
                            <span class="label label-<?= $criticite === 'CRITIQUE' ? 'danger' : 'warning' ?>">
                                <?= $criticite ?>
                            </span>
                        </td>
                        <td>
                            <a href="/stock/article/<?= $a['id'] ?>" class="btn btn-xs btn-default" title="Détail stock">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <a href="/demande_achat/creer?article_id=<?= $a['id'] ?>" class="btn btn-xs btn-primary" title="Créer DA">
                                <i class="fa fa-plus"></i> Commander
                            </a>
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
    $('#tableAlertes').DataTable({
        order: [[5, 'desc']],
        pageLength: 50
    });
});
</script>

<?= $this->endSection() ?>
