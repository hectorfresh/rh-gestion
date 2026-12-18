<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<div class="app-page-header">
    <div>
        <h1><i class="fa fa-money text-warning"></i> Situation des encaissements par client</h1>
        <p class="page-subtitle">Montants facturés, encaissés et restant à encaisser par client.</p>
    </div>
    <a href="<?= base_url('encaissement') ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Encaissements</a>
</div>

<div class="app-card">
    <?php if (empty($situations)): ?>
        <div class="empty-state"><i class="fa fa-inbox"></i>Aucune situation à afficher.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th class="text-right">Total TTC facturé</th>
                        <th class="text-right">Total encaissé</th>
                        <th class="text-right">Reste à encaisser</th>
                        <th class="text-right">Dont en retard</th>
                        <th class="text-right">Nb factures</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($situations as $s): ?>
                    <tr>
                        <td><?= esc($s['client_nom'] ?? $s['nom'] ?? '') ?></td>
                        <td class="text-right money"><?= tf_money($s['total_ttc'] ?? 0) ?></td>
                        <td class="text-right money"><?= tf_money($s['total_encaisse'] ?? 0) ?></td>
                        <td class="text-right money"><?= tf_money($s['total_reste'] ?? 0) ?></td>
                        <td class="text-right money <?= ($s['en_retard'] ?? 0) > 0 ? 'text-danger' : '' ?>"><?= tf_money($s['en_retard'] ?? 0) ?></td>
                        <td class="text-right"><?= (int) ($s['total_factures'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
