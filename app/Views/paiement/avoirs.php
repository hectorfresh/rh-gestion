<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Avoirs fournisseurs']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Avoirs fournisseurs</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/paiement" class="btn btn-default"><i class="fa fa-arrow-left"></i> Paiements</a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Fournisseur</label>
                <select name="fournisseur_id" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <?php foreach($fournisseurs as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= ($filtres['fournisseur_id'] ?? '') == $f['id'] ? 'selected' : '' ?>>
                        <?= esc($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="BROUILLON" <?= ($filtres['statut'] ?? '') === 'BROUILLON' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="VALIDE" <?= ($filtres['statut'] ?? '') === 'VALIDE' ? 'selected' : '' ?>>Validé</option>
                    <option value="UTILISE" <?= ($filtres['statut'] ?? '') === 'UTILISE' ? 'selected' : '' ?>>Utilisé</option>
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
            <a href="/paiement/avoirs" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableAvoirs">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Fournisseur</th>
                        <th>Facture origine</th>
                        <th>HT</th>
                        <th>TVA</th>
                        <th>TTC</th>
                        <th>Motif</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($avoirs as $a): ?>
                    <tr class="<?= $a['statut'] === 'BROUILLON' ? 'warning' : ($a['statut'] === 'VALIDE' ? 'success' : 'info') ?>">
                        <td>#<?= $a['id'] ?></td>
                        <td><?= date('d/m/Y', strtotime($a['date_creation'])) ?></td>
                        <td><?= esc($a['fournisseur_nom']) ?></td>
                        <td>
                            <a href="/facture/show/<?= $a['facture_fournisseur_id'] ?>">
                                <?= esc($a['numero_facture']) ?>
                            </a>
                        </td>
                        <td class="text-right"><?= number_format($a['montant_ht'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($a['montant_tva'], 2, ',', ' ') ?></td>
                        <td class="text-right"><strong><?= number_format($a['montant_ttc'], 2, ',', ' ') ?></strong></td>
                        <td><?= esc($a['motif']) ?></td>
                        <td>
                            <?php
                                $badges = ['BROUILLON' => 'label-warning', 'VALIDE' => 'label-success', 'UTILISE' => 'label-info'];
                                $badge = $badges[$a['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $a['statut'] ?></span>
                        </td>
                        <td>
                            <a href="/paiement/avoir_show/<?= $a['id'] ?>" class="btn btn-xs btn-default" title="Détail">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <?php if ($a['statut'] === 'BROUILLON' && in_array($currentUser['role'] ?? '', ['finance', 'dg'])): ?>
                            <a href="/paiement/valider_avoir/<?= $a['id'] ?>" class="btn btn-xs btn-primary" title="Valider" onclick="return confirm('Valider cet avoir ?')">
                                <i class="fa fa-check"></i> Ouvrir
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
    $('#tableAvoirs').DataTable({
        order: [[0, 'desc']],
        pageLength: 25,
        columnDefs: [
            { targets: [4,5,6], className: 'text-right' }
        ]
    });
});
</script>

<?= $this->endSection() ?>
