<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Livraisons clients']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Livraisons clients</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/commande_client" class="btn btn-default"><i class="fa fa-arrow-left"></i> Commandes</a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="BROUILLON" <?= ($filtres['statut'] ?? '') === 'BROUILLON' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="EXPEDIEE" <?= ($filtres['statut'] ?? '') === 'EXPEDIEE' ? 'selected' : '' ?>>Expédiée</option>
                    <option value="LIVREE" <?= ($filtres['statut'] ?? '') === 'LIVREE' ? 'selected' : '' ?>>Livrée</option>
                    <option value="RETOUR" <?= ($filtres['statut'] ?? '') === 'RETOUR' ? 'selected' : '' ?>>Retour</option>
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
            <a href="/livraison_client" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableLivraisons">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Statut</th>
                        <th>Transporteur</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($livraisons as $l): ?>
                    <tr class="<?= $l['statut'] === 'RETOUR' ? 'danger' : '' ?>">
                        <td>#<?= $l['id'] ?></td>
                        <td><?= esc($l['reference']) ?></td>
                        <td><?= date('d/m/Y', strtotime($l['date_livraison'])) ?></td>
                        <td>
                            <a href="/commande_client/show/<?= $l['commande_client_id'] ?>">
                                <?= esc($l['commande_reference'] ?? '#' . $l['commande_client_id']) ?>
                            </a>
                        </td>
                        <td><?= esc($l['client_nom'] ?? '—') ?></td>
                        <td>
                            <?php
                                $badges = ['BROUILLON' => 'label-default', 'EXPEDIEE' => 'label-primary', 'LIVREE' => 'label-success', 'RETOUR' => 'label-danger'];
                                $badge = $badges[$l['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $l['statut'] ?></span>
                        </td>
                        <td><?= esc($l['transporteur'] ?? '—') ?></td>
                        <td>
                            <a href="/livraison_client/show/<?= $l['id'] ?>" class="btn btn-xs btn-default" title="Voir">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <?php if ($l['statut'] === 'BROUILLON'): ?>
                            <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalStatut<?= $l['id'] ?>" title="Expédier">
                                <i class="fa fa-send"></i> Ouvrir
                            </button>
                            <?php elseif ($l['statut'] === 'EXPEDIEE'): ?>
                            <button type="button" class="btn btn-xs btn-success" data-toggle="modal" data-target="#modalStatut<?= $l['id'] ?>" title="Livrer">
                                <i class="fa fa-check"></i> Ouvrir
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals changement statut -->
<?php foreach($livraisons as $l):
    if (in_array($l['statut'], ['BROUILLON', 'EXPEDIEE'])): ?>
<div class="modal fade" id="modalStatut<?= $l['id'] ?>" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><?= $l['statut'] === 'BROUILLON' ? 'Expédier' : 'Livrer' ?> livraison #<?= $l['id'] ?></h4>
            </div>
            <form method="post" action="/livraison_client/changer_statut/<?= $l['id'] ?>
    <?= csrf_field() ?>">
                <div class="modal-body">
                    <input type="hidden" name="statut" value="<?= $l['statut'] === 'BROUILLON' ? 'EXPEDIEE' : 'LIVREE' ?>">
                    <p>Confirmez le changement de statut vers <strong><?= $l['statut'] === 'BROUILLON' ? 'EXPEDIEE' : 'LIVREE' ?></strong> ?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; endforeach; ?>

<script>
$(document).ready(function() {
    $('#tableLivraisons').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
