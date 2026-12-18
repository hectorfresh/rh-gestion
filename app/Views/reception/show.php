<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Détail réception #' . $reception['id']]) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Réception #<?= $reception['id'] ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/bon_reception" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
        <?php if ($reception['statut'] === 'PBM'): ?>
        <a href="/retour/creer/<?= $reception['id'] ?>" class="btn btn-danger">
            <i class="glyphicon glyphicon-share"></i> Créer bon de retour
        </a>
        <?php endif; ?>
        <?php if (!in_array($reception['statut'], ['CLOTURE', 'CONFORME'])): ?>
        <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#modalCloture">
            <i class="glyphicon glyphicon-lock"></i> Clôturer manuellement
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Date réception</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($reception['date_reception'])) ?></dd>
                    <dt>N° BL Fournisseur</dt>
                    <dd><?= esc($reception['numero_bl_fournisseur'] ?? '—') ?></dd>
                    <dt>Bon de commande</dt>
                    <dd><a href="/bon_commande/show/<?= $reception['bon_commande_id'] ?>"><?= esc($reception['bc_reference']) ?></a></dd>
                    <dt>Réceptionnaire</dt>
                    <dd><?= esc($reception['receptionnaire_prenom'] . ' ' . $reception['receptionnaire_nom']) ?></dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php if($reception['statut'] === 'CONFORME'): ?>
                            <span class="label label-success">CONFORME</span>
                        <?php elseif($reception['statut'] === 'PBM'): ?>
                            <span class="label label-danger">PBM - Retour</span>
                        <?php elseif($reception['statut'] === 'RECU_PARTIAL'): ?>
                            <span class="label label-warning">PARTIEL</span>
                        <?php elseif($reception['statut'] === 'CLOTURE'): ?>
                            <span class="label label-info">CLÔTURÉ</span>
                        <?php else: ?>
                            <span class="label label-default"><?= esc($reception['statut']) ?></span>
                        <?php endif; ?>
                    </dd>
                    <?php if (!empty($reception['cloture_manuelle'])): ?>
                    <dt>Clôture manuelle</dt>
                    <dd>Oui (par <?= esc($reception['cloture_par_nom'] ?? '—') ?> le <?= date('d/m/Y H:i', strtotime($reception['date_cloture'])) ?>)</dd>
                    <dt>Motif clôture</dt>
                    <dd><?= esc($reception['motif_cloture']) ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($reception['commentaire_reception'])): ?>
                    <dt>Commentaire</dt>
                    <dd><?= esc($reception['commentaire_reception']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="panel panel-default">
            <div class="panel-heading">Lignes de réception</div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Ref</th>
                                <th>Qté cmdée</th>
                                <th>Qté reçue</th>
                                <th>Qté acceptée</th>
                                <th>Qté refusée (quarantaine)</th>
                                <th>Motif refus</th>
                                <th>Écart</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($lignes as $l): ?>
                            <tr class="<?= $l['quantite_refusee'] > 0 ? 'danger' : ($l['quantite_acceptee'] < $l['qte_commandee'] ? 'warning' : 'success') ?>">
                                <td><?= esc($l['designation']) ?></td>
                                <td><?= esc($l['reference']) ?></td>
                                <td><?= number_format($l['qte_commandee'], 0, ' ', ' ') ?></td>
                                <td><?= number_format($l['quantite_recue'], 0, ' ', ' ') ?></td>
                                <td><strong><?= number_format($l['quantite_acceptee'], 0, ' ', ' ') ?></strong></td>
                                <td><?= number_format($l['quantite_refusee'], 0, ' ', ' ') ?></td>
                                <td><?= esc($l['motif_refus'] ?? '—') ?></td>
                                <td>
                                    <?= number_format($l['qte_ecart'], 0, ' ', ' ') ?>
                                    <?php if($l['quantite_refusee'] > 0): ?>
                                        <span class="text-danger"> (quarantaine)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($l['quantite_refusee'] > 0 || $l['qte_ecart'] !== 0): ?>
                                    <a href="/reclamation/creer/<?= $l['id'] ?>" class="btn btn-xs btn-danger"
                                       title="Créer une réclamation pour cette ligne">
                                        <i class="glyphicon glyphicon-warning-sign"></i> Réclamer
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RAL - Reste à livrer -->
<?php if(!empty($ral)): ?>
<div class="row mt-3">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">Reste à livrer (RAL) - BC #<?= $reception['bon_commande_id'] ?></div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Ref</th>
                                <th>Qté commandée</th>
                                <th>Qté acceptée (cumul)</th>
                                <th>Qté refusée (cumul)</th>
                                <th>RAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($ral as $r): ?>
                            <tr class="<?= ($r['qte_ral'] ?? 0) > 0 ? 'warning' : 'success' ?>">
                                <td><?= esc($r['designation']) ?></td>
                                <td><?= esc($r['reference']) ?></td>
                                <td><?= number_format($r['qte_commandee'], 0, ' ', ' ') ?></td>
                                <td><?= number_format($r['qte_acceptee_cumulee'] ?? 0, 0, ' ', ' ') ?></td>
                                <td><?= number_format($r['qte_refusee_cumulee'] ?? 0, 0, ' ', ' ') ?></td>
                                <td>
                                    <strong class="<?= ($r['qte_ral'] ?? 0) > 0 ? 'text-danger' : 'text-success' ?>">
                                        <?= number_format($r['qte_ral'] ?? 0, 0, ' ', ' ') ?>
                                    </strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Explication métier -->
<div class="alert alert-info">
    <strong>Rappel métier :</strong>
    <ul>
        <li>Seule la quantité <strong>acceptée</strong> est entrée en stock (disponible immédiatement)</li>
        <li>La quantité <strong>refusée</strong> est placée en <strong>quarantaine</strong> (ne devient pas disponible)</li>
        <li>Le <strong>RAL</strong> = Quantité commandée - Quantité acceptée cumulée (hors refusés)</li>
        <li>Une réception validée augmente le stock <strong>UNE SEULE FOIS</strong> (idempotent)</li>
        <li>Les lignes en anomalie (refus, écart) permettent de créer une <strong>réclamation</strong></li>
    </ul>
</div>

<!-- Modal Clôture Manuelle -->
<div class="modal fade" id="modalCloture" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Clôturer manuellement la réception</h4>
            </div>
            <form id="formCloture" method="post" action="/bon_reception/cloturer/<?= $reception['id'] ?>
    <?= csrf_field() ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Motif de la clôture manuelle <span class="text-danger">*</span></label>
                        <textarea name="motif" class="form-control" rows="3" required
                                  placeholder="Ex: Fournisseur ne livrera pas le reliquat, commande annulée d'un commun accord, etc."></textarea>
                    </div>
                    <div class="alert alert-warning">
                        <strong>Attention :</strong> La clôture manuelle ferme définitivement la réception.
                        Le reliquat non livré ne sera plus attendu. Cette action est irréversible.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Confirmer la clôture</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
