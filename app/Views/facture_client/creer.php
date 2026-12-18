<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvelle facture client']) ?>

<h2>Créer une facture client</h2>

<?php if (!empty($commande)): ?>
<div class="alert alert-info">
    <strong>Création depuis commande #<?= $commande['id'] ?> :</strong> <?= esc($commande['reference']) ?>
    <br>Client : <?= esc($commande['client_nom'] ?? '—') ?>
    <br>Statut : <?= $commande['statut'] ?>
</div>
<?php endif; ?>

<form id="formFacture" method="post" action="/facture_client/store">
    <?= csrf_field() ?>
    <input type="hidden" name="utilisateur_id" value="<?= $currentUser['id'] ?>">
    <?php if (!empty($commandeClientId)): ?>
    <input type="hidden" name="commande_client_id" value="<?= $commandeClientId ?>">
    <?php endif; ?>
    <?php if (!empty($livraisonClientId)): ?>
    <input type="hidden" name="livraison_client_id" value="<?= $livraisonClientId ?>">
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Client <span class="text-danger">*</span></label>
                <select name="client_id" class="form-control" required <?= !empty($commande) ? 'disabled' : '' ?>>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($clients as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (!empty($commande) && $commande['client_id'] == $c['id']) ? 'selected' : '' ?>>
                        <?= esc($c['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($commande)): ?>
                <input type="hidden" name="client_id" value="<?= $commande['client_id'] ?>">
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date facture <span class="text-danger">*</span></label>
                <input type="date" name="date_facture" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date échéance <span class="text-danger">*</span></label>
                <input type="date" name="date_echeance" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Commentaire</label>
        <textarea name="commentaire" class="form-control" rows="3" placeholder="Notes, conditions..."></textarea>
    </div>

    <h4>Lignes de facture</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Qté livrée</th>
                    <th>Qté déjà facturée</th>
                    <th>Qté facturable</th>
                    <th>Qté facturée <span class="text-danger">*</span></th>
                    <th>Prix unitaire</th>
                    <th>Remise %</th>
                    <th>TVA %</th>
                    <th>Montant HT</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="lignesBody">
                <?php if (!empty($lignesFacturables)): ?>
                    <?php foreach($lignesFacturables as $i => $l):
                        $facturable = max(0, (int)$l['quantite_livree'] - (int)$l['quantite_facturee']);
                    ?>
                    <tr class="ligne-facture" data-index="<?= $i ?>">
                        <td>
                            <strong><?= esc($l['designation']) ?></strong><br>
                            <small class="text-muted"><?= esc($l['code']) ?></small>
                            <input type="hidden" name="lignes[<?= $i ?>][article_id]" value="<?= $l['article_id'] ?>">
                            <input type="hidden" name="lignes[<?= $i ?>][commande_client_ligne_id]" value="<?= $l['id'] ?>">
                        </td>
                        <td><?= number_format($l['quantite_livree'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($l['quantite_facturee'], 0, ' ', ' ') ?></td>
                        <td><strong class="text-success"><?= number_format($facturable, 0, ' ', ' ') ?></strong></td>
                        <td>
                            <input type="number"
                                   name="lignes[<?= $i ?>][quantite]"
                                   class="form-control qte-facturee"
                                   min="0" max="<?= $facturable ?>"
                                   value="<?= $facturable ?>" required>
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lignes[<?= $i ?>][prix_unitaire]" class="form-control prix-unitaire" min="0" value="<?= $l['prix_unitaire'] ?>" required readonly>
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lignes[<?= $i ?>][remise_pourcent]" class="form-control remise" value="<?= $l['remise_pourcent'] ?? 0 ?>" min="0" max="100">
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lignes[<?= $i ?>][taux_tva]" class="form-control taux-tva" value="<?= $l['taux_tva'] ?? 20 ?>" required readonly>
                        </td>
                        <td class="montant-ht text-right">0.00</td>
                        <td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr class="ligne-facture" data-index="0">
                        <td>
                            <select name="lignes[0][article_id]" class="form-control article-select" required>
                                <option value="">-- Article --</option>
                                <?php foreach($articles ?? [] as $a): ?>
                                <option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>" data-tva="20"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>—</td>
                        <td>—</td>
                        <td>—</td>
                        <td><input type="number" name="lignes[0][quantite]" class="form-control qte-facturee" min="1" value="1" required></td>
                        <td><input type="number" step="0.01" name="lignes[0][prix_unitaire]" class="form-control prix-unitaire" min="0" value="0" required></td>
                        <td><input type="number" step="0.01" name="lignes[0][remise_pourcent]" class="form-control remise" value="0" min="0" max="100"></td>
                        <td><input type="number" step="0.01" name="lignes[0][taux_tva]" class="form-control taux-tva" value="20" required></td>
                        <td class="montant-ht text-right">0.00</td>
                        <td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>
                    </tr>
                <?php endif; ?>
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

    <div class="alert alert-info">
        <i class="fa fa-info-circle"></i> <strong>Note :</strong> Les prix et taux TVA sont figés historiquement sur les lignes de facture.
        Si création depuis livraison, les quantités facturables = livrées - déjà facturées.
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Créer la facture
        </button>
        <button type="button" class="btn btn-default" id="btnAjouterLigne" style="display: <?= !empty($lignesFacturables) ? 'none' : 'inline-block' ?>">
            <i class="fa fa-plus"></i> Ajouter ligne (saisie libre)
        </button>
        <a href="/facture_client" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    var ligneIndex = <?= !empty($lignesFacturables) ? count($lignesFacturables) : 1 ?>;

    // Ajouter une ligne (mode saisie libre)
    $('#btnAjouterLigne').on('click', function() {
        var html = '<tr class="ligne-facture" data-index="' + ligneIndex + '">';
        html += '<td>';
        html += '<select name="lignes[' + ligneIndex + '][article_id]" class="form-control article-select" required>';
        html += '<option value="">-- Article --</option>';
        <?php if (isset($articles)): foreach($articles as $a): ?>
        html += '<option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>" data-tva="20"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>';
        <?php endforeach; endif; ?>
        html += '</select>';
        html += '</td>';
        html += '<td>—</td><td>—</td><td>—</td>';
        html += '<td><input type="number" name="lignes[' + ligneIndex + '][quantite]" class="form-control qte-facturee" min="1" value="1" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][prix_unitaire]" class="form-control prix-unitaire" min="0" value="0" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][remise_pourcent]" class="form-control remise" value="0" min="0" max="100"></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][taux_tva]" class="form-control taux-tva" value="20" required></td>';
        html += '<td class="montant-ht text-right">0.00</td>';
        html += '<td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>';
        html += '</tr>';
        $('#lignesBody').append(html);
        ligneIndex++;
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

    // Changement article -> proposer prix référence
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
        calculerTotaux();
    });

    // Recalcul montant ligne
    $(document).on('input', '.ligne-facture input', function() {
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
    $('#formFacture').on('submit', function(e) {
        var ok = true;
        $('#lignesBody tr').each(function() {
            var qte = parseFloat($(this).find('[name$="[quantite]"]').val()) || 0;
            var articleId = $(this).find('select[name$="[article_id]"]').val() || $(this).find('input[name$="[article_id]"]').val();
            if (qte <= 0 || !articleId) {
                alert('Chaque ligne doit avoir un article et une quantité > 0');
                ok = false;
                return false;
            }
        });
        if (!ok) e.preventDefault();
    });

    // Calcul initial
    calculerTotaux();
});
</script>

<?= $this->endSection() ?>
