<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouveau retour fournisseur']) ?>

<h2>Créer un bon de retour fournisseur</h2>

<?php if (!empty($reception)): ?>
<div class="alert alert-info">
    <strong>Réception :</strong> #<?= $reception['id'] ?> |
    <strong>BC :</strong> <?= esc($reception['bc_reference']) ?> |
    <strong>Fournisseur :</strong> <?= esc($reception['fournisseur_nom']) ?> |
    <strong>N° BL :</strong> <?= esc($reception['numero_bl_fournisseur'] ?? '—') ?>
</div>
<?php endif; ?>

<?php if (!empty($reclamation)): ?>
<div class="alert alert-warning">
    <strong>Origine : Réclamation #<?= $reclamation['id'] ?></strong> (<?= $reclamation['type'] === 'MALA_QUALITE' ? 'Mauvaise qualité' : 'Détérioration' ?>)
    <br>
    Produit : <?= esc($reclamation['designation']) ?> - Refusée : <?= $reclamation['quantite_refusee'] ?>
</div>
<?php endif; ?>

<form id="formRetour" method="post" action="/retour/store">
    <?= csrf_field() ?>
    <input type="hidden" name="fournisseur_id" value="<?= $reception['fournisseur_id'] ?? ($infosRetour['fournisseur_id'] ?? '') ?>">
    <?php if (!empty($reclamation)): ?>
    <input type="hidden" name="reclamation_id" value="<?= $reclamation['id'] ?>">
    <?php endif; ?>
    <?php if (!empty($receptionId)): ?>
    <input type="hidden" name="reception_ligne_id" value="<?= $receptionId ?>">
    <?php endif; ?>

    <div class="form-group">
        <label>Motif du retour <span class="text-danger">*</span></label>
        <textarea name="motif_retour" class="form-control" rows="3" required
                  placeholder="Motif détaillé du retour (ex: articles défectueux, non conformes, endommagés...)"></textarea>
    </div>

    <h4>Lignes à retourner</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Ref</th>
                    <th>Qté en quarantaine</th>
                    <th>Qté à retourner <span class="text-danger">*</span></th>
                    <th>Motif état <span class="text-danger">*</span></th>
                    <th>État final</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($lignesRefusees)): ?>
                    <?php foreach($lignesRefusees as $l): ?>
                    <tr>
                        <td><?= esc($l['designation']) ?></td>
                        <td><?= esc($l['reference']) ?></td>
                        <td><?= $l['quantite_refusee'] ?> <?= esc($l['unite_mesure']) ?></td>
                        <td>
                            <input type="number" name="lignes[<?= $l['id'] ?>][quantite]"
                                   class="form-control qte-retour"
                                   min="1" max="<?= $l['quantite_refusee'] ?>"
                                   value="<?= $l['quantite_refusee'] ?>" required>
                            <input type="hidden" name="lignes[<?= $l['id'] ?>][article_id]" value="<?= $l['article_id'] ?>">
                        </td>
                        <td>
                            <input type="text" name="lignes[<?= $l['id'] ?>][motif_etat]"
                                   class="form-control"
                                   placeholder="Ex: emballage déchiré, pièce cassée..."
                                   required>
                        </td>
                        <td>
                            <select name="lignes[<?= $l['id'] ?>][etat_final]" class="form-control">
                                <option value="REPARABLE">Réparable</option>
                                <option value="RECYCLABLE">Recyclable</option>
                                <option value="DECHET">Déchet</option>
                            </select>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php elseif (!empty($infosRetour)): ?>
                    <tr>
                        <td><?= esc($infosRetour['designation'] ?? '—') ?></td>
                        <td><?= esc($infosRetour['reference'] ?? '—') ?></td>
                        <td><?= $infosRetour['quantite'] ?></td>
                        <td>
                            <input type="number" name="lignes[0][quantite]"
                                   class="form-control qte-retour"
                                   min="1" max="<?= $infosRetour['quantite'] ?>"
                                   value="<?= $infosRetour['quantite'] ?>" required>
                            <input type="hidden" name="lignes[0][article_id]" value="<?= $infosRetour['article_id'] ?>">
                        </td>
                        <td>
                            <input type="text" name="lignes[0][motif_etat]"
                                   class="form-control"
                                   placeholder="Ex: emballage déchiré, pièce cassée..."
                                   required>
                        </td>
                        <td>
                            <select name="lignes[0][etat_final]" class="form-control">
                                <option value="REPARABLE">Réparable</option>
                                <option value="RECYCLABLE">Recyclable</option>
                                <option value="DECHET">Déchet</option>
                            </select>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center">Aucune ligne en quarantaine disponible</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="glyphicon glyphicon-share"></i> Créer le bon de retour
        </button>
        <a href="/bon_reception" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    // Validation
    $('#formRetour').on('submit', function(e) {
        var ok = true;
        $('.qte-retour').each(function() {
            var val = parseInt($(this).val()) || 0;
            var max = parseInt($(this).attr('max')) || 0;
            if (val < 1 || val > max) {
                alert('Quantité à retourner invalide (1 à ' + max + ')');
                $(this).focus();
                ok = false;
                return false;
            }
        });
        if (!ok) e.preventDefault();
    });
});
</script>

<?= $this->endSection() ?>
