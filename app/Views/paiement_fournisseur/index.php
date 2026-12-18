<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Paiements fournisseurs']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Paiements fournisseurs</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/paiement_fournisseur/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouveau paiement
        </a>
        <a href="/paiement_fournisseur/a_payer" class="btn btn-info">
            <i class="fa fa-list"></i> Factures à payer
        </a>
        <a href="/paiement_fournisseur/echeancier" class="btn btn-warning">
            <i class="fa fa-calendar"></i> Échéancier
        </a>
        <a href="/paiement_fournisseur/situation" class="btn btn-default">
            <i class="fa fa-users"></i> Par fournisseur
        </a>
        <a href="/paiement_fournisseur/avoirs" class="btn btn-success">
            <i class="fa fa-undo"></i> Avoirs
        </a>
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
            <a href="/paiement_fournisseur" class="btn btn-link">Réinitialiser</a>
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
                        <th>Affectations</th>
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
                        <td><?= esc($p['reference'] ?? '—') ?></td>
                        <td>
                            <button type="button" class="btn btn-xs btn-info" data-toggle="modal" data-target="#modalAffectations<?= $p['id'] ?>">
                                <i class="fa fa-sitemap"></i> Voir
                            </button>
                        </td>
                        <td>
                            <a href="/paiement_fournisseur/show/<?= $p['id'] ?>" class="btn btn-xs btn-default" title="Détail">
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
<?php foreach($paiements as $p):
    $affectations = model('App\Models\PaiementFournisseurModel')->detailAvecAffectations($p['id'])['affectations'] ?? [];
    if (!empty($affectations)): ?>
<div class="modal fade" id="modalAffectations<?= $p['id'] ?>" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Affectations du paiement #<?= $p['id'] ?></h4>
            </div>
            <div class="modal-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Facture</th>
                            <th>Date</th>
                            <th>TTC</th>
                            <th>Montant appliqué</th>
                            <th>Statut règlement</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($affectations as $a): ?>
                        <tr>
                            <td><?= esc($a['numero_facture']) ?></td>
                            <td><?= date('d/m/Y', strtotime($a['date_facture'])) ?></td>
                            <td class="text-right"><?= number_format($a['montant_ttc'], 2, ',', ' ') ?></td>
                            <td class="text-right text-success"><strong><?= number_format($a['montant_applique'], 2, ',', ' ') ?></strong></td>
                            <td>
                                <?php
                                    $regBadges = ['À_PAYER' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'SOLDEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                                    $badge = $regBadges[$a['statut_reglement']] ?? 'label-default';
                                ?>
                                <span class="label <?= $badge ?>"><?= $a['statut_reglement'] ?></span>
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
    $('#tablePaiements').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
