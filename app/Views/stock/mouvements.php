<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Mouvements - ' . $article['libelle'] ]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Mouvements - <?= esc($article['libelle']) ?> <small>(Ref: <?= esc($article['code']) ?>)</small></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/stock/article/<?= $article['id'] ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Détail stock</a>
        <a href="/stock" class="btn btn-default">Liste globale</a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Type mouvement</label>
                <select name="type_mouvement" class="form-control">
                    <option value="">Tous</option>
                    <?php foreach($typesMouvement as $t): ?>
                    <option value="<?= $t ?>" <?= ($filtres['type_mouvement'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Source</label>
                <select name="source_type" class="form-control">
                    <option value="">Toutes</option>
                    <?php foreach($sources as $s): ?>
                    <option value="<?= $s ?>" <?= ($filtres['source_type'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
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
            <a href="/stock/mouvements/<?= $article['id'] ?>" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste mouvements -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableMouvements">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Quantité</th>
                        <th>Magasin</th>
                        <th>Lot</th>
                        <th>Source</th>
                        <th>Source ID</th>
                        <th>Auteur</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($mouvements as $m): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($m['date_mouvement'])) ?></td>
                        <td>
                            <?php
                                $badges = [
                                    'Entrée' => 'label-success',
                                    'Sortie' => 'label-danger',
                                    'Ajustement' => 'label-warning',
                                    'Transfert' => 'label-info'
                                ];
                                $badge = $badges[$m['type_mouvement']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>">
                                <?= $m['type_mouvement'] ?>
                                <?php if ($m['quantite'] < 0): ?>
                                    <small>(-)</small>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <strong><?= number_format(abs($m['quantite']), 0, ' ', ' ') ?></strong>
                        </td>
                        <td><?= esc($m['magasin'] ?? '—') ?></td>
                        <td><?= esc($m['numero_lot'] ?? '—') ?></td>
                        <td><?= esc($m['source_type']) ?></td>
                        <td>#<?= $m['source_id'] ?> / L#<?= $m['source_ligne_id'] ?></td>
                        <td><?= esc($m['utilisateur_id'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tableMouvements').DataTable({
        order: [[0, 'desc']],
        pageLength: 50
    });
});
</script>

<?= $this->endSection() ?>
