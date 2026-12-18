<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Paiements fournisseurs']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Paiements fournisseurs</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/paiement/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouveau paiement
        </a>
        <a href="/paiement/a_payer" class="btn btn-info">
            <i class="fa fa-list"></i> Factures à payer
        </a>
        <a href="/paiement/echeancier" class="btn btn-warning">
            <i class="fa fa-calendar"></i> Échéancier
        </a>
        <a href="/paiement/situation" class="btn btn-default">
            <i class="fa fa-users"></i> Par fournisseur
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
                <label>Mode</label>
                <select name="mode_paiement" class="form-control">
                    <option value="">Tous</option>
                    <option value="VIREMENT" <?= ($filtres['mode_paiement'] ?? '') === 'VIREMENT' ? 'selected' : '' ?>>Virement</option>
                    <option value="CHEQUE" <?= ($filtres['mode_paiement'] ?? '') === 'CHEQUE' ? 'selected' : '' ?>>Chèque</option>
                    <option value="EMP" <?= ($filtres['mode_paiement'] ?? '') === 'EMP' ? 'selected' : '' ?>>EMP</option>
                    <option value="CARTE" <?= ($filtres['mode_paiement'] ?? '') === 'CARTE' ? 'selected' : '' ?>>Carte</option>
                    <option value="AUTRE" <?= ($filtres['mode_paiement'] ?? '') === 'AUTRE' ? 'selected' : '' ?>>Autre</option>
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
                <label>Référence</label>
                <input type="text" name="reference" class="form-control" value="<?= esc($filtres['reference'] ?? '') ?>" placeholder="N° chèque, réf virement...">
            </div>
            <button type="submit" class="btn btn-default">Filtrer</button>
            <a href="/paiement" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tablePaiements">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Fournisseur</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Référence</th>
                        <th>Affecté</th>
                        <th>Non affecté</th>
                        <th>Enregistré par</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($paiements as $p): ?>
                    <tr>
                        <td>#<?= $p['id'] ?></td>
                        <td><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                        <td><?= esc($p['fournisseur_nom']) ?></td>
                        <td class="text-right"><strong><?= number_format($p['montant'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $modeBadges = ['VIREMENT' => 'label-primary', 'CHEQUE' => 'label-info', 'EMP' => 'label-warning', 'CARTE' => 'label-success', 'AUTRE' => 'label-default'];
                                $badge = $modeBadges[$p['mode_paiement']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $p['mode_paiement'] ?></span>
                        </td>
                        <td><?= esc($p['reference']) ?></td>
                        <td class="text-right text-success"><?= number_format($p['montant_affecte'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right text-warning"><?= number_format($p['montant_non_affecte'] ?? 0, 2, ',', ' ') ?></td>
                        <td><?= esc(($p['user_prenom'] ?? '') . ' ' . ($p['user_nom'] ?? '')) ?></td>
                        <td>
                            <a href="/paiement/show/<?= $p['id'] ?>" class="btn btn-xs btn-default" title="Détail">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <?php if (($p['montant_non_affecte'] ?? 0) > 0.01): ?>
                            <a href="/paiement/affecter/<?= $p['id'] ?>" class="btn btn-xs btn-info" title="Répartir">
                                <i class="fa fa-sitemap"></i> Ouvrir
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
    $('#tablePaiements').DataTable({
        order: [[0, 'desc']],
        pageLength: 25,
        columnDefs: [
            { targets: [3, 6, 7], className: 'text-right' }
        ]
    });
});
</script>

<?= $this->endSection() ?>
