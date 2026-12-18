<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Inventaires']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Inventaires</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/inventaire/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouvel inventaire
        </a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Magasin</label>
                <select name="magasin_id" class="form-control">
                    <option value="">Tous</option>
                    <?php foreach($magasins as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= ($filtres['magasin_id'] ?? '') == $m['id'] ? 'selected' : '' ?>>
                        <?= esc($m['code'] . ' - ' . $m['libelle']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control">
                    <option value="">Tous</option>
                    <option value="EN_COURS" <?= ($filtres['statut'] ?? '') === 'EN_COURS' ? 'selected' : '' ?>>En cours</option>
                    <option value="TERMINE" <?= ($filtres['statut'] ?? '') === 'TERMINE' ? 'selected' : '' ?>>Terminé</option>
                    <option value="APPROUVE" <?= ($filtres['statut'] ?? '') === 'APPROUVE' ? 'selected' : '' ?>>Approuvé</option>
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
            <a href="/inventaire" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableInventaires">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Magasin</th>
                        <th>Mode</th>
                        <th>Statut</th>
                        <th>Créé par</th>
                        <th>Approuvé par</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($inventaires as $inv): ?>
                    <tr>
                        <td>#<?= $inv['id'] ?></td>
                        <td><?= date('d/m/Y', strtotime($inv['date_inventaire'])) ?></td>
                        <td><?= esc($inv['magasin_code']) ?> - <?= esc($inv['magasin_libelle']) ?></td>
                        <td>
                            <span class="label <?= $inv['aveugle'] ? 'label-info' : 'label-default' ?>">
                                <?= $inv['aveugle'] ? 'À l\'aveugle' : 'Normal' ?>
                            </span>
                        </td>
                        <td>
                            <?php
                                $badges = ['EN_COURS' => 'label-primary', 'TERMINE' => 'label-warning', 'APPROUVE' => 'label-success'];
                                $badge = $badges[$inv['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $inv['statut'] ?></span>
                        </td>
                        <td><?= esc(($inv['cree_par_prenom'] ?? '') . ' ' . ($inv['cree_par_nom'] ?? '')) ?></td>
                        <td>
                            <?php if ($inv['approuve_par']): ?>
                                <?= esc(($inv['approuve_par_prenom'] ?? '') . ' ' . ($inv['approuve_par_nom'] ?? '')) ?>
                                <br><small><?= date('d/m/Y H:i', strtotime($inv['date_approbation'])) ?></small>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($inv['statut'] === 'EN_COURS'): ?>
                            <a href="/inventaire/comptage/<?= $inv['id'] ?>" class="btn btn-xs btn-primary" title="Comptage">
                                <i class="fa fa-edit"></i> Ouvrir
                            </a>
                            <a href="/inventaire/rapprochement/<?= $inv['id'] ?>" class="btn btn-xs btn-info" title="Rapprochement">
                                <i class="fa fa-balance-scale"></i> Ouvrir
                            </a>
                            <?php elseif ($inv['statut'] === 'TERMINE'): ?>
                            <a href="/inventaire/rapprochement/<?= $inv['id'] ?>" class="btn btn-xs btn-info" title="Rapprochement">
                                <i class="fa fa-balance-scale"></i> Ouvrir
                            </a>
                            <?php endif; ?>
                            <a href="/inventaire/comptage/<?= $inv['id'] ?>" class="btn btn-xs btn-default" title="Détail">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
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
    $('#tableInventaires').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
