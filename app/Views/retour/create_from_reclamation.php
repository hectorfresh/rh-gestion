<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouveau retour depuis réclamation']) ?>

<h2>Créer un bon de retour fournisseur depuis réclamation</h2>

<?php if (!empty($reclamation)): ?>
<div class="alert alert-warning">
    <strong>Réclamation #<?= $reclamation['id'] ?></strong> - Type : <?= $reclamation['type'] === 'MALA_QUALITE' ? 'Mauvaise qualité' : 'Détérioration' ?>
    <br>
    <strong>BC :</strong> <?= esc($reclamation['bc_reference']) ?> |
    <strong>Produit :</strong> <?= esc($reclamation['designation']) ?> (<?= esc($reclamation['reference']) ?>) |
    <strong>Qté refusée :</strong> <?= $reclamation['quantite_refusee'] ?> <?= esc($reclamation['unite_mesure']) ?>
</div>
<?php endif; ?>

<form id="formRetour" method="post" action="/retour/store">
    <?= csrf_field() ?>
    <input type="hidden" name="fournisseur_id" value="<?= $infosRetour['fournisseur_id'] ?? '' ?>">
    <input type="hidden" name="reclamation_id" value="<?= $reclamation['id'] ?? '' ?>">

    <div class="form-group">
        <label>Motif du retour <span class="text-danger">*</span></label>
        <textarea name="motif_retour" class="form-control" rows="3" required
                  placeholder="Motif détaillé du retour"><?= esc($infosRetour['motif'] ?? '') ?></textarea>
    </div>

    <h4>Article à retourner</h4>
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
                <tr>
                    <td><?= esc($reclamation['designation'] ?? '—') ?></td>
                    <td><?= esc($reclamation['reference'] ?? '—') ?></td>
                    <td><?= $reclamation['quantite_refusee'] ?> <?= esc($reclamation['unite_mesure'] ?? '') ?></td>
                    <td>
                        <input type="number" name="lignes[0][quantite]"
                               class="form-control qte-retour"
                               min="1" max="<?= $reclamation['quantite_refusee'] ?>"
                               value="<?= $reclamation['quantite_refusee'] ?>" required>
                        <input type="hidden" name="lignes[0][article_id]" value="<?= $infosRetour['article_id'] ?? '' ?>">
                    </td>
                    <td>
                        <input type="text" name="lignes[0][motif_etat]"
                               class="form-control"
                               placeholder="Ex: emballage déchiré, pièce cassée, non conforme..."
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
            </tbody>
        </table>
    </div>

    <div class="alert alert-info">
        <strong>Note :</strong> Ce bon de retour sortira les articles de la quarantaine.
        Une fois le retour réceptionné par le fournisseur, un <strong>avoir fournisseur</strong> (module facturation) pourra être généré.
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="glyphicon glyphicon-share"></i> Créer le bon de retour
        </button>
        <a href="/reclamation/show/<?= $reclamation['id'] ?>" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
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
