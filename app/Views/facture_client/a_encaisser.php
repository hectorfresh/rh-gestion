<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Factures à encaisser']) ?>

<div class="app-card">
    <form method="get" action="<?= base_url('facture_client/a_encaisser') ?>" class="form-inline" style="margin-bottom:15px;">
        <select name="client_id" class="form-control">
            <option value="">Tous les clients</option>
            <?php foreach (($clients ?? []) as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= esc($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-default">Filtrer</button>
    </form>

    <table class="table table-bordered table-striped">
        <thead><tr><th>#</th><th>Client</th><th>Référence</th><th>Date</th><th class="text-right">TTC</th><th class="text-right">Encaissé</th><th class="text-right">Reste</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach (($factures ?? []) as $f): ?>
            <tr>
                <td><?= (int) $f['id'] ?></td>
                <td><?= esc($f['client_nom'] ?? '') ?></td>
                <td><?= esc($f['reference'] ?? '') ?></td>
                <td><?= esc($f['date_facture'] ?? '') ?></td>
                <td class="text-right"><?= number_format((float) ($f['montant_ttc'] ?? 0), 2, ',', ' ') ?></td>
                <td class="text-right"><?= number_format((float) ($f['encaisse'] ?? 0), 2, ',', ' ') ?></td>
                <td class="text-right"><strong><?= number_format((float) ($f['reste_a_encaisser'] ?? 0), 2, ',', ' ') ?></strong></td>
                <td><?= esc($f['statut'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($factures)): ?><tr><td colspan="8" class="text-center">Aucune facture à encaisser.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
