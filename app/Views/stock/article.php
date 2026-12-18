<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Stock - ' . $article['libelle']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2><?= esc($article['libelle']) ?> <small>(Ref: <?= esc($article['code']) ?>)</small></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/stock" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
        <a href="/stock/mouvements/<?= $article['id'] ?>" class="btn btn-info">
            <i class="fa fa-exchange"></i> Mouvements
        </a>
    </div>
</div>

<!-- Alertes -->
<?php if ($alertes['en_alerte']): ?>
<div class="alert alert-danger">
    <i class="fa fa-exclamation-triangle"></i> <strong>ALERTE :</strong> Stock disponible (<?= $alertes['stock_actuel'] ?>) sous le seuil mini (<?= $alertes['seuil_alerte'] ?>)
</div>
<?php endif; ?>

<!-- Résumé par magasin -->
<div class="row mb-3">
    <?php foreach($magasins as $magId => $mag): ?>
    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading">
                <?= esc($mag['magasin'] ?? '-') ?>
                <span class="pull-right label label-primary"><?= number_format($mag['quantite'], 0, ' ', ' ') ?></span>
            </div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Disponible</dt>
                    <dd><?= number_format($mag['quantite'], 0, ' ', ' ') ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Détail des lots -->
<div class="panel panel-default">
    <div class="panel-heading">
        Détail par lot
        <span class="pull-right">
            <a href="/stock/article/<?= $article['id'] ?>" class="btn btn-xs btn-default">Actualiser</a>
        </span>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>N° Lot</th>
                        <th>Magasin</th>
                        <th>Statut</th>
                        <th>Quantité</th>
                        <th>Date entrée</th>
                        <th>Motif quarantaine</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lots as $lot): ?>
                    <tr class="<?= $lot['statut'] === 'QUARANTaine' ? 'danger' : ($lot['statut'] === 'RESERVE' ? 'warning' : '') ?>">
                        <td><?= esc($lot['numero_lot']) ?></td>
                        <td><?= esc($lot['magasin_libelle']) ?></td>
                        <td>
                            <?php
                                $badges = [
                                    'DISPONIBLE' => 'label-success',
                                    'QUARANTaine' => 'label-danger',
                                    'RESERVE' => 'label-warning'
                                ];
                                $badge = $badges[$lot['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $lot['statut'] ?></span>
                        </td>
                        <td><strong><?= number_format($lot['quantite'], 0, ' ', ' ') ?></strong></td>
                        <td><?= date('d/m/Y', strtotime($lot['date_entree'])) ?></td>
                        <td><?= esc($lot['motif_quarantaine'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
