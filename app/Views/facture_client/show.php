<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Facture #' . $facture['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Facture #<?= $facture['id'] ?> <small>(<?= esc($facture['reference']) ?>)</small></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/facture_client" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Référence</dt>
                    <dd><?= esc($facture['reference']) ?></dd>
                    <dt>Date facture</dt>
                    <dd><?= date('d/m/Y', strtotime($facture['date_facture'])) ?></dd>
                    <dt>Date échéance</dt>
                    <dd>
                        <?= date('d/m/Y', strtotime($facture['date_echeance'])) ?>
                        <?php if ($facture['statut'] === 'EN_RETARD'): ?>
                        <span class="label label-danger">EN RETARD</span>
                        <?php endif; ?>
                    </dd>
                    <dt>Client</dt>
                    <dd><?= esc($facture['client_nom'] ?? '—') ?></dd>
                    <dt>Commercial</dt>
                    <dd><?= esc(($facture['commercial_prenom'] ?? '') . ' ' . ($facture['commercial_nom'] ?? '')) ?></dd>
                    <?php if (!empty($facture['commande_reference'])): ?>
                    <dt>Commande</dt>
                    <dd><a href="/commande_client/show/<?= $facture['commande_client_id'] ?>"><?= esc($facture['commande_reference']) ?></a></dd>
                    <?php endif; ?>
                    <?php if (!empty($facture['livraison_reference'])): ?>
                    <dt>Livraison</dt>
                    <dd><a href="/livraison_client/show/<?= $facture['livraison_client_id'] ?>"><?= esc($facture['livraison_reference']) ?></a></dd>
                    <?php endif; ?>
                    <dt>Statut</dt>
                    <dd>
                        <?php
                            $badges = ['BROUILLON' => 'label-default', 'EMITTEE' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'PAYEE' => 'label-success', 'EN_RETARD' => 'label-danger', 'ANNULEE' => 'label-default'];
                            $badge = $badges[$facture['statut']] ?? 'label-default';
                        ?>
                        <span class="label <?= $badge ?>"><?= $facture['statut'] ?></span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Montants & Encaissement</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Total HT</dt>
                    <dd><?= number_format($facture['montant_ht'], 2, ',', ' ') ?></dd>
                    <dt>TVA (<?= number_format($facture['taux_tva'], 2) ?>%)</dt>
                    <dd><?= number_format($facture['montant_tva'], 2, ',', ' ') ?></dd>
                    <dt>Total TTC</dt>
                    <dd><strong><?= number_format($facture['montant_ttc'], 2, ',', ' ') ?></strong></dd>
                    <hr>
                    <dt>Total encaissé</dt>
                    <dd class="text-success"><strong><?= number_format($total_encaisse, 2, ',', ' ') ?></strong></dd>
                    <dt>Reste à encaisser</dt>
                    <dd class="text-danger"><strong><?= number_format($reste_a_encaisser, 2, ',', ' ') ?></strong></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($facture['commentaire'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Commentaire</div>
    <div class="panel-body">
        <?= nl2br(esc($facture['commentaire'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- Lignes de facture -->
<div class="panel panel-default">
    <div class="panel-heading">Lignes de facture (prix & TVA figés historiquement)</div>
    <div class="panel-body">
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
                        <th>Montant TTC</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lignes as $l):
                        $ht = (float)$l['prix_unitaire'] * (int)$l['quantite'] * (1 - (float)($l['remise_pourcent'] ?? 0) / 100);
                        $tva = $ht * ((float)$l['taux_tva_fige'] / 100);
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($l['designation']) ?></strong><br>
                            <small class="text-muted"><?= esc($l['code']) ?></small>
                        </td>
                        <td><?= number_format($l['quantite'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td><?= number_format($l['remise_pourcent'] ?? 0, 2) ?>%</td>
                        <td><?= number_format($l['taux_tva_fige'], 2) ?>%</td>
                        <td><?= number_format($ht, 2, ',', ' ') ?></td>
                        <td><?= number_format($ht + $tva, 2, ',', ' ') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Encaissements -->
<div class="panel panel-default">
    <div class="panel-heading">
        Encaissements
        <?php if ($facture['statut'] !== 'PAYEE' && $facture['statut'] !== 'ANNULEE'): ?>
        <a href="/encaissement/creer/<?= $facture['id'] ?>" class="btn btn-xs btn-success pull-right">
            <i class="fa fa-plus"></i> Nouvel encaissement
        </a>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <?php if (empty($encaissements)): ?>
        <div class="alert alert-info">Aucun encaissement pour cette facture.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Référence</th>
                        <th>Enregistré par</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($encaissements as $e): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($e['date_encaissement'])) ?></td>
                        <td class="text-right"><strong><?= number_format($e['montant_applique'], 2, ',', ' ') ?></strong></td>
                        <td><?= esc($e['mode_paiement']) ?></td>
                        <td><?= esc($e['reference']) ?></td>
                        <td><?= esc(($e['user_prenom'] ?? '') . ' ' . ($e['user_nom'] ?? '')) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th class="text-right">Total</th>
                        <th class="text-right"><strong><?= number_format($total_encaisse, 2, ',', ' ') ?></strong></th>
                        <th></th><th></th><th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Actions -->
<div class="text-right mt-3">
    <?php if ($facture['statut'] === 'BROUILLON'): ?>
    <button type="button" class="btn btn-primary" onclick="emettreFacture(<?= $facture['id'] ?>)">
        <i class="fa fa-send"></i> Émettre la facture
    </button>
    <?php elseif (in_array($facture['statut'], ['EMITTEE', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])): ?>
    <a href="/encaissement/creer/<?= $facture['id'] ?>" class="btn btn-success">
        <i class="fa fa-money"></i> Encaisser
    </a>
    <?php endif; ?>
    <?php if ($facture['statut'] !== 'PAYEE' && $facture['statut'] !== 'ANNULEE'): ?>
    <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#modalAnnuler">
        <i class="fa fa-times"></i> Annuler
    </button>
    <?php endif; ?>
</div>

<!-- Modal annulation -->
<div class="modal fade" id="modalAnnuler" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Annuler facture #<?= $facture['id'] ?></h4>
            </div>
            <form method="post" action="/facture_client/annuler/<?= $facture['id'] ?>
    <?= csrf_field() ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Motif <span class="text-danger">*</span></label>
                        <textarea name="motif" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Confirmer annulation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function emettreFacture(factureId) {
    if (confirm('Émettre cette facture (passer de BROUILLON à EMITTEE) ?')) {
        $.post('/facture_client/emettre/' + factureId, {}, function(response) {
            if (response.status === 'success') {
                location.reload();
            } else {
                alert('Erreur: ' + response.message);
            }
        }, 'json');
    }
}
</script>

<?= $this->endSection() ?>
