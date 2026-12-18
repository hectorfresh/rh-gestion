<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouveau devis']) ?>

<h2>Créer un nouveau devis</h2>

<form id="formDevis" method="post" action="/devis/store">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Client <span class="text-danger">*</span></label>
                <select name="client_id" class="form-control" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($clients as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= esc($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date devis <span class="text-danger">*</span></label>
                <input type="date" name="date_devis" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date validité <span class="text-danger">*</span></label>
                <input type="date" name="date_validite" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Commentaire</label>
        <textarea name="commentaire" class="form-control" rows="3" placeholder="Notes internes..."></textarea>
    </div>

    <h4>Lignes de devis</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Qté</th>
                    <th>Prix unitaire</th>
                    <th>Remise %</th>
                    <th>TVA %</th>
                    <th>Montant HT</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="lignesBody">
                <!-- Une ligne par défaut -->
                <tr class="ligne-devis" data-index="0">
                    <td>
                        <select name="lignes[0][article_id]" class="form-control article-select" required>
                            <option value="">-- Article --</option>
                            <?php foreach($articles as $a): ?>
                            <option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>" data-tva="20"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" name="lignes[0][quantite]" class="form-control" min="1" value="1" required></td>
                    <td><input type="number" step="0.01" name="lignes[0][prix_unitaire]" class="form-control prix-unitaire" min="0" value="0" required></td>
                    <td><input type="number" step="0.01" name="lignes[0][remise_pourcent]" class="form-control remise" value="0" min="0" max="100"></td>
                    <td><input type="number" step="0.01" name="lignes[0][taux_tva]" class="form-control taux-tva" value="20" required min="0" max="100"></td>
                    <td class="montant-ht text-right">0.00</td>
                    <td><button type="button" class="btn btn-xs btn-danger btn-remove-ligne"> <i class="fa fa-trash"></i> Ouvrir </button></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-right">Total HT</th>
                    <th class="text-right" id="totalHT">0.00</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="5" class="text-right">Total TVA</th>
                    <th class="text-right" id="totalTVA">0.00</th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="5" class="text-right">Total TTC</th>
                    <th class="text-right" id="totalTTC"><strong>0.00</strong></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Enregistrer le devis
        </button>
        <button type="button" class="btn btn-default" id="btnAjouterLigne">
            <i class="fa fa-plus"></i> Ajouter ligne
        </button>
        <a href="/devis" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    var ligneIndex = 1;

    // Ajouter une ligne
    $('#btnAjouterLigne').on('click', function() {
        var html = '<tr class="ligne-devis" data-index="' + ligneIndex + '">';
        html += '<td>';
        html += '<select name="lignes[' + ligneIndex + '][article_id]" class="form-control article-select" required>';
        html += '<option value="">-- Article --</option>';
        <?php foreach($articles as $a): ?>
        html += '<option value="<?= $a['id'] ?>" data-prix="<?= $a['prix_reference'] ?>" data-tva="20"><?= esc($a['code'] . ' - ' . $a['libelle']) ?></option>';
        <?php endforeach; ?>
        html += '</select>';
        html += '</td>';
        html += '<td><input type="number" name="lignes[' + ligneIndex + '][quantite]" class="form-control" min="1" value="1" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][prix_unitaire]" class="form-control prix-unitaire" min="0" value="0" required></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][remise_pourcent]" class="form-control remise" value="0" min="0" max="100"></td>';
        html += '<td><input type="number" step="0.01" name="lignes[' + ligneIndex + '][taux_tva]" class="form-control taux-tva" value="20" required min="0" max="100"></td>';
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
    $(document).on('input', '.ligne-devis input', function() {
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
});
</script>

<?= $this->endSection() ?>
