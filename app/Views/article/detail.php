<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<div class="app-page-header">
    <div>
        <h1><i class="fa fa-cube text-warning"></i> <?= esc($article['libelle'] ?? '') ?></h1>
        <p class="page-subtitle">Code : <?= esc($article['code'] ?? '') ?></p>
    </div>
    <a href="<?= base_url('article') ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="app-card">
            <h4>Stock disponible</h4>
            <h2 class="text-success"><?= (int) ($stock_disponible ?? 0) ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="app-card">
            <h4>En quarantaine</h4>
            <h2 class="text-warning"><?= (int) ($stock_quarantaine ?? 0) ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="app-card">
            <h4>Seuil mini</h4>
            <h2><?= (int) ($article['seuil_mini'] ?? 0) ?></h2>
        </div>
    </div>
</div>

<div class="app-card">
    <h4>Stock par magasin</h4>
    <table class="table table-bordered">
        <thead><tr><th>Magasin</th><th class="text-right">Quantité</th></tr></thead>
        <tbody>
        <?php foreach (($stock_par_magasin ?? []) as $ligne): ?>
            <tr>
                <td><?= esc($ligne['magasin'] ?? '-') ?></td>
                <td class="text-right"><?= (int) ($ligne['quantite'] ?? 0) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($stock_par_magasin)): ?>
            <tr><td colspan="2" class="text-center">Aucun stock.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
