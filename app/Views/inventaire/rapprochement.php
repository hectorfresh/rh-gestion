<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Rapprochement - Inventaire #' . $inventaire['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Rapprochement - Inventaire #<?= $inventaire['id'] ?></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/inventaire" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
        <?php if ($inventaire['statut'] === 'EN_COURS' || $inventaire['statut'] === 'TERMINE'): ?>
        <button type="button" class="btn btn-success" id="btnApprouver" data-inventaire="<?= $inventaire['id'] ?>">
            <i class="fa fa-check"></i> Approuver l'inventaire
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="alert alert-info">
    <strong>Rapprochement :</strong> Écart = Compté − Théorique
    <ul>
        <li><span class="text-success">Écart positif</span> = Gain (stock physique > théorique) <i class="fa fa-arrow-right"></i> Entrée stock</li>
        <li><span class="text-danger">Écart négatif</span> = Perte (stock physique < théorique) <i class="fa fa-arrow-right"></i> Sortie stock</li>
        <li>Seules les lignes avec écart ≠ 0 nécessitent une action</li>
        <li>Approbation requise selon la valeur de l'écart (seuil configurable)</li>
        <li><strong>Un seul mouvement correctif</strong> par article/magasin après approbation</li>
    </ul>
</div>

<div class="panel panel-default">
    <div class="panel-heading">
        Magasin : <?= esc($inventaire['magasin_libelle'] ?? '') ?> | Date : <?= date('d/m/Y', strtotime($inventaire['date_inventaire'])) ?>
        <span class="pull-right">
            <span class="label label-<?= $inventaire['statut'] === 'EN_COURS' ? 'primary' : ($inventaire['statut'] === 'TERMINE' ? 'warning' : 'success') ?>">
                <?= $inventaire['statut'] ?>
            </span>
        </span>
    </div>
    <div class="panel-body">
        <!-- Résumé -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-body text-center">
                        <h3 class="text-primary"><?= count($lignes) ?></h3>
                        <small>Total lignes</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-body text-center">
                        <h3 class="text-success"><?= count($lignes_ecart) ?></h3>
                        <small>Lignes avec écart</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-body text-center">
                        <h3 class="text-success">
                            <?php $gains = array_filter($lignes_ecart, function($l) { return (int)$l['ecart'] > 0; }); echo count($gains); ?>
                        </h3>
                        <small>Gains (écart +)</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-body text-center">
                        <h3 class="text-danger">
                            <?php $pertes = array_filter($lignes_ecart, function($l) { return (int)$l['ecart'] < 0; }); echo count($pertes); ?>
                        </h3>
                        <small>Pertes (écart -)</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau des lignes avec écart -->
        <h4>Lignes avec écart (à valider)</h4>
        <?php if (empty($lignes_ecart)): ?>
        <div class="alert alert-success">
            <i class="fa fa-check-circle"></i> Aucune ligne avec écart. L'inventaire est conforme !
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Code</th>
                        <th>Unité</th>
                        <th>Théorique</th>
                        <th>Physique</th>
                        <th>Écart</th>
                        <th>Valeur écart</th>
                        <th>Action quarantaine</th>
                        <th>Motif écart</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lignes_ecart as $l):
                        $ecart = (int) $l['ecart'];
                        $prixRef = (float) ($l['prix_reference'] ?? 0);
                        $valeurEcart = abs($ecart) * $prixRef;
                        $necessiteApprobation = $valeurEcart > 10000; // Seuil exemple
                    ?>
                    <tr class="<?= $ecart > 0 ? 'success' : ($ecart < 0 ? 'danger' : '') ?>">
                        <td><?= esc($l['designation']) ?></td>
                        <td><?= esc($l['code']) ?></td>
                        <td><?= esc($l['unite_mesure']) ?></td>
                        <td><?= number_format((int) $l['quantite_theorique'], 0, ' ', ' ') ?></td>
                        <td><?= number_format((int) $l['quantite_physique'], 0, ' ', ' ') ?></td>
                        <td>
                            <strong class="<?= $ecart > 0 ? 'text-success' : 'text-danger' ?>">
                                <?= $ecart > 0 ? '+' : '' ?><?= number_format($ecart, 0, ' ', ' ') ?>
                            </strong>
                        </td>
                        <td><?= number_format($valeurEcart, 2, ',', ' ') ?> Ar</td>
                        <td>
                            <?php if ($inventaire['statut'] === 'EN_COURS'): ?>
                            <select class="form-control action-quarantaine" data-ligne-id="<?= $l['id'] ?>">
                                <option value="">— Aucune —</option>
                                <option value="LIBERER" <?= ($l['action_quarantaine'] ?? '') === 'LIBERER' ? 'selected' : '' ?>>Libérer (<i class="fa fa-arrow-right"></i> Disponible)</option>
                                <option value="RETOUR_FOURNISSEUR" <?= ($l['action_quarantaine'] ?? '') === 'RETOUR_FOURNISSEUR' ? 'selected' : '' ?>>Retour fournisseur</option>
                                <option value="REBUT" <?= ($l['action_quarantaine'] ?? '') === 'REBUT' ? 'selected' : '' ?>>Rebut (perte/déchet)</option>
                            </select>
                            <?php else: ?>
                            <span class="label label-<?=
                                ($l['action_quarantaine'] ?? '') === 'LIBERER' ? 'success' :
                                (($l['action_quarantaine'] ?? '') === 'RETOUR_FOURNISSEUR' ? 'warning' :
                                (($l['action_quarantaine'] ?? '') === 'REBUT' ? 'danger' : 'default')) ?>">
                                <?= $l['action_quarantaine'] ?? '—' ?>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($inventaire['statut'] === 'EN_COURS'): ?>
                            <input type="text" class="form-control motif-ecart" data-ligne-id="<?= $l['id'] ?>"
                                   value="<?= esc($l['motif_ecart'] ?? '') ?>" placeholder="Motif...">
                            <?php else: ?>
                            <?= esc($l['motif_ecart'] ?? '—') ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($necessiteApprobation && empty($l['valide_par'])): ?>
                            <span class="label label-warning">À approuver</span>
                            <?php elseif (!empty($l['valide_par'])): ?>
                            <span class="label label-success">Approuvé</span>
                            <br><small><?= date('d/m/Y', strtotime($l['date_validation'])) ?></small>
                            <?php else: ?>
                            <span class="label label-default">Auto</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal confirmation approbation -->
<div class="modal fade" id="modalApprouver" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirmer l'approbation de l'inventaire</h4>
            </div>
            <div class="modal-body">
                <p>Cela va :</p>
                <ul>
                    <li>Créer <strong>UN mouvement correctif unique</strong> par article/magasin (via StockService)</li>
                    <li>Traiter les actions sur la quarantaine (libérer/retour/rebut)</li>
                    <li>Marquer l'inventaire comme <strong>APPROUVÉ</strong></li>
                </ul>
                <div class="alert alert-warning">
                    <strong>Attention :</strong> Cette action est irréversible. Les ajustements de stock seront définitifs.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-success" id="btnConfirmerApprouver">
                    <i class="fa fa-check"></i> Confirmer l'approbation
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    var inventaireId = <?= $inventaire['id'] ?>;

    // Sauvegarde action quarantaine / motif (AJAX)
    $('.action-quarantaine, .motif-ecart').on('change', function() {
        var $el = $(this);
        var ligneId = $el.data('ligne-id');
        var action = $('.action-quarantaine[data-ligne-id="' + ligneId + '"]').val();
        var motif = $('.motif-ecart[data-ligne-id="' + ligneId + '"]').val();

        $.post('/inventaire/ligne/valider', {
            ligne_id: ligneId,
            action_quarantaine: action,
            motif_ecart: motif
        }, function(response) {
            if (response.status !== 'success') {
                alert('Erreur : ' + (response.message || 'Inconnue'));
            }
        }, 'json');
    });

    // Approbation inventaire
    $('#btnApprouver').on('click', function() {
        $('#modalApprouver').modal('show');
    });

    $('#btnConfirmerApprouver').on('click', function() {
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Approbation...');

        $.post('/inventaire/approuver/' + inventaireId, {}, function(response) {
            if (response.status === 'success' || response.status === 'partial') {
                alert(response.message);
                location.reload();
            } else {
                alert('Erreur : ' + (response.message || 'Inconnue'));
                $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Confirmer');
            }
        }, 'json').fail(function() {
            alert('Erreur de communication');
            $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Confirmer');
        });
    });
});
</script>

<?= $this->endSection() ?>
