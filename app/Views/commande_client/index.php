<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Commandes clients']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Commandes clients</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/commande_client/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouvelle commande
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
                    <option value="VALIDEE" <?= ($filtres['statut'] ?? '') === 'VALIDEE' ? 'selected' : '' ?>>Validée</option>
                    <option value="EN_PREPARATION" <?= ($filtres['statut'] ?? '') === 'EN_PREPARATION' ? 'selected' : '' ?>>En préparation</option>
                    <option value="LIVREE_PARTIELLE" <?= ($filtres['statut'] ?? '') === 'LIVREE_PARTIELLE' ? 'selected' : '' ?>>Livrée partie</option>
                    <option value="LIVREE" <?= ($filtres['statut'] ?? '') === 'LIVREE' ? 'selected' : '' ?>>Livrée</option>
                    <option value="FACTUREE" <?= ($filtres['statut'] ?? '') === 'FACTUREE' ? 'selected' : '' ?>>Facturée</option>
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
            <a href="/commande_client" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableCommandes">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Commercial</th>
                        <th>HT</th>
                        <th>TVA</th>
                        <th>TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($commandes as $c): ?>
                    <tr class="<?= $c['statut'] === 'ANNULEE' ? 'danger' : ($c['statut'] === 'LIVREE_PARTIELLE' ? 'warning' : '') ?>">
                        <td>#<?= $c['id'] ?></td>
                        <td><?= esc($c['reference']) ?></td>
                        <td><?= date('d/m/Y', strtotime($c['date_commande'])) ?></td>
                        <td><?= esc($c['client_nom'] ?? '—') ?></td>
                        <td><?= esc(($c['commercial_prenom'] ?? '') . ' ' . ($c['commercial_nom'] ?? '')) ?></td>
                        <td class="text-right"><?= number_format($c['montant_ht'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($c['montant_tva'], 2, ',', ' ') ?></td>
                        <td class="text-right"><strong><?= number_format($c['montant_ttc'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $badges = ['BROUILLON' => 'label-default', 'VALIDEE' => 'label-primary', 'EN_PREPARATION' => 'label-info', 'LIVREE_PARTIELLE' => 'label-warning', 'LIVREE' => 'label-success', 'FACTUREE' => 'label-info', 'ANNULEE' => 'label-danger'];
                                $badge = $badges[$c['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $c['statut'] ?></span>
                        </td>
                        <td>
                            <a href="/commande_client/show/<?= $c['id'] ?>" class="btn btn-xs btn-default" title="Voir">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <?php if (in_array($c['statut'], ['VALIDEE', 'EN_PREPARATION'])): ?>
                            <a href="/livraison_client/creer/<?= $c['id'] ?>" class="btn btn-xs btn-primary" title="Créer livraison">
                                <i class="fa fa-truck"></i> Ouvrir
                            </a>
                            <?php endif; ?>
                            <?php if ($c['statut'] === 'LIVREE' || $c['statut'] === 'LIVREE_PARTIELLE'): ?>
                            <a href="/facture_client/creer/<?= $c['id'] ?>" class="btn btn-xs btn-success" title="Créer facture">
                                <i class="fa fa-file-text"></i> Ouvrir
                            </a>
                            <?php endif; ?>
                            <?php if ($c['statut'] !== 'ANNULEE' && $c['statut'] !== 'LIVREE' && $c['statut'] !== 'FACTUREE'): ?>
                            <button type="button" class="btn btn-xs btn-danger" data-toggle="modal" data-target="#modalAnnuler<?= $c['id'] ?>" title="Annuler">
                                <i class="fa fa-times"></i> Ouvrir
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

<!-- Modals annulation -->
<?php foreach($commandes as $c):
    if ($c['statut'] !== 'ANNULEE' && $c['statut'] !== 'LIVREE' && $c['statut'] !== 'FACTUREE'): ?>
<div class="modal fade" id="modalAnnuler<?= $c['id'] ?>" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Annuler commande #<?= $c['id'] ?></h4>
            </div>
            <form method="post" action="/commande_client/annuler/<?= $c['id'] ?>
    <?= csrf_field() ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Motif d'annulation <span class="text-danger">*</span></label>
                        <textarea name="motif" class="form-control" rows="3" required placeholder="Raison de l'annulation..."></textarea>
                    </div>
                    <div class="alert alert-warning">
                        <i class="fa fa-warning"></i> L'annulation libérera les réservations de stock.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Confirmer l'annulation</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; endforeach; ?>

<script>
$(document).ready(function() {
    $('#tableCommandes').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
