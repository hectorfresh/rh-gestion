<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Factures clients en retard']) ?>

<div class="app-card">
    <table class="table table-bordered table-striped">
        <thead><tr><th>#</th><th>Client</th><th>Référence</th><th>Échéance</th><th class="text-right">Reste à encaisser</th></tr></thead>
        <tbody>
        <?php foreach (($factures ?? []) as $f): ?>
            <tr class="danger">
                <td><?= (int) ($f['id'] ?? 0) ?></td>
                <td><?= esc($f['client_nom'] ?? '') ?></td>
                <td><?= esc($f['reference'] ?? '') ?></td>
                <td><?= esc($f['date_echeance'] ?? '') ?></td>
                <td class="text-right"><?= number_format((float) ($f['reste_a_encaisser'] ?? 0), 2, ',', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($factures)): ?><tr><td colspan="5" class="text-center">Aucun retard.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
