<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Encaissements clients']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Encaissements clients</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/encaissement/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouvel encaissement
        </a>
        <a href="/encaissement/situation" class="btn btn-info">
            <i class="fa fa-users"></i> Par client
        </a>
        <a href="/facture_client/a_encaisser" class="btn btn-success">
            <i class="fa fa-list"></i> Factures à encaisser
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
                <label>Mode</label>
                <select name="mode_paiement" class="form-control" onchange="this.form.submit()">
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
            <button type="submit" class="btn btn-default">Filtrer</button>
            <a href="/encaissement" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableEncaissements">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Référence</th>
                        <th>Affectations</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($encaissements as $e): ?>
                    <tr>
                        <td>#<?= $e['id'] ?></td>
                        <td><?= date('d/m/Y', strtotime($e['date_encaissement'])) ?></td>
                        <td><?= esc($e['client_nom']) ?></td>
                        <td class="text-right"><strong><?= number_format($e['montant'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $modeBadges = ['VIREMENT' => 'label-primary', 'CHEQUE' => 'label-info', 'EMP' => 'label-warning', 'CARTE' => 'label-success', 'AUTRE' => 'label-default'];
                                $badge = $modeBadges[$e['mode_paiement']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $e['mode_paiement'] ?></span>
                        </td>
                        <td><?= esc($e['reference'] ?? '—') ?></td>
                        <td>
                            <button type="button" class="btn btn-xs btn-info" data-toggle="modal" data-target="#modalAffectations<?= $e['id'] ?>">
                                <i class="fa fa-sitemap"></i> Voir
                            </button>
                        </td>
                        <td>
                            <a href="/encaissement/show/<?= $e['id'] ?>" class="btn btn-xs btn-default" title="Détail">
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

<!-- Modals pour affectations -->
<?php foreach($encaissements as $e):
    $affectations = model('App\Models\EncaissementModel')->detailAvecAffectations($e['id'])['affectations'] ?? [];
    if (!empty($affectations)): ?>
<div class="modal fade" id="modalAffectations<?= $e['id'] ?>" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Affectations de l'encaissement #<?= $e['id'] ?></h4>
            </div>
            <div class="modal-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Facture</th>
                            <th>Date</th>
                            <th>TTC</th>
                            <th>Montant appliqué</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($affectations as $a): ?>
                        <tr>
                            <td><?= esc($a['facture_reference']) ?></td>
                            <td><?= date('d/m/Y', strtotime($a['date_facture'])) ?></td>
                            <td class="text-right"><?= number_format($a['montant_ttc'], 2, ',', ' ') ?></td>
                            <td class="text-right text-success"><strong><?= number_format($a['montant_applique'], 2, ',', ' ') ?></strong></td>
                            <td>
                                <?php
                                    $regBadges = ['EMITTEE' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'PAYEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                                    $badge = $regBadges[$a['statut']] ?? 'label-default';
                                ?>
                                <span class="label <?= $badge ?>"><?= $a['statut'] ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-right">Total</th>
                            <th class="text-right"><strong><?= number_format(array_sum(array_column($affectations, 'montant_applique')), 2, ',', ' ') ?></strong></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; endforeach; ?>

<script>
$(document).ready(function() {
    $('#tableEncaissements').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
