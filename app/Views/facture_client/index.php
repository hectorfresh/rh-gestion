<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Factures clients']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Factures clients</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/facture_client/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouvelle facture
        </a>
        <a href="/facture_client/a_encaisser" class="btn btn-success">
            <i class="fa fa-money"></i> À encaisser
        </a>
        <a href="/facture_client/echeancier" class="btn btn-warning">
            <i class="fa fa-calendar"></i> Échéancier
        </a>
        <a href="/facture_client/retards" class="btn btn-danger">
            <i class="fa fa-exclamation-triangle"></i> Retards
        </a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Client</label>
                <select name="client_id" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <?php foreach($clients as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($filtres['client_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                        <?= esc($c['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="BROUILLON" <?= ($filtres['statut'] ?? '') === 'BROUILLON' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="EMITTEE" <?= ($filtres['statut'] ?? '') === 'EMITTEE' ? 'selected' : '' ?>>Émise</option>
                    <option value="PARTIELLEMENT_PAYEE" <?= ($filtres['statut'] ?? '') === 'PARTIELLEMENT_PAYEE' ? 'selected' : '' ?>>Partiellement payée</option>
                    <option value="PAYEE" <?= ($filtres['statut'] ?? '') === 'PAYEE' ? 'selected' : '' ?>>Payée</option>
                    <option value="EN_RETARD" <?= ($filtres['statut'] ?? '') === 'EN_RETARD' ? 'selected' : '' ?>>En retard</option>
                    <option value="ANNULEE" <?= ($filtres['statut'] ?? '') === 'ANNULEE' ? 'selected' : '' ?>>Annulée</option>
                </select>
            </div>
            <div class="form-group">
                <label>Du</label>
                <input type="date" name="date_debut" class="form-control" value="<?= esc($filtres['date_debut'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Au</label>
                <input type="date" name="date_fin" class="form-control" value="<?= esc($filtres['date_fin'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-default">Filtrer</button>
            <a href="/facture_client" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableFactures">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>Client</th>
                        <th>Commande</th>
                        <th>HT</th>
                        <th>TVA</th>
                        <th>TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($factures as $f): ?>
                    <tr class="<?= $f['statut'] === 'EN_RETARD' ? 'danger' : ($f['statut'] === 'PAYEE' ? 'success' : '') ?>">
                        <td>#<?= $f['id'] ?></td>
                        <td><?= esc($f['reference']) ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td class="<?= $f['statut'] === 'EN_RETARD' ? 'text-danger' : '' ?>">
                            <?= date('d/m/Y', strtotime($f['date_echeance'])) ?>
                        </td>
                        <td><?= esc($f['client_nom'] ?? '—') ?></td>
                        <td>
                            <?php if (!empty($f['commande_reference'])): ?>
                            <a href="/commande_client/show/<?= $f['commande_client_id'] ?>">
                                <?= esc($f['commande_reference']) ?>
                            </a>
                            <?php else: ?>
                            —
                            <?php endif; ?>
                        </td>
                        <td class="text-right"><?= number_format($f['montant_ht'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['montant_tva'], 2, ',', ' ') ?></td>
                        <td class="text-right"><strong><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $badges = ['BROUILLON' => 'label-default', 'EMITTEE' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'PAYEE' => 'label-success', 'EN_RETARD' => 'label-danger', 'ANNULEE' => 'label-default'];
                                $badge = $badges[$f['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $f['statut'] ?></span>
                        </td>
                        <td>
                            <a href="/facture_client/show/<?= $f['id'] ?>" class="btn btn-xs btn-default" title="Voir">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <?php if (in_array($f['statut'], ['EMITTEE', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])): ?>
                            <a href="/encaissement/creer/<?= $f['id'] ?>" class="btn btn-xs btn-success" title="Encaisser">
                                <i class="fa fa-money"></i> Ouvrir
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
    $('#tableFactures').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
