<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Échéancier des factures clients']) ?>

<div class="app-card">
    <?php foreach (($echeancier ?? []) as $periode): ?>
        <h4><?= esc($periode['periode'] ?? '') ?>
            <small class="text-muted">
                <?= (int) ($periode['nb_factures'] ?? 0) ?> facture(s) —
                <?= number_format((float) ($periode['total_ttc'] ?? 0), 2, ',', ' ') ?> Ar
            </small>
        </h4>
        <table class="table table-bordered">
            <thead><tr><th>Facture</th><th>Client</th><th>Échéance</th><th class="text-right">TTC</th><th class="text-right">Reste</th></tr></thead>
            <tbody>
            <?php foreach (($periode['factures'] ?? []) as $f): ?>
                <tr class="<?= ! empty($f['en_retard']) ? 'danger' : '' ?>">
                    <td><?= esc($f['reference'] ?? ('#' . ($f['id'] ?? ''))) ?></td>
                    <td><?= esc($f['client_nom'] ?? '') ?></td>
                    <td><?= esc($f['date_echeance'] ?? '') ?></td>
                    <td class="text-right"><?= number_format((float) ($f['montant_ttc'] ?? 0), 2, ',', ' ') ?></td>
                    <td class="text-right"><?= number_format((float) ($f['reste_a_encaisser'] ?? 0), 2, ',', ' ') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
    <?php if (empty($echeancier)): ?><p class="text-center">Aucune échéance.</p><?php endif; ?>
</div>
<?= $this->endSection() ?>
