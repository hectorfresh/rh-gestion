<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvelle livraison']) ?>

<h2>Créer une livraison - Commande #<?= $commandeClientId ?> <small>(<?= esc($commande['reference']) ?>)</small></h2>

<div class="alert alert-info">
    <strong>Client :</strong> <?= esc($commande['client_nom'] ?? '—') ?>
    <br><strong>Date souhaitée :</strong> <?= $commande['date_livraison_souhaitee'] ? date('d/m/Y', strtotime($commande['date_livraison_souhaitee'])) : 'Non définie' ?>
    <br><strong>Statut commande :</strong> <?= $commande['statut'] ?>
</div>

<form id="formLivraison" method="post" action="/livraison_client/store">
    <?= csrf_field() ?>
    <input type="hidden" name="commande_client_id" value="<?= $commandeClientId ?>">
    <input type="hidden" name="utilisateur_id" value="<?= $currentUser['id'] ?>">

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Date de livraison <span class="text-danger">*</span></label>
                <input type="date" name="date_livraison" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Transporteur</label>
                <input type="text" name="transporteur" class="form-control" placeholder="Nom du transporteur">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Référence transport</label>
                <input type="text" name="reference_transport" class="form-control" placeholder="N° bon de transport, suivi...">
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Commentaire</label>
        <textarea name="commentaire" class="form-control" rows="3" placeholder="Instructions, remarques..."></textarea>
    </div>

    <h4>Lignes à livrer</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Qté commandée</th>
                    <th>Déjà livrée</th>
                    <th>À livrer (max)</th>
                    <th>Qté livrée <span class="text-danger">*</span></th>
                    <th>État</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($lignes as $i => $l):
                    $aLivrer = max(0, (int)$l['quantite_commandee'] - (int)$l['quantite_livree']);
                    if ($aLivrer <= 0) continue; // Skip lignes déjà complètement livrées
                ?>
                <tr>
                    <td>
                        <strong><?= esc($l['designation']) ?></strong><br>
                        <small class="text-muted"><?= esc($l['code']) ?></small>
                    </td>
                    <td><?= number_format($l['quantite_commandee'], 0, ' ', ' ') ?></td>
                    <td><?= number_format($l['quantite_livree'], 0, ' ', ' ') ?></td>
                    <td><strong class="text-info"><?= number_format($aLivrer, 0, ' ', ' ') ?></strong></td>
                    <td>
                        <input type="number"
                               name="lignes[<?= $i ?>][quantite_livree]"
                               class="form-control qte-livree"
                               min="0" max="<?= $aLivrer ?>"
                               value="<?= $aLivrer ?>" required>
                        <input type="hidden"
                               name="lignes[<?= $i ?>][commande_client_ligne_id]"
                               value="<?= $l['id'] ?>">
                    </td>
                    <td>
                        <select name="lignes[<?= $i ?>][etat]" class="form-control">
                            <option value="CONFORME">Conforme</option>
                            <option value="ABIME">Abîmé</option>
                            <option value="MANQUANT">Manquant</option>
                        </select>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="alert alert-warning">
        <i class="fa fa-warning"></i> <strong>Attention :</strong> La livraison consommera les réservations de stock (sortie effective UNE seule fois).
        Seules les lignes avec état "Conforme" sortiront du stock. Les quantités "Abîmé" ou "Manquant" ne seront pas sorties.
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-truck"></i> Enregistrer la livraison
        </button>
        <a href="/commande_client/show/<?= $commandeClientId ?>" class="btn btn-default">Annuler</a>
    </div>
</form>

<script>
$(document).ready(function() {
    // Validation avant soumission
    $('#formLivraison').on('submit', function(e) {
        var ok = true;
        var hasLignes = false;

        $('tbody tr').each(function() {
            var qte = parseInt($(this).find('.qte-livree').val()) || 0;
            var max = parseInt($(this).find('.qte-livree').attr('max')) || 0;

            if (qte > 0) {
                hasLignes = true;
                if (qte > max) {
                    alert('Quantité livrée supérieure à la quantité à livrer pour cette ligne');
                    $(this).find('.qte-livree').focus();
                    ok = false;
                    return false;
                }
            }
        });

        if (!hasLignes) {
            alert('Aucune ligne avec quantité livrée > 0');
            ok = false;
        }

        if (!ok) e.preventDefault();
    });
});
</script>

<?= $this->endSection() ?>
