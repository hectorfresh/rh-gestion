<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Factures fournisseurs']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Factures fournisseurs</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/facture/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouvelle facture
        </a>
        <a href="/facture/avoir" class="btn btn-info">
            <i class="fa fa-undo"></i> Avoir fournisseur
        </a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Fournisseur</label>
                <select name="fournisseur_id" class="form-control">
                    <option value="">Tous</option>
                    <?php foreach($fournisseurs as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= ($filtres['fournisseur_id'] ?? '') == $f['id'] ? 'selected' : '' ?>>
                        <?= esc($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Validation</label>
                <select name="statut_validation" class="form-control">
                    <option value="">Tous</option>
                    <option value="EN_ATTENTE" <?= ($filtres['statut_validation'] ?? '') === 'EN_ATTENTE' ? 'selected' : '' ?>>En attente</option>
                    <option value="VALIDEE" <?= ($filtres['statut_validation'] ?? '') === 'VALIDEE' ? 'selected' : '' ?>>Validée</option>
                    <option value="BLOQUEE" <?= ($filtres['statut_validation'] ?? '') === 'BLOQUEE' ? 'selected' : '' ?>>Bloquée</option>
                    <option value="REFUSEE" <?= ($filtres['statut_validation'] ?? '') === 'REFUSEE' ? 'selected' : '' ?>>Rejetée</option>
                </select>
            </div>
            <div class="form-group">
                <label>Règlement</label>
                <select name="statut_reglement" class="form-control">
                    <option value="">Tous</option>
                    <option value="À_PAYER" <?= ($filtres['statut_reglement'] ?? '') === 'À_PAYER' ? 'selected' : '' ?>>À payer</option>
                    <option value="PARTIELLEMENT_PAYEE" <?= ($filtres['statut_reglement'] ?? '') === 'PARTIELLEMENT_PAYEE' ? 'selected' : '' ?>>Partiellement payée</option>
                    <option value="SOLDEE" <?= ($filtres['statut_reglement'] ?? '') === 'SOLDEE' ? 'selected' : '' ?>>Soldée</option>
                    <option value="EN_RETARD" <?= ($filtres['statut_reglement'] ?? '') === 'EN_RETARD' ? 'selected' : '' ?>>En retard</option>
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
            <div class="form-group">
                <label>N° facture</label>
                <input type="text" name="numero_facture" class="form-control" value="<?= esc($filtres['numero_facture'] ?? '') ?>" placeholder="Recherche...">
            </div>
            <button type="submit" class="btn btn-default">Filtrer</button>
            <a href="/facture" class="btn btn-link">Réinitialiser</a>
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
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>Fournisseur</th>
                        <th>N° facture</th>
                        <th>BC</th>
                        <th>HT</th>
                        <th>TVA</th>
                        <th>TTC</th>
                        <th>Validation</th>
                        <th>Règlement</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($factures as $f): ?>
                    <tr class="<?= $f['statut_validation'] === 'BLOQUEE' ? 'warning' : ($f['statut_reglement'] === 'EN_RETARD' ? 'danger' : '') ?>">
                        <td>#<?= $f['id'] ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_echeance'])) ?></td>
                        <td><?= esc($f['fournisseur_nom']) ?></td>
                        <td><?= esc($f['numero_facture']) ?></td>
                        <td>
                            <?php if (!empty($f['bc_reference'])): ?>
                            <a href="/bon_commande/show/<?= $f['bon_commande_id'] ?>"><?= esc($f['bc_reference']) ?></a>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right"><?= number_format($f['montant_ht'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['montant_tva'], 2, ',', ' ') ?></td>
                        <td class="text-right"><strong><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $badges = ['EN_ATTENTE' => 'label-primary', 'VALIDEE' => 'label-success', 'BLOQUEE' => 'label-warning', 'REFUSEE' => 'label-danger'];
                                $badge = $badges[$f['statut_validation']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $f['statut_validation'] ?></span>
                        </td>
                        <td>
                            <?php
                                $regBadges = ['À_PAYER' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'SOLDEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                                $badge = $regBadges[$f['statut_reglement']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $f['statut_reglement'] ?></span>
                        </td>
                        <td>
                            <a href="/facture/show/<?= $f['id'] ?>" class="btn btn-xs btn-default" title="Détail">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <?php if (!empty($f['bon_commande_id'])): ?>
                            <a href="/facture/controle/<?= $f['id'] ?>" class="btn btn-xs btn-info" title="Contrôle 3-voies">
                                <i class="fa fa-balance-scale"></i> Ouvrir
                            </a>
                            <?php endif; ?>
                            <?php if ($f['statut_validation'] === 'VALIDEE' && in_array($f['statut_reglement'], ['À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])): ?>
                            <a href="/facture/paiement/<?= $f['id'] ?>" class="btn btn-xs btn-success" title="Payer">
                                <i class="fa fa-money"></i> Ouvrir
                            </a>
                            <?php endif; ?>
                            <?php if ($f['statut_validation'] === 'BLOQUEE' && in_array($currentUser['role'] ?? '', ['finance', 'dg'])): ?>
                            <a href="/facture/show/<?= $f['id'] ?>" class="btn btn-xs btn-warning" title="Débloquer">
                                <i class="fa fa-unlock"></i> Ouvrir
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
        pageLength: 25,
        columnDefs: [
            { targets: [6,7,8], className: 'text-right' }
        ]
    });
});
</script>

<?= $this->endSection() ?>
