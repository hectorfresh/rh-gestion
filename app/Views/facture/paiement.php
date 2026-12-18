<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Paiement – Facture #' . $detail['facture']['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <?php if (!empty($blocage)): ?>
<div class="alert alert-danger"><i class="fa fa-ban"></i> <?= esc($blocage) ?></div>
<?php endif; ?>

<h2>Enregistrer un paiement – Facture #<?= $detail['facture']['id'] ?></h2>
        <small>Facture: <?= esc($detail['facture']['numero_facture']) ?> | Fournisseur: <?= esc($detail['facture']['fournisseur_nom'] ?? '—') ?></small>
    </div>
    <div class="col-md-4 text-right">
        <a href="/facture/show/<?= $detail['facture']['id'] ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Détail</a>
    </div>
</div>

<!-- Résumé financier -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h4>Total TTC</h4>
                <h2><?= number_format($detail['facture']['montant_ttc'], 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-body text-center">
                <h4>Déjà payé</h4>
                <h2 class="text-success"><?= number_format($detail['total_paye'], 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-body text-center">
                <h4>Reste à payer</h4>
                <h2 class="text-warning"><?= number_format(max(0, $detail['facture']['montant_ttc'] - $detail['total_paye']), 2, ',', ' ') ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-<?= $detail['facture']['statut_reglement'] === 'EN_RETARD' ? 'danger' : 'info' ?>">
            <div class="panel-body text-center">
                <h4>Échéance</h4>
                <h2><?= date('d/m/Y', strtotime($detail['facture']['date_echeance'])) ?></h2>
                <?php if ($detail['facture']['statut_reglement'] === 'EN_RETARD'): ?>
                <span class="label label-danger">EN RETARD</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Formulaire paiement -->
<div class="panel panel-default">
    <div class="panel-heading">Nouveau paiement</div>
    <div class="panel-body">
        <form id="formPaiement" method="post" action="/facture/store_paiement/<?= $detail['facture']['id'] ?>
    <?= csrf_field() ?>">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Montant <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="montant" class="form-control" required
                               max="<?= max(0, $detail['facture']['montant_ttc'] - $detail['total_paye']) ?>"
                               value="<?= max(0, $detail['facture']['montant_ttc'] - $detail['total_paye']) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Mode de paiement <span class="text-danger">*</span></label>
                        <select name="mode_paiement" class="form-control" required>
                            <option value="VIREMENT">Virement</option>
                            <option value="CHEQUE">Chèque</option>
                            <option value="EMP">EMP</option>
                            <option value="CARTE">Carte</option>
                            <option value="AUTRE">Autre</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Référence <span class="text-danger">*</span></label>
                        <input type="text" name="reference" class="form-control" required maxlength="100"
                               placeholder="N° chèque, réf virement...">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Date paiement <span class="text-danger">*</span></label>
                        <input type="date" name="date_paiement" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
            </div>

            <div class="alert alert-info">
                <strong>Rappel :</strong> Le paiement ne peut être enregistré que sur une facture <strong>VALIDÉE</strong> (statut_validation = VALIDEE).
                Validation et règlement sont deux processus séparés.
            </div>

            <button type="submit" class="btn btn-success">
                <i class="fa fa-money"></i> Enregistrer le paiement
            </button>
            <a href="/facture/show/<?= $detail['facture']['id'] ?>" class="btn btn-default">Annuler</a>
        </form>
    </div>
</div>

<!-- Historique paiements -->
<?php if (!empty($detail['paiements'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Historique des paiements</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Référence</th>
                        <th>Enregistré par</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($detail['paiements'] as $p): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                        <td class="text-right"><strong><?= number_format($p['montant'], 2, ',', ' ') ?></strong></td>
                        <td><?= esc($p['mode_paiement']) ?></td>
                        <td><?= esc($p['reference']) ?></td>
                        <td><?= esc(($p['user_prenom'] ?? '') . ' ' . ($p['user_nom'] ?? '')) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    $('#formPaiement').on('submit', function(e) {
        var montant = parseFloat($('input[name="montant"]').val()) || 0;
        var max = parseFloat($('input[name="montant"]').attr('max')) || 0;
        if (montant <= 0 || montant > max + 0.01) {
            alert('Montant invalide (max: ' + max + ')');
            e.preventDefault();
            return false;
        }
    });
});
</script>

<?= $this->endSection() ?>
