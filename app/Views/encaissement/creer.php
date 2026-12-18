<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvel encaissement']) ?>

<h2>Enregistrer un encaissement client</h2>

<form id="formEncaissement" method="post" action="/encaissement/store">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Client <span class="text-danger">*</span></label>
                <select name="client_id" class="form-control" required id="selectClientEncaissement">
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($clients as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= esc($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Montant total de l'encaissement <span class="text-danger">*</span></label>
                <input type="number" step="0.01" name="montant" class="form-control" required min="0.01" id="montantTotalEncaissement">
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
                <label>Référence</label>
                <input type="text" name="reference" class="form-control" maxlength="100" placeholder="N° chèque, réf virement...">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Date d'encaissement <span class="text-danger">*</span></label>
                <input type="date" name="date_encaissement" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
    </div>

    <!-- Répartition sur factures -->
    <div id="repartitionSection" style="display: none;">
        <h4 class="mt-3">Répartition sur les factures à encaisser</h4>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> Répartissez le montant de l'encaissement (<strong id="montantTotalAffiche">0</strong>) sur les factures.
            Montant restant à répartir : <strong id="montantRestantRepartition" class="text-success">0</strong>
            <span id="alerteDepassement" class="text-danger pull-right" style="display:none;"><i class="fa fa-exclamation-triangle"></i> Dépassement !</span>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableRepartitionEncaissement">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Déjà encaissé</th>
                        <th>Reste à encaisser</th>
                        <th>Montant à affecter <span class="text-danger">*</span></th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Rempli dynamiquement -->
                </tbody>
            </table>
        </div>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Enregistrer l'encaissement
        </button>
        <button type="button" class="btn btn-default" id="btnToggleRepartition">
            <i class="fa fa-sitemap"></i> Ajouter répartition
        </button>
        <a href="/encaissement" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    var facturesParClient = {};
    var montantTotal = 0;

    // Charger factures quand client sélectionné
    $('#selectClientEncaissement').on('change', function() {
        var clientId = $(this).val();
        var $section = $('#repartitionSection');
        var $tbody = $('#tableRepartitionEncaissement tbody');

        if (!clientId) {
            $section.hide();
            $tbody.empty();
            return;
        }

        // Charger via AJAX
        $.get('/facture_client/api/a_encaisser/' + clientId, function(response) {
            if (response.status === 'success') {
                facturesParClient[clientId] = response.factures;
                afficherFacturesClient(clientId);
                $section.show();
            } else {
                $section.hide();
                $tbody.empty();
            }
        }, 'json').fail(function() {
            alert('Erreur de chargement');
        });
    });

    function afficherFacturesClient(clientId) {
        var factures = facturesParClient[clientId] || [];
        var $tbody = $('#tableRepartitionEncaissement tbody');
        var html = '';

        $.each(factures, function(i, f) {
            var reste = parseFloat(f.reste_a_encaisser) || 0;
            if (reste <= 0.01) return true;

            html += '<tr data-facture-id="' + f.id + '" data-reste="' + reste + '">';
            html += '<td>' + escapeHtml(f.reference) + '</td>';
            html += '<td>' + formatDate(f.date_facture) + '</td>';
            html += '<td>' + formatDate(f.date_echeance) + '</td>';
            html += '<td class="text-right">' + numberFormat(f.montant_ttc, 2) + '</td>';
            html += '<td class="text-right">' + numberFormat(f.total_encaisse, 2) + '</td>';
            html += '<td class="text-right text-danger"><strong>' + numberFormat(reste, 2) + '</strong></td>';
            html += '<td>';
            html += '<input type="hidden" name="affectations[' + i + '][facture_id]" value="' + f.id + '">';
            html += '<input type="number" step="0.01" name="affectations[' + i + '][montant]" class="form-control montant-affectation" min="0" max="' + reste + '" value="0" data-reste="' + reste + '">';
            html += '</td>';
            html += '</tr>';
        });

        if (html === '') {
            html = '<tr><td colspan="7" class="text-center text-muted">Toutes les factures de ce client sont soldées</td></tr>';
        }

        $tbody.html(html);
        updateRepartitionLimits();
    }

    // Surveillance montant total
    $('#montantTotalEncaissement').on('input', function() {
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
        $('#montantTotalAffiche').text(numberFormat(montantTotal, 2));
        $('#montantRestantRepartition').text(numberFormat(Math.max(0, restant), 2))
            .toggleClass('text-success', restant >= -0.01)
            .toggleClass('text-danger', restant < -0.01);
        $('#alerteDepassement').toggle(restant < -0.01);

        // Mettre à jour max de chaque input
        $('.montant-affectation').each(function() {
            var maxReste = parseFloat($(this).data('reste')) || 0;
            var currentVal = parseFloat($(this).val()) || 0;
            var otherTotal = totalAffecte - currentVal;
            var maxPossible = Math.min(maxReste, Math.max(0, montantTotal - otherTotal));
            $(this).attr('max', maxPossible.toFixed(2));
        });
    }

    // Toggle répartition
    $('#btnToggleRepartition').on('click', function() {
        $('#repartitionSection').toggle();
        if ($('#repartitionSection').is(':visible')) {
            updateRepartitionLimits();
        }
    });

    // Validation avant soumission
    $('#formEncaissement').on('submit', function(e) {
        var totalAffecte = 0;
        var ok = true;

        $('.montant-affectation').each(function() {
            var val = parseFloat($(this).val()) || 0;
            var max = parseFloat($(this).attr('max')) || 0;
            totalAffecte += val;

            if (val > max + 0.01) {
                alert('Affectation dépasse le reste à encaisser sur cette facture (max: ' + numberFormat(max, 2) + ')');
                $(this).focus();
                ok = false;
                return false;
            }
        });

        if (totalAffecte > montantTotal + 0.01) {
            alert('Total affectations (' + numberFormat(totalAffecte, 2) + ') dépasse le montant de l\'encaissement (' + numberFormat(montantTotal, 2) + ')');
            ok = false;
        }

        if (!ok) e.preventDefault();
    });

    // Si facture pré-sélectionnée
    <?php if (!empty($factureId)): ?>
    // On ne peut pas pré-sélectionner facilement car on charge par client
    // L'utilisateur devra sélectionner le client
    <?php endif; ?>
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
</script>

<?= $this->endSection() ?>
