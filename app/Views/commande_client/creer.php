<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvelle commande client']) ?>

<h2>Créer une nouvelle commande client</h2>

<?php if (!empty($devis)): ?>
<div class="alert alert-info">
    <strong>Création depuis devis #<?= $devis['id'] ?> :</strong> <?= esc($devis['reference']) ?>
    <br>Client : <?= esc($devis['client_nom'] ?? '—') ?>
    <br>Date validité : <?= date('d/m/Y', strtotime($devis['date_validite'])) ?>
</div>
<?php endif; ?>

<form id="formCommande" method="post" action="/commande_client/store">
    <?= csrf_field() ?>
    <input type="hidden" name="devis_id" value="<?= $devisId ?? '' ?>">
    <input type="hidden" name="utilisateur_id" value="<?= $currentUser['id'] ?? '' ?>">

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Client <span class="text-danger">*</span></label>
                <select name="client_id" class="form-control" required <?= !empty($devis) ? 'disabled' : '' ?>>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($clients as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (!empty($devis) && $devis['client_id'] == $c['id']) ? 'selected' : '' ?>>
                        <?= esc($c['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($devis)): ?>
                <input type="hidden" name="client_id" value="<?= $devis['client_id'] ?>">
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date commande <span class="text-danger">*</span></label>
                <input type="date" name="date_commande" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date livraison souhaitée</label>
                <input type="date" name="date_livraison_souhaitee" class="form-control" value="<?= !empty($devis) ? date('Y-m-d', strtotime($devis['date_validite'])) : date('Y-m-d', strtotime('+15 days')) ?>">
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Commentaire</label>
        <textarea name="commentaire" class="form-control" rows="3" placeholder="Instructions livraison, conditions..."></textarea>
    </div>

    <h4>Lignes de commande</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Stock dispo</th>
                    <th>Qté</th>
                    <th>Prix unitaire</th>
                    <th>Remise %</th>
                    <th>TVA %</th>
                    <th>Montant HT</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="lignesBody">
                <?php if (!empty($lignesDevis)): ?>
                    <?php foreach($lignesDevis as $i => $l): ?>
                    <tr class="ligne-commande" data-index="<?= $i ?>">
                        <td>
                            <strong><?= esc($l['designation']) ?></strong><br>
                            <small class="text-muted"><?= esc($l['code']) ?></small>
                            <input type="hidden" name="lignes[<?= $i ?>][article_id]" value="<?= $l['article_id'] ?>">
                        </td>
                        <td>
                            <span class="badge badge-info" id="stock_dispo_<?= $l['article_id'] ?>">Chargement...</span>
                        </td>
                        <td>
                            <input type="number" name="lignes[<?= $i ?>][quantite]" class="form-control" min="1" value="<?= $l['quantite'] ?>" required>
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lignes[<?= $i ?>][prix_unitaire]" class="form-control prix-unitaire" min="0" value="<?= $l['prix_unitaire'] ?>" required>
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lignes[<?= $i ?>][remise_pourcent]" class="form-control remise" value="<?= $l['remise_pourcent'] ?? 0 ?>" min="0" max="100">
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lignes[<?= $i ?>][taux_tva]" class="form-control taux-tva" value="<?= $l['taux_tva'] ?? 20 ?>" required min="0" max="100">
                        </td>
                        <td class="montant-ht text-right">0.00</td>
                        <td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr class="ligne-commande" data-index="0">
                        <td>
                            <select name="lignes[0][article_id]" class="form-control article-select" required>
                                <option value="">-- Article --</option>
                                <?php foreach($articles as $a): ?>
                                <option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>" data-tva="20"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><span class="badge badge-info" id="stock_dispo_new_0">Chargement...</span></td>
                        <td><input type="number" name="lignes[0][quantite]" class="form-control" min="1" value="1" required></td>
                        <td><input type="number" step="0.01" name="lignes[0][prix_unitaire]" class="form-control prix-unitaire" min="0" value="0" required></td>
                        <td><input type="number" step="0.01" name="lignes[0][remise_pourcent]" class="form-control remise" value="0" min="0" max="100"></td>
                        <td><input type="number" step="0.01" name="lignes[0][taux_tva]" class="form-control taux-tva" value="20" required min="0" max="100"></td>
                        <td class="montant-ht text-right">0.00</td>
                        <td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-right">Total HT</th>
                    <th class="text-right" id="totalHT">0.00</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="6" class="text-right">Total TVA</th>
                    <th class="text-right" id="totalTVA">0.00</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="6" class="text-right">Total TTC</th>
                    <th class="text-right" id="totalTTC"><strong>0.00</strong></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Créer la commande (réserve le stock)
        </button>
        <button type="button" class="btn btn-default" id="btnAjouterLigne">
            <i class="fa fa-plus"></i> Ajouter ligne
        </button>
        <a href="/commande_client" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    var ligneIndex = <?= !empty($lignesDevis) ? count($lignesDevis) : 1 ?>;
    var stockCache = {};

    // Charger stock dispo pour tous les articles au démarrage
    function chargerStockDispo() {
        var articleIds = [];
        $('.article-select').each(function() {
            var val = $(this).val();
            if (val) articleIds.push(val);
        });
        $('#lignesBody select[name$="[article_id]"]').each(function() {
            var val = $(this).val();
            if (val) articleIds.push(val);
        });

        // Dédupliquer
        articleIds = [...new Set(articleIds)];

        if (articleIds.length > 0) {
            $.post('/stock/api/disponible', {article_ids: articleIds}, function(response) {
                if (response.status === 'success') {
                    stockCache = response.data;
                    afficherStockDispo();
                }
            }, 'json');
        }
    }

    function afficherStockDispo() {
        $('#lignesBody tr').each(function() {
            var $row = $(this);
            var articleId = $row.find('select[name$="[article_id]"]').val() || $row.find('input[name$="[article_id]"]').val();
            if (articleId && stockCache[articleId] !== undefined) {
                var dispo = stockCache[articleId];
                var badgeClass = dispo > 0 ? 'badge-success' : 'badge-danger';
                $row.find('[id^="stock_dispo"]').html('<span class="badge ' + badgeClass + '">' + dispo + '</span>');
            }
        });
    }

    // Au chargement
    chargerStockDispo();

    // Ajouter une ligne
    $('#btnAjouterLigne').on('click', function() {
        var html = '<tr class="ligne-commande" data-index="' + ligneIndex + '">';
        html += '<td>';
        html += '<select name="lignes[' + ligneIndex + '][article_id]" class="form-control article-select" required>';
        html += '<option value="">-- Article --</option>';
        <?php foreach($articles as $a): ?>
        html += '<option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>" data-tva="20"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>';
        <?php endforeach; ?>
        html += '</select>';
        html += '</td>';
        html += '<td><span class="badge" id="stock_dispo_new_' + ligneIndex + '">Chargement...</span></td>';
        html += '<td><input type="number" name="lignes[' + ligneIndex + '][quantite]" class="form-control" min="1" value="1" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][prix_unitaire]" class="form-control prix-unitaire" min="0" value="0" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][remise_pourcent]" class="form-control remise" value="0" min="0" max="100"></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][taux_tva]" class="form-control taux-tva" value="20" required min="0" max="100"></td>';
        html += '<td class="montant-ht text-right">0.00</td>';
        html += '<td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>';
        html += '</tr>';
        $('#lignesBody').append(html);
        ligneIndex++;
        chargerStockDispo();
    });

    // Supprimer une ligne
    $(document).on('click', '.btn-remove-ligne', function() {
        if ($('#lignesBody tr').length <= 1) {
            alert('Au moins une ligne est requise');
            return;
        }
        $(this).closest('tr').remove();
        calculerTotaux();
    });

    // Changement article -> proposer prix référence + stock
    $(document).on('change', '.article-select', function() {
        var $select = $(this);
        var option = $select.find('option:selected');
        var prix = option.data('prix');
        var tva = option.data('tva');
        if (prix) {
            $select.closest('tr').find('.prix-unitaire').val(prix);
        }
        if (tva) {
            $select.closest('tr').find('.taux-tva').val(tva);
        }
        // Mettre à jour stock dispo pour cette ligne
        var articleId = $select.val();
        if (articleId && stockCache[articleId] !== undefined) {
            var dispo = stockCache[articleId];
            var badgeClass = dispo > 0 ? 'badge-success' : 'badge-danger';
            $select.closest('tr').find('[id^="stock_dispo"]').html('<span class="badge ' + badgeClass + '">' + dispo + '</span>');
        }
        calculerTotaux();
    });

    // Recalcul montant ligne
    $(document).on('input', '.ligne-commande input', function() {
        calculerLigne($(this).closest('tr'));
        calculerTotaux();
    });

    function calculerLigne($row) {
        var qte = parseFloat($row.find('[name$="[quantite]"]').val()) || 0;
        var prix = parseFloat($row.find('[name$="[prix_unitaire]"]').val()) || 0;
        var remise = parseFloat($row.find('[name$="[remise_pourcent]"]').val()) || 0;
        var taux = parseFloat($row.find('[name$="[taux_tva]"]').val()) || 0;

        var ht = qte * prix * (1 - remise / 100);
        var tva = ht * taux / 100;
        var ttc = ht + tva;

        $row.find('.montant-ht').text(numberFormat(ht, 2));
    }

    function calculerTotaux() {
        var totalHT = 0, totalTVA = 0, totalTTC = 0;
        $('#lignesBody tr').each(function() {
            var $row = $(this);
            var qte = parseFloat($row.find('[name$="[quantite]"]').val()) || 0;
            var prix = parseFloat($row.find('[name$="[prix_unitaire]"]').val()) || 0;
            var remise = parseFloat($row.find('[name$="[remise_pourcent]"]').val()) || 0;
            var taux = parseFloat($row.find('[name$="[taux_tva]"]').val()) || 0;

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

    // Validation avant soumission
    $('#formCommande').on('submit', function(e) {
        var ok = true;
        $('#lignesBody tr').each(function() {
            var $row = $(this);
            var qte = parseInt($row.find('[name$="[quantite]"]').val()) || 0;
            var articleId = $row.find('select[name$="[article_id]"]').val() || $row.find('input[name$="[article_id]"]').val();
            if (qte <= 0 || !articleId) {
                alert('Chaque ligne doit avoir un article et une quantité > 0');
                ok = false;
                return false;
            }
            // Vérifier stock dispo
            if (articleId && stockCache[articleId] !== undefined) {
                if (qte > stockCache[articleId]) {
                    if (!confirm('Attention : quantité demandée (' + qte + ') > stock disponible (' + stockCache[articleId] + ') pour cet article. Continuer ?')) {
                        ok = false;
                        return false;
                    }
                }
            }
        });
        if (!ok) e.preventDefault();
    });
});
</script>

<?= $this->endSection() ?>
