<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvelle réception']) ?>

<h2>Enregistrement de réception - BC #<?= $bonCommandeId ?></h2>

<?php if (!empty($bonCommande['fournisseur_nom'])): ?>
<div class="alert alert-info">
    <strong>Fournisseur :</strong> <?= esc($bonCommande['fournisseur_nom']) ?>
</div>
<?php endif; ?>

<form id="formReception" method="post" action="/bon_reception/store">
    <?= csrf_field() ?>
    <input type="hidden" name="bon_commande_id" value="<?= $bonCommandeId ?>">

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Date de réception <span class="text-danger">*</span></label>
                <input type="datetime-local" name="date_reception" class="form-control"
                       value="<?= date('Y-m-d\TH:i') ?>" required>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>N° Bon de Livraison Fournisseur</label>
                <input type="text" name="numero_bl_fournisseur" class="form-control"
                       placeholder="Ex: BL-2024-001" maxlength="50">
            </div>
        </div>
    </div>

    <h4>Lignes de réception</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Référence</th>
                    <th>Qté commandée</th>
                    <th>Déjà accepté (cumul)</th>
                    <th>RAL</th>
                    <th>Qté reçue <span class="text-danger">*</span></th>
                    <th>Qté acceptée <span class="text-danger">*</span></th>
                    <th>Qté refusée (quarantaine) <span class="text-danger">*</span></th>
                    <th>Motif refus</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($lignesBC as $l): ?>
                <tr>
                    <td><?= esc($l['designation']) ?></td>
                    <td><?= esc($l['reference']) ?></td>
                    <td><?= number_format($l['qte_commandee'], 0, ' ', ' ') ?> <?= esc($l['unite_mesure']) ?></td>
                    <td><strong><?= number_format($l['qte_acceptee_cumulee'] ?? 0, 0, ' ', ' ') ?></strong></td>
                    <td>
                        <span class="<?= ($l['qte_ral'] ?? 0) > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= number_format($l['qte_ral'] ?? 0, 0, ' ', ' ') ?>
                        </span>
                    </td>
                    <td>
                        <input type="number" name="lignes[<?= $l['bon_commande_ligne_id'] ?>][quantite_recue]"
                               class="form-control qte-recue"
                               min="0"
                               value="0" required>
                        <input type="hidden" name="lignes[<?= $l['bon_commande_ligne_id'] ?>][bon_ligne_id]" value="<?= $l['bon_commande_ligne_id'] ?>">
                    </td>
                    <td>
                        <input type="number" name="lignes[<?= $l['bon_commande_ligne_id'] ?>][quantite_acceptee]"
                               class="form-control qte-acceptee"
                               min="0"
                               value="0" required>
                    </td>
                    <td>
                        <input type="number" name="lignes[<?= $l['bon_commande_ligne_id'] ?>][quantite_refusee]"
                               class="form-control qte-refusee"
                               min="0"
                               value="0" required>
                    </td>
                    <td>
                        <input type="text" name="lignes[<?= $l['bon_commande_ligne_id'] ?>][motif_refus]"
                               class="form-control motif-refus"
                               placeholder="Qualité, dommage, erreur..."
                               maxlength="255">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="form-group">
        <label>Commentaire général</label>
        <textarea name="commentaire_reception" class="form-control" rows="3"
                  placeholder="Observations sur la réception..."></textarea>
    </div>

    <div class="alert alert-info">
        <strong>Règles de contrôle :</strong>
        <ul>
            <li>Pour chaque ligne : <strong>Quantité reçue = Quantité acceptée + Quantité refusée</strong></li>
            <li>Le cumul des quantités <strong>acceptées</strong> ne doit pas dépasser la quantité commandée (surplus signalé)</li>
            <li>Seule la quantité <strong>acceptée</strong> devient disponible en stock immédiatement</li>
            <li>La quantité <strong>refusée</strong> est placée en <strong>quarantaine</strong> (lot séparé) et fera l'objet d'un bon de retour</li>
            <li>Une réception validée augmente le stock <strong>UNE SEULE FOIS</strong> (idempotent)</li>
            <li>Contrôle BL fournisseur = BR : tout écart est signalé comme anomalie</li>
        </ul>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary" id="btnValiderReception">
            <i class="glyphicon glyphicon-ok"></i> Enregistrer la réception
        </button>
        <a href="/bon_reception" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    // Validation dynamique : reçue = acceptée + refusée
    $('table tbody tr').each(function() {
        var $row = $(this);
        var $recue = $row.find('.qte-recue');
        var $acceptee = $row.find('.qte-acceptee');
        var $refusee = $row.find('.qte-refusee');
        var $motifRefus = $row.find('.motif-refus');

        function updateRefusee() {
            var recue = parseInt($recue.val()) || 0;
            var acceptee = parseInt($acceptee.val()) || 0;
            var refusee = recue - acceptee;

            if (refusee < 0) refusee = 0;
            $refusee.val(refusee);
        }

        function updateMotifVisibility() {
            var refusee = parseInt($refusee.val()) || 0;
            if (refusee > 0) {
                $motifRefus.prop('required', true).addClass('required-field');
            } else {
                $motifRefus.prop('required', false).removeClass('required-field');
            }
        }

        $recue.on('input', function() {
            var val = parseInt($recue.val()) || 0;
            if (val < 0) { $recue.val(0); val = 0; }
            if (parseInt($acceptee.val()) > val) {
                $acceptee.val(val);
            }
            updateRefusee();
            updateMotifVisibility();
        });

        $acceptee.on('input', function() {
            var max = parseInt($recue.val()) || 0;
            var val = parseInt($acceptee.val()) || 0;
            if (val > max) {
                $acceptee.val(max);
                val = max;
            }
            if (val < 0) { $acceptee.val(0); val = 0; }
            updateRefusee();
            updateMotifVisibility();
        });

        $refusee.on('input', function() {
            var max = parseInt($recue.val()) || 0;
            var val = parseInt($refusee.val()) || 0;
            if (val > max) {
                $refusee.val(max);
            }
            if (val < 0) { $refusee.val(0); }
            updateMotifVisibility();
        });

        $motifRefus.on('input', updateMotifVisibility);
    });

    // Validation avant soumission
    $('#formReception').on('submit', function(e) {
        var ok = true;
        var firstErrorRow = null;

        $('table tbody tr').each(function() {
            var $row = $(this);
            var recue = parseInt($row.find('.qte-recue').val()) || 0;
            var acceptee = parseInt($row.find('.qte-acceptee').val()) || 0;
            var refusee = parseInt($row.find('.qte-refusee').val()) || 0;
            var motif = $row.find('.motif-refus').val().trim();

            if (recue === 0) {
                // Ligne ignorée si rien n'est reçu
                return true; // continue
            }

            if (recue !== acceptee + refusee) {
                alert('Erreur : Quantité reçue (' + recue + ') ≠ acceptée (' + acceptee + ') + refusée (' + refusee + ') sur la ligne : ' + $row.find('td:first').text());
                ok = false;
                if (!firstErrorRow) firstErrorRow = $row;
                return false;
            }

            if (refusee > 0 && motif === '') {
                alert('Motif de refus obligatoire pour la ligne : ' + $row.find('td:first').text());
                ok = false;
                if (!firstErrorRow) firstErrorRow = $row;
                return false;
            }
        });

        if (!ok) {
            e.preventDefault();
            if (firstErrorRow) {
                firstErrorRow.find('.qte-recue').focus();
            }
            return false;
        }
    });
});
</script>

<style>
.required-field {
    border-color: #dc3545 !important;
    background-color: #fff8f8;
}
</style>

<?= $this->endSection() ?>
