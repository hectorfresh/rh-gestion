<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvelle réclamation']) ?>

<h2>Créer une réclamation</h2>

<?php if (!empty($receptionLigne)): ?>
<div class="alert alert-info">
    <strong>Ligne de réception concernée :</strong>
    <?= esc($receptionLigne['designation']) ?> (Ref: <?= esc($receptionLigne['reference']) ?>)
    <br>
    <strong>BC :</strong> #<?= $receptionLigne['bon_commande_id'] ?> |
    <strong>Reçue :</strong> <?= $receptionLigne['quantite_recue'] ?> |
    <strong>Acceptée :</strong> <?= $receptionLigne['quantite_acceptee'] ?> |
    <strong>Refusée :</strong> <?= $receptionLigne['quantite_refusee'] ?>
</div>
<?php endif; ?>

<form id="formReclamation" method="post" action="/reclamation/store">
    <?= csrf_field() ?>
    <input type="hidden" name="bc_id" value="<?= $receptionLigne['bon_commande_id'] ?? '' ?>">
    <input type="hidden" name="bc_ligne_id" value="<?= $receptionLigne['article_id'] ?? '' ?>">
    <input type="hidden" name="reception_ligne_id" value="<?= $receptionLigneId ?? '' ?>">

    <div class="form-group">
        <label>Type de réclamation <span class="text-danger">*</span></label>
        <select name="type" class="form-control" required id="typeReclamation">
            <option value="">-- Sélectionner --</option>
            <option value="DOMMAGE"><i class="fa fa-cube"></i> Détérioration / Dommage (transport, manipulation)</option>
            <option value="MALA_QUALITE"><i class="fa fa-exclamation-triangle"></i> Mauvaise qualité / Non-conformité (propose bon de retour)</option>
            <option value="RETARD">⏰ Retard de livraison</option>
            <option value="AUTRE"><i class="fa fa-pencil"></i> Autre motif</option>
        </select>
    </div>

    <div class="form-group">
        <label>Commentaire détaillé <span class="text-danger">*</span></label>
        <textarea name="commentaire" class="form-control" rows="4" required
                  placeholder="Décrivez précisément le problème rencontré..."></textarea>
    </div>

    <div class="alert alert-info" id="infoBonRetour" style="display: none;">
        <strong>Note :</strong> Pour les types "Dommage" et "Mauvaise qualité", un <strong>bon de retour fournisseur</strong> pourra être généré automatiquement après création de la réclamation.
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="glyphicon glyphicon-send"></i> Envoyer la réclamation
        </button>
        <a href="/bon_reception" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    $('#typeReclamation').on('change', function() {
        var type = $(this).val();
        if (type === 'DOMMAGE' || type === 'MALA_QUALITE') {
            $('#infoBonRetour').show();
        } else {
            $('#infoBonRetour').hide();
        }
    });

    // Détection automatique si on vient d'une ligne avec refus
    <?php if (!empty($receptionLigne) && ($receptionLigne['quantite_refusee'] ?? 0) > 0): ?>
    $('#typeReclamation').val('MALA_QUALITE').trigger('change');
    <?php endif; ?>
});
</script>

<?= $this->endSection() ?>
