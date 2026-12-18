<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Affecter paiement #' . $paiement['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Répartir le paiement #<?= $paiement['id'] ?></h2>
        <small>Fournisseur: <?= esc($paiement['fournisseur']['nom'] ?? '—') ?> | Montant total: <?= number_format($paiement['montant'], 2, ',', ' ') ?> | <strong class="text-warning">Non affecté: <?= number_format($paiement['montant_non_affecte'] ?? 0, 2, ',', ' ') ?></strong></small>
    </div>
    <div class="col-md-4 text-right">
        <a href="/paiement/show/<?= $paiement['id'] ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Détail</a>
    </div>
</div>

<form id="formAffectation" method="post" action="/paiement/store_affectation/<?= $paiement['id'] ?>
    <?= csrf_field() ?>">
    <div class="alert alert-info">
        <i class="fa fa-info-circle"></i> Répartissez le montant non affecté (<strong id="montantDispo"><?= number_format($paiement['montant_non_affecte'] ?? 0, 2, ',', ' ') ?></strong>) sur les factures à payer.
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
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
                <?php foreach($factures as $f):
                    $reste = (float) ($f['reste_a_payer'] ?? 0);
                    if ($reste <= 0.01) continue;
                ?>
                <tr data-facture-id="<?= $f['id'] ?>" data-reste="<?= $reste ?>">
                    <td>
                        <a href="/facture/show/<?= $f['id'] ?>"><?= esc($f['numero_facture']) ?></a>
                    </td>
                    <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                    <td><?= date('d/m/Y', strtotime($f['date_echeance'])) ?></td>
                    <td class="text-right"><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></td>
                    <td class="text-right"><?= number_format($f['avoirs'] ?? 0, 2, ',', ' ') ?></td>
                    <td class="text-right"><?= number_format($f['paye'] ?? 0, 2, ',', ' ') ?></td>
                    <td class="text-right text-danger"><strong><?= number_format($reste, 2, ',', ' ') ?></strong></td>
                    <td>
                        <input type="number" step="0.01" name="montant" class="form-control montant-affectation"
                               min="0" max="<?= $reste ?>" value="0" data-reste="<?= $reste ?>" required>
                        <input type="hidden" name="facture_id" value="<?= $f['id'] ?>">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-sitemap"></i> Appliquer l'affectation
        </button>
        <a href="/paiement/show/<?= $paiement['id'] ?>" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    var montantDispo = parseFloat($('#montantDispo').text().replace(/\s/g, '').replace(',', '.'));

    // Mise à jour dynamique des max
    $('.montant-affectation').on('input', function() {
        var totalAffecte = 0;
        $('.montant-affectation').each(function() {
            totalAffecte += parseFloat($(this).val()) || 0;
        });

        var restant = montantDispo - totalAffecte;
        $('#montantDispo').text(numberFormat(Math.max(0, restant), 2))
            .toggleClass('text-danger', restant < -0.01)
            .toggleClass('text-success', restant >= -0.01);

        // Ajuster max de chaque input
        $('.montant-affectation').each(function() {
            var maxReste = parseFloat($(this).data('reste')) || 0;
            var currentVal = parseFloat($(this).val()) || 0;
            var otherTotal = totalAffecte - currentVal;
            var maxPossible = Math.min(maxReste, Math.max(0, montantDispo - otherTotal));
            $(this).attr('max', maxPossible.toFixed(2));
        });
    });

    // Validation
    $('#formAffectation').on('submit', function(e) {
        var totalAffecte = 0;
        var ok = true;

        $('.montant-affectation').each(function() {
            var val = parseFloat($(this).val()) || 0;
            var max = parseFloat($(this).attr('max')) || 0;
            totalAffecte += val;

            if (val > max + 0.01) {
                alert('Montant dépasse le reste à payer sur cette facture (max: ' + numberFormat(max, 2) + ')');
                $(this).focus();
                ok = false;
                return false;
            }
        });

        if (totalAffecte > montantDispo + 0.01) {
            alert('Total affectations (' + numberFormat(totalAffecte, 2) + ') dépasse le montant disponible (' + numberFormat(montantDispo, 2) + ')');
            ok = false;
        }

        if (!ok) e.preventDefault();
    });

    function numberFormat(n, decimals = 0) {
        if (decimals > 0) {
            return n.toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }
        return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
});
</script>

<?= $this->endSection() ?>
