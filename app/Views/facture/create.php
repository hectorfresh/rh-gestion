<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvelle facture fournisseur']) ?>

<h2>Enregistrement facture fournisseur</h2>

<form id="formFacture" method="post" action="/facture/store">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Fournisseur <span class="text-danger">*</span></label>
                <select name="fournisseur_id" class="form-control" required id="selectFournisseur">
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($fournisseurs as $f): ?>
                    <option value="<?= $f['id'] ?>"><?= esc($f['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Bon de commande lié</label>
                <select name="bon_commande_id" class="form-control" id="selectBC">
                    <option value="">-- Sans BC (saisie libre) --</option>
                    <?php foreach($bcList as $bc): ?>
                    <option value="<?= $bc['id'] ?>" data-fournisseur="<?= $bc['fournisseur_id'] ?>" <?= ($bcId ?? '') == $bc['id'] ? 'selected' : '' ?>>
                        <?= esc($bc['reference']) ?> - <?= esc($bc['fournisseur_nom'] ?? '') ?> (<?= number_format($bc['montant_ttc'], 2) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Le BC filtrera automatiquement les lignes reçues/acceptées</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>N° facture fournisseur <span class="text-danger">*</span></label>
                <input type="text" name="numero_facture" class="form-control" required maxlength="50" placeholder="Ex: FAC-2024-00123">
                <small class="text-muted">Unique par fournisseur (anti-doublon)</small>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Date facture <span class="text-danger">*</span></label>
                <input type="date" name="date_facture" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date échéance</label>
                <input type="date" name="date_echeance" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
            </div>
        </div>
    </div>

    <!-- Lignes de facture -->
    <h4>Lignes de facture</h4>
    <div id="lignesContainer">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Qté acceptée</th>
                        <th>Qté déjà facturée</th>
                        <th>Qté facturable</th>
                        <th>Qté facturée <span class="text-danger">*</span></th>
                        <th>Prix unitaire <span class="text-danger">*</span></th>
                        <th>TVA %</th>
                        <th>Remise %</th>
                        <th>Montant HT</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="lignesBody">
                    <!-- Lignes chargées via AJAX si BC sélectionné, ou saisie libre -->
                    <tr class="ligne-saisie-libre" style="display: none;">
                        <td>
                            <select name="lignes[0][article_id]" class="form-control article-select" required>
                                <option value="">-- Article --</option>
                                <?php
                                $articles = model('App\Models/ArticleModel')->where('actif', 1)->orderBy('libelle')->findAll();
                                foreach($articles as $a): ?>
                                <option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>—</td>
                        <td>—</td>
                        <td>—</td>
                        <td><input type="number" name="lignes[0][quantite]" class="form-control" min="1" value="1" required></td>
                        <td><input type="number" step="0.01" name="lignes[0][prix_unitaire]" class="form-control" min="0" value="0" required></td>
                        <td><input type="number" step="0.01" name="lignes[0][taux_tva]" class="form-control" value="20" required></td>
                        <td><input type="number" step="0.01" name="lignes[0][remise_pourcent]" class="form-control" value="0"></td>
                        <td class="montant-ht">0.00</td>
                        <td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="8" class="text-right">Total HT</th>
                        <th class="text-right" id="totalHT">0.00</th>
                        <th></th>
                    </tr>
                    <tr>
                        <th colspan="8" class="text-right">Total TVA</th>
                        <th class="text-right" id="totalTVA">0.00</th>
                        <th></th>
                    </tr>
                    <tr>
                        <th colspan="8" class="text-right">Total TTC</th>
                        <th class="text-right" id="totalTTC"><strong>0.00</strong></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div id="messageBC" class="alert alert-info" style="display: none;"></div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary" id="btnCreerFacture">
            <i class="fa fa-save"></i> Créer la facture
        </button>
        <button type="button" class="btn btn-default" id="btnAjouterLigne" style="display: none;">
            <i class="fa fa-plus"></i> Ajouter ligne (saisie libre)
        </button>
        <a href="/facture" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    var ligneIndex = 0;
    var bcChargé = false;

    // Charger lignes BC quand BC sélectionné
    $('#selectBC').on('change', function() {
        var bcId = $(this).val();
        var fournisseurId = $('#selectFournisseur').val();

        if (!bcId) {
            // Mode saisie libre
            $('#lignesBody').html('');
            ajouterLigneLibre();
            $('#btnAjouterLigne').show();
            $('#messageBC').hide();
            bcChargé = false;
            return;
        }

        if (!fournisseurId) {
            alert('Sélectionnez d\'abord le fournisseur');
            $(this).val('');
            return;
        }

        // Vérifier cohérence fournisseur
        var optionFournisseur = $('#selectBC option:selected').data('fournisseur');
        if (optionFournisseur && optionFournisseur != fournisseurId) {
            alert('Ce BC appartient à un autre fournisseur');
            $(this).val('');
            return;
        }

        // Charger les lignes via AJAX
        $.get('/facture/lignes_bc/' + bcId, function(response) {
            if (response.status === 'success') {
                afficherLignesBC(response);
                bcChargé = true;
                $('#btnAjouterLigne').hide();
            } else {
                alert('Erreur: ' + response.message);
            }
        }, 'json').fail(function() {
            alert('Erreur de chargement du BC');
        });
    });

    // Filtrer BC selon fournisseur
    $('#selectFournisseur').on('change', function() {
        var fournisseurId = $(this).val();
        $('#selectBC option').each(function() {
            var f = $(this).data('fournisseur');
            if (!f || f == fournisseurId || $(this).val() === '') {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
        // Réinitialiser BC si plus compatible
        if ($('#selectBC').val() && $('#selectBC option:selected').data('fournisseur') != fournisseurId) {
            $('#selectBC').val('').trigger('change');
        }
    });

    function afficherLignesBC(response) {
        var lignes = response.lignes;
        var bc = response.bc;
        var html = '';

        $('#messageBC').html('<strong>BC chargé :</strong> ' + bc.reference + ' - ' + (bc.fournisseur_nom || '') + ' - ' + lignes.length + ' ligne(s)').show();

        $.each(lignes, function(i, l) {
            var facturable = l.qte_facturable;
            if (facturable <= 0) return true; // Skip lignes déjà toutes facturées

            var prix = l.prix_unitaire;
            var tauxTva = l.taux_tva_fige;
            var montantHT = facturable * prix;

            html += '<tr data-bcl-id="' + l.id + '" data-article-id="' + l.article_id + '">';
            html += '<td><strong>' + escapeHtml(l.designation) + '</strong><br><small class="text-muted">' + escapeHtml(l.reference) + '</small>';
            html += '<input type="hidden" name="lignes[' + i + '][article_id]" value="' + l.article_id + '">';
            html += '</td>';
            html += '<td>' + numberFormat(l.qte_acceptee) + '</td>';
            html += '<td>' + numberFormat(l.qte_deja_facturee) + '</td>';
            html += '<td><strong class="text-success">' + numberFormat(facturable) + '</strong></td>';
            html += '<td><input type="number" name="lignes[' + i + '][quantite]" class="form-control qte-facturee" min="0" max="' + facturable + '" value="' + facturable + '" required></td>';
            html += '<td><input type="number" step="0.01" name="lignes[' + i + '][prix_unitaire]" class="form-control prix-unitaire" value="' + prix + '" required readonly title="Prix figé du BC"></td>';
            html += '<td><input type="number" step="0.01" name="lignes[' + i + '][taux_tva]" class="form-control taux-tva" value="' + tauxTva + '" required readonly title="Taux TVA figé du BC"></td>';
            html += '<td><input type="number" step="0.01" name="lignes[' + i + '][remise_pourcent]" class="form-control remise" value="0"></td>';
            html += '<td class="montant-ht">' + numberFormat(montantHT, 2) + '</td>';
            html += '<td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne" title="Retirer cette ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>';
            html += '</tr>';
        });

        if (html === '') {
            html = '<tr><td colspan="10" class="text-center text-muted">Toutes les lignes de ce BC sont déjà entièrement facturées</td></tr>';
        }

        $('#lignesBody').html(html);
        calculerTotaux();
    }

    function ajouterLigneLibre() {
        var i = ligneIndex++;
        var html = '<tr class="ligne-libre" data-index="' + i + '">';
        html += '<td><select name="lignes[' + i + '][article_id]" class="form-control article-select" required>';
        html += '<option value="">-- Article --</option>';
        <?php foreach($articles as $a): ?>
        html += '<option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>';
        <?php endforeach; ?>
        html += '</select></td>';
        html += '<td>—</td><td>—</td><td>—</td>';
        html += '<td><input type="number" name="lignes[' + i + '][quantite]" class="form-control qte-facturee" min="1" value="1" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + i + '][prix_unitaire]" class="form-control prix-unitaire" min="0" value="0" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + i + '][taux_tva]" class="form-control taux-tva" value="20" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + i + '][remise_pourcent]" class="form-control remise" value="0"></td>';
        html += '<td class="montant-ht">0.00</td>';
        html += '<td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>';
        html += '</tr>';
        $('#lignesBody').append(html);
        updateArticleSelect();
    }

    // Supprimer ligne
    $(document).on('click', '.btn-remove-ligne', function() {
        $(this).closest('tr').remove();
        calculerTotaux();
    });

    // Changement article (saisie libre) -> proposer prix référence
    $(document).on('change', '.article-select', function() {
        var $select = $(this);
        var prix = $select.find('option:selected').data('prix');
        if (prix) {
            $select.closest('tr').find('.prix-unitaire').val(prix);
        }
        calculerTotaux();
    });

    // Recalcul montant ligne
    $(document).on('input', '.qte-facturee, .prix-unitaire, .taux-tva, .remise', function() {
        calculerLigne($(this).closest('tr'));
        calculerTotaux();
    });

    function calculerLigne($row) {
        var qte = parseFloat($row.find('.qte-facturee').val()) || 0;
        var prix = parseFloat($row.find('.prix-unitaire').val()) || 0;
        var remise = parseFloat($row.find('.remise').val()) || 0;
        var montantHT = qte * prix * (1 - remise / 100);
        $row.find('.montant-ht').text(numberFormat(montantHT, 2));
    }

    function calculerTotaux() {
        var totalHT = 0;
        var totalTVA = 0;
        var totalTTC = 0;

        $('#lignesBody tr').each(function() {
            var $row = $(this);
            var qte = parseFloat($row.find('.qte-facturee').val()) || 0;
            var prix = parseFloat($row.find('.prix-unitaire').val()) || 0;
            var taux = parseFloat($row.find('.taux-tva').val()) || 0;
            var remise = parseFloat($row.find('.remise').val()) || 0;

            if (qte > 0 && prix > 0) {
                var ht = qte * prix * (1 - remise / 100);
                var tva = ht * taux / 100;
                totalHT += ht;
                totalTVA += tva;
                totalTTC += ht + tva;
            }
        });

        $('#totalHT').text(numberFormat(totalHT, 2));
        $('#totalTVA').text(numberFormat(totalTVA, 2));
        $('#totalTTC').html('<strong>' + numberFormat(totalTTC, 2) + '</strong>');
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

    function updateArticleSelect() {
        // Nothing special needed
    }

    // Si BC pré-sélectionné dans l'URL, le charger
    <?php if ($bcId): ?>
    setTimeout(function() {
        $('#selectBC').trigger('change');
    }, 100);
    <?php endif; ?>
});
</script>

<?= $this->endSection() ?>
