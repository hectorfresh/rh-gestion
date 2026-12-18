<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouveau paiement fournisseur']) ?>

<h2>Enregistrer un paiement fournisseur</h2>

<form id="formPaiement" method="post" action="/paiement/store">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Fournisseur <span class="text-danger">*</span></label>
                <select name="fournisseur_id" class="form-control" required id="selectFournisseurPaiement">
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($fournisseurs as $f): ?>
                    <option value="<?= $f['id'] ?>"><?= esc($f['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Montant total du paiement <span class="text-danger">*</span></label>
                <input type="number" step="0.01" name="montant" class="form-control" required min="0.01" id="montantTotalPaiement">
            </div>
        </div>
        <div class="col-md-4">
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
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Référence <span class="text-danger">*</span></label>
                <input type="text" name="reference" class="form-control" required maxlength="100" placeholder="N° chèque, réf virement...">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date de paiement <span class="text-danger">*</span></label>
                <input type="date" name="date_paiement" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
    </div>

    <!-- Répartition sur factures (optionnel à la création) -->
    <div id="repartitionSection" style="display: none;">
        <h4>Répartition sur les factures (optionnel)</h4>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> Répartissez le montant du paiement sur les factures à payer de ce fournisseur.
            Le total des affectations ne doit pas dépasser <strong id="montantMaxRepartition">0</strong>.
            Montant restant à répartir : <strong id="montantRestantRepartition">0</strong>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableRepartition">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Avoirs</th>
                        <th>Déjà payé</th>
                        <th>Reste à payer</th>
                        <th>Montant à affecter <span class="text-danger">*</span></th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Rempli dynamiquement via JS -->
                </tbody>
            </table>
        </div>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Enregistrer le paiement
        </button>
        <button type="button" class="btn btn-default" id="btnToggleRepartition" onclick="toggleRepartition()">
            <i class="fa fa-sitemap"></i> Ajouter répartition
        </button>
        <a href="/paiement" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    var facturesParFournisseur = <?= json_encode($facturesParFournisseur) ?>;
    var montantTotal = 0;

    // Charger factures quand fournisseur sélectionné
    $('#selectFournisseurPaiement').on('change', function() {
        var fournisseurId = $(this).val();
        var $repartition = $('#repartitionSection');
        var $tbody = $('#tableRepartition tbody');

        if (!fournisseurId || !facturesParFournisseur[fournisseurId]) {
            $repartition.hide();
            $tbody.empty();
            return;
        }

        var factures = facturesParFournisseur[fournisseurId];
        var html = '';

        $.each(factures, function(i, f) {
            var reste = parseFloat(f.reste_a_payer) || 0;
            if (reste <= 0.01) return true; // Skip soldées

            html += '<tr data-facture-id="' + f.id + '" data-reste="' + reste + '">';
            html += '<td>' + escapeHtml(f.numero_facture) + '</td>';
            html += '<td>' + formatDate(f.date_facture) + '</td>';
            html += '<td>' + formatDate(f.date_echeance) + '</td>';
            html += '<td class="text-right">' + numberFormat(f.montant_ttc, 2) + '</td>';
            html += '<td class="text-right">' + numberFormat(f.avoirs, 2) + '</td>';
            html += '<td class="text-right">' + numberFormat(f.paye, 2) + '</td>';
            html += '<td class="text-right text-danger"><strong>' + numberFormat(reste, 2) + '</strong></td>';
            html += '<td><input type="number" step="0.01" name="affectations[' + i + '][facture_id]" value="' + f.id + '" class="form-control" readonly>';
            html += '<input type="number" step="0.01" name="affectations[' + i + '][montant]" class="form-control montant-affectation" min="0" max="' + reste + '" value="0" data-reste="' + reste + '"></td>';
            html += '</tr>';
        });

        if (html === '') {
            html = '<tr><td colspan="8" class="text-center text-muted">Aucune facture à payer pour ce fournisseur</td></tr>';
        }

        $tbody.html(html);
        $repartition.show();
        updateRepartitionLimits();
    });

    // Surveillance montant total
    $('#montantTotalPaiement').on('input', function() {
        montantTotal = parseFloat($(this).val()) || 0;
        updateRepartitionLimits();
    });

    // Surveillance affectations
    $(document).on('input', '.montant-affectation', function() {
        updateRepartitionLimits();
    });

    function updateRepartitionLimits() {
        var totalAffecte = 0;
        $('.montant-affectation').each(function() {
            totalAffecte += parseFloat($(this).val()) || 0;
        });

        var restant = montantTotal - totalAffecte;
        $('#montantMaxRepartition').text(numberFormat(montantTotal, 2));
        $('#montantRestantRepartition').text(numberFormat(Math.max(0, restant), 2))
            .toggleClass('text-danger', restant < -0.01)
            .toggleClass('text-success', restant >= -0.01);

        // Mettre à jour max de chaque input
        $('.montant-affectation').each(function() {
            var maxReste = parseFloat($(this).data('reste')) || 0;
            var maxPossible = Math.min(maxReste, Math.max(0, montantTotal - (totalAffecte - (parseFloat($(this).val()) || 0))));
            $(this).attr('max', maxPossible.toFixed(2));
        });
    }

    function toggleRepartition() {
        $('#repartitionSection').toggle();
        if ($('#repartitionSection').is(':visible')) {
            updateRepartitionLimits();
        }
    }

    // Validation avant soumission
    $('#formPaiement').on('submit', function(e) {
        var totalAffecte = 0;
        $('.montant-affectation').each(function() {
            totalAffecte += parseFloat($(this).val()) || 0;
        });

        if (totalAffecte > montantTotal + 0.01) {
            alert('Le total des affectations (' + numberFormat(totalAffecte, 2) + ') dépasse le montant du paiement (' + numberFormat(montantTotal, 2) + ')');
            e.preventDefault();
            return false;
        }

        // Vérifier chaque affectation ≤ reste à payer
        var ok = true;
        $('.montant-affectation').each(function() {
            var val = parseFloat($(this).val()) || 0;
            var max = parseFloat($(this).attr('max')) || 0;
            if (val > max + 0.01) {
                alert('Affectation dépasse le reste à payer sur cette facture (max: ' + numberFormat(max, 2) + ')');
                $(this).focus();
                ok = false;
                return false;
            }
        });

        if (!ok) {
            e.preventDefault();
            return false;
        }
    });

    function numberFormat(n, decimals = 0) {
        if (decimals > 0) {
            return n.toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }
        return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function formatDate(d) {
        if (!d) return '—';
        var parts = d.split('-');
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    function escapeHtml(text) {
        var map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
});
</script>

<?= $this->endSection() ?>
