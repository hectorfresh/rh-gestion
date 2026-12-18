<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvelle demande d\'achat']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Nouvelle demande d'achat</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/demande_achat" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
    </div>
</div>

<?php if(session()->getFlashdata('error')): ?>
<div class="alert alert-danger">
    <?= session()->getFlashdata('error') ?>
</div>
<?php endif; ?>

<form method="post" action="/demande_achat">
    <?= csrf_field() ?>
    <div class="panel panel-default">
        <div class="panel-heading">Informations de la demande</div>
        <div class="panel-body">
            <div class="form-group">
                <label>Département <span class="text-danger">*</span></label>
                <select name="departement_id" class="form-control" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($departements as $d): ?>
                    <option value="<?= $d['id'] ?>"><?= esc($d['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Urgence <span class="text-danger">*</span></label>
                <select name="urgence" class="form-control" required>
                    <option value="0">Non</option>
                    <option value="1">OUI</option>
                </select>
            </div>

            <div class="form-group">
                <label>Justification <span class="text-danger">*</span></label>
                <textarea name="justification" class="form-control" rows="3" required></textarea>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">Lignes d'achat</div>
        <div class="panel-body">
            <p>Sélectionner des articles et quantités.</p>
            <div class="table-responsive">
                <table class="table table-bordered" id="lignesTable">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Référence</th>
                            <th>Quantité</th>
                            <th>Unité</th>
                            <th>Prix unitaire</th>
                            <th>Total</th>
                            <th>Action</th>
                        </thead>
                        <tbody>
                        <!-- Lignes seront ajoutées dynamiquement -->
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="alert alert-info">
                <strong>Règles :</strong> Pour chaque ligne, quantité > 0. Le montant estimé est calculé automatiquement (Σ qté × prix_reference).
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">Montant estimé</div>
        <div class="panel-body">
            <p>Montant estimé : <strong id="montantEstime">0</strong> Ar</p>
            <p>Base : Σ (quantité × prix_reference article)</p>
        </div>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="glyphicon glyphicon-ok"></i> Créer la demande
        </button>
        <a href="/demande_achat" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    // Charger les articles et mise à jour du montant
    function chargerArticles() {
        $.ajax({
            url: '/article/index', // ou une API dédiée
            type: 'GET',
            success: function(data) {
                // Cette partie dépend de votre API d'articles
                // Pour l'instant, on affiche un message
                $('#montantEstime').text('0');
            }
        });
    }

    // Calculer le montant estimé quand les quantités changent
    $('#lignesTable').on('change', '.qte', function() {
        var total = 0;
        $('.qte').each(function() {
            var qte = parseInt($(this).val()) || 0;
            var prix = parseFloat($(this).data('prix') || 0);
            total += qte * prix;
        });
        $('#montantEstime').text(total.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 0}));
    });

    chargerArticles();
});
</script>

<?= $this->endSection() ?>
