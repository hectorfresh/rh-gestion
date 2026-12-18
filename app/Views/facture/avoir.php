<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Avoir fournisseur']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Créer un avoir fournisseur</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/facture" class="btn btn-default"><i class="fa fa-arrow-left"></i> Factures</a>
    </div>
</div>

<div class="alert alert-info">
    <strong>Usage :</strong> Un avoir est créé suite à un retour fournisseur, une réclamation acceptée, ou un écart de facturation résolu.
    L'avoir vient en déduction du montant dû au fournisseur.
</div>

<form id="formAvoir" method="post" action="/facture/store_avoir">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Facture d'origine <span class="text-danger">*</span></label>
                <select name="facture_fournisseur_id" class="form-control" required id="selectFactureAvoir">
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($factures as $f): ?>
                    <option value="<?= $f['id'] ?>" data-tva="<?= $f['taux_tva'] ?>">
                        <?= esc($f['numero_facture']) ?> - <?= esc($f['fournisseur_nom']) ?> - <?= number_format($f['montant_ttc'], 2) ?> TTC
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Motif <span class="text-danger">*</span></label>
        <textarea name="motif" class="form-control" rows="3" required placeholder="Ex: Retour marchandises, avoir commercial, erreur facturation..."></textarea>
    </div>

    <h4>Lignes d'avoir</h4>
    <div id="lignesAvoirContainer" style="display: none;">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Qté facturée</th>
                        <th>Qté à avoir <span class="text-danger">*</span></th>
                        <th>Prix unitaire <span class="text-danger">*</span></th>
                        <th>TVA %</th>
                        <th>Remise %</th>
                        <th>Montant HT</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="lignesAvoirBody">
                    <!-- Rempli dynamiquement -->
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-right">Total HT</th>
                        <th class="text-right" id="avoirTotalHT">0.00</th>
                        <th></th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-right">Total TVA</th>
                        <th class="text-right" id="avoirTotalTVA">0.00</th>
                        <th></th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-right">Total TTC</th>
                        <th class="text-right" id="avoirTotalTTC"><strong>0.00</strong></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div id="msgSelectFacture" class="alert alert-warning" style="display: none;">
        Veuillez sélectionner une facture pour voir les lignes disponibles.
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary" id="btnCreerAvoir" disabled>
            <i class="fa fa-undo"></i> Créer l'avoir
        </button>
        <a href="/facture" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    // Charger lignes facture quand sélectionnée
    $('#selectFactureAvoir').on('change', function() {
        var factureId = $(this).val();
        if (!factureId) {
            $('#lignesAvoirContainer').hide();
            $('#msgSelectFacture').show();
            $('#btnCreerAvoir').prop('disabled', true);
            return;
        }

        $.get('/facture/lignes/' + factureId, function(response) {
            if (response.status === 'success') {
                afficherLignesAvoir(response.lignes, response.taux_tva);
                $('#lignesAvoirContainer').show();
                $('#msgSelectFacture').hide();
                $('#btnCreerAvoir').prop('disabled', false);
            } else {
                alert('Erreur: ' + response.message);
            }
        }, 'json').fail(function() {
            alert('Erreur de chargement');
        });
    });

    function afficherLignesAvoir(lignes, tauxTvaPrincipal) {
        var html = '';
        $.each(lignes, function(i, l) {
            var qteFacturee = l.quantite;
            var prix = l.prix_unitaire;
            var taux = l.taux_tva_fige || tauxTvaPrincipal;

            html += '<tr data-ligne-id="' + l.id + '">';
            html += '<td><strong>' + escapeHtml(l.designation) + '</strong><br><small class="text-muted">' + escapeHtml(l.reference) + '</small>';
            html += '<input type="hidden" name="lignes[' + i + '][article_id]" value="' + l.article_id + '">';
            html += '</td>';
            html += '<td>' + numberFormat(qteFacturee) + '</td>';
            html += '<td><input type="number" name="lignes[' + i + '][quantite]" class="form-control qte-avoir" min="0" max="' + qteFacturee + '" value="0"></td>';
            html += '<td><input type="number" step="0.01" name="lignes[' + i + '][prix_unitaire]" class="form-control prix-unitaire" value="' + prix + '" required readonly></td>';
            html += '<td><input type="number" step="0.01" name="lignes[' + i + '][taux_tva]" class="form-control taux-tva" value="' + taux + '" required readonly></td>';
            html += '<td><input type="number" step="0.01" name="lignes[' + i + '][remise_pourcent]" class="form-control remise" value="0"></td>';
            html += '<td class="montant-ht">0.00</td>';
            html += '<td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne" disabled> <i class="fa fa-trash"></i> Ouvrir </button></td>';
            html += '</tr>';
        });
        $('#lignesAvoirBody').html(html);
        calculerTotauxAvoir();
    }

    // Recalcul montant ligne
    $(document).on('input', '.qte-avoir, .prix-unitaire, .taux-tva, .remise', function() {
        calculerLigneAvoir($(this).closest('tr'));
        calculerTotauxAvoir();
    });

    function calculerLigneAvoir($row) {
        var qte = parseFloat($row.find('.qte-avoir').val()) || 0;
        var prix = parseFloat($row.find('.prix-unitaire').val()) || 0;
        var remise = parseFloat($row.find('.remise').val()) || 0;
        var montantHT = qte * prix * (1 - remise / 100);
        $row.find('.montant-ht').text(numberFormat(montantHT, 2));
    }

    function calculerTotauxAvoir() {
        var totalHT = 0;
        var totalTVA = 0;
        var totalTTC = 0;
        var hasLines = false;

        $('#lignesAvoirBody tr').each(function() {
            var $row = $(this);
            var qte = parseFloat($row.find('.qte-avoir').val()) || 0;
            var prix = parseFloat($row.find('.prix-unitaire').val()) || 0;
            var taux = parseFloat($row.find('.taux-tva').val()) || 0;
            var remise = parseFloat($row.find('.remise').val()) || 0;

            if (qte > 0 && prix > 0) {
                hasLines = true;
                var ht = qte * prix * (1 - remise / 100);
                var tva = ht * taux / 100;
                totalHT += ht;
                totalTVA += tva;
                totalTTC += ht + tva;
            }
        });

        $('#avoirTotalHT').text(numberFormat(totalHT, 2));
        $('#avoirTotalTVA').text(numberFormat(totalTVA, 2));
        $('#avoirTotalTTC').html('<strong>' + numberFormat(totalTTC, 2) + '</strong>');
        $('#btnCreerAvoir').prop('disabled', !hasLines);
    }

    function numberFormat(n, decimals = 0) {
        if (decimals > 0) {
            return n.toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }
        return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function escapeHtml(text) {
        var map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
});
</script>

<?= $this->endSection() ?>
