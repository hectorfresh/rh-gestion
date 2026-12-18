<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Commande #' . $commande['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Commande #<?= $commande['id'] ?> <small>(<?= esc($commande['reference']) ?>)</small></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/commande_client" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Référence</dt>
                    <dd><?= esc($commande['reference']) ?></dd>
                    <dt>Date commande</dt>
                    <dd><?= date('d/m/Y', strtotime($commande['date_commande'])) ?></dd>
                    <dt>Livraison souhaitée</dt>
                    <dd><?= $commande['date_livraison_souhaitee'] ? date('d/m/Y', strtotime($commande['date_livraison_souhaitee'])) : '—' ?></dd>
                    <dt>Client</dt>
                    <dd><?= esc($commande['client_nom'] ?? '—') ?></dd>
                    <dt>Commercial</dt>
                    <dd><?= esc(($commande['commercial_prenom'] ?? '') . ' ' . ($commande['commercial_nom'] ?? '')) ?></dd>
                    <?php if (!empty($commande['devis_reference'])): ?>
                    <dt>Devis origine</dt>
                    <dd><a href="/devis/show/<?= $commande['devis_id'] ?>"><?= esc($commande['devis_reference']) ?></a></dd>
                    <?php endif; ?>
                    <dt>Statut</dt>
                    <dd>
                        <?php
                            $badges = ['BROUILLON' => 'label-default', 'VALIDEE' => 'label-primary', 'EN_PREPARATION' => 'label-info', 'LIVREE_PARTIELLE' => 'label-warning', 'LIVREE' => 'label-success', 'FACTUREE' => 'label-info', 'ANNULEE' => 'label-danger'];
                            $badge = $badges[$commande['statut']] ?? 'label-default';
                        ?>
                        <span class="label <?= $badge ?>"><?= $commande['statut'] ?></span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Montants</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Total HT</dt>
                    <dd><?= number_format($commande['montant_ht'], 2, ',', ' ') ?></dd>
                    <dt>TVA (<?= number_format($commande['taux_tva'], 2) ?>%)</dt>
                    <dd><?= number_format($commande['montant_tva'], 2, ',', ' ') ?></dd>
                    <dt>Total TTC</dt>
                    <dd><strong><?= number_format($commande['montant_ttc'], 2, ',', ' ') ?></strong></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($commande['commentaire'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Commentaire</div>
    <div class="panel-body">
        <?= nl2br(esc($commande['commentaire'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- Lignes de commande -->
<div class="panel panel-default">
    <div class="panel-heading">
        Lignes de commande
        <span class="pull-right">
            <a href="/commande_client/show/<?= $commande['id'] ?>" class="btn btn-xs btn-default">Actualiser</a>
        </span>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Qté cmdée</th>
                        <th>Qté livrée</th>
                        <th>Qté facturée</th>
                        <th>À livrer</th>
                        <th>À facturer</th>
                        <th>Prix unitaire</th>
                        <th>Remise %</th>
                        <th>TVA %</th>
                        <th>Montant HT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($commande['lignes'] as $l): ?>
                    <tr class="<?= $l['quantite_a_livrer'] > 0 ? 'warning' : 'success' ?>">
                        <td>
                            <strong><?= esc($l['designation']) ?></strong><br>
                            <small class="text-muted"><?= esc($l['code']) ?></small>
                        </td>
                        <td><?= number_format($l['quantite_commandee'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($l['quantite_livree'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($l['quantite_facturee'], 0, ' ', ' ') ?></td>
                        <td class="text-warning"><strong><?= number_format($l['quantite_a_livrer'], 0, ' ', ' ') ?></strong></td>
                        <td class="text-info"><strong><?= number_format($l['quantite_a_facturer'], 0, ' ', ' ') ?></strong></td>
                        <td><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td><?= number_format($l['remise_pourcent'] ?? 0, 2) ?>%</td>
                        <td><?= number_format($l['taux_tva'] ?? 20, 2) ?>%</td>
                        <td><?= number_format(($l['prix_unitaire'] * $l['quantite_commandee'] * (1 - ($l['remise_pourcent'] ?? 0) / 100)), 2, ',', ' ') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Livraisons -->
<?php if (!empty($commande['livraisons'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Livraisons</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Transporteur</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($commande['livraisons'] as $l): ?>
                    <tr>
                        <td><a href="/livraison_client/show/<?= $l['id'] ?>"><?= esc($l['reference']) ?></a></td>
                        <td><?= date('d/m/Y', strtotime($l['date_livraison'])) ?></td>
                        <td>
                            <?php
                                $badges = ['BROUILLON' => 'label-default', 'EXPEDIEE' => 'label-primary', 'LIVREE' => 'label-success', 'RETOUR' => 'label-danger'];
                                $badge = $badges[$l['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $l['statut'] ?></span>
                        </td>
                        <td><?= esc($l['transporteur'] ?? '—') ?></td>
                        <td>
                            <a href="/livraison_client/show/<?= $l['id'] ?>" class="btn btn-xs btn-default">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Factures -->
<?php if (!empty($commande['factures'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Factures</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($commande['factures'] as $f): ?>
                    <tr>
                        <td><a href="/facture_client/show/<?= $f['id'] ?>"><?= esc($f['reference']) ?></a></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_echeance'])) ?></td>
                        <td class="text-right"><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></td>
                        <td>
                            <?php
                                $badges = ['BROUILLON' => 'label-default', 'EMITTEE' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'PAYEE' => 'label-success', 'EN_RETARD' => 'label-danger', 'ANNULEE' => 'label-danger'];
                                $badge = $badges[$f['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $f['statut'] ?></span>
                        </td>
                        <td>
                            <a href="/facture_client/show/<?= $f['id'] ?>" class="btn btn-xs btn-default">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Actions selon statut -->
<div class="text-right mt-3">
    <?php if (in_array($commande['statut'], ['VALIDEE', 'EN_PREPARATION'])): ?>
    <a href="/livraison_client/creer/<?= $commande['id'] ?>" class="btn btn-primary">
        <i class="fa fa-truck"></i> Créer livraison
    </a>
    <?php endif; ?>
    <?php if ($commande['statut'] === 'LIVREE' || $commande['statut'] === 'LIVREE_PARTIELLE'): ?>
    <a href="/facture_client/creer/<?= $commande['id'] ?>" class="btn btn-success">
        <i class="fa fa-file-text"></i> Créer facture
    </a>
    <?php endif; ?>
    <?php if ($commande['statut'] !== 'ANNULEE' && $commande['statut'] !== 'LIVREE' && $commande['statut'] !== 'FACTUREE'): ?>
    <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#modalAnnuler">
        <i class="fa fa-times"></i> Annuler commande
    </button>
    <?php endif; ?>
</div>

<!-- Modal annulation -->
<div class="modal fade" id="modalAnnuler" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Annuler commande #<?= $commande['id'] ?></h4>
            </div>
            <form method="post" action="/commande_client/annuler/<?= $commande['id'] ?>
    <?= csrf_field() ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Motif d'annulation <span class="text-danger">*</span></label>
                        <textarea name="motif" class="form-control" rows="3" required placeholder="Raison de l'annulation..."></textarea>
                    </div>
                    <div class="alert alert-warning">
                        <i class="fa fa-warning"></i> L'annulation libérera les réservations de stock.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Confirmer l'annulation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
