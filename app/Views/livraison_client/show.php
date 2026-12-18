<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Livraison #' . $livraison['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Livraison #<?= $livraison['id'] ?> <small>(<?= esc($livraison['reference']) ?>)</small></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/livraison_client" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
        <a href="/commande_client/show/<?= $commande['id'] ?>" class="btn btn-info">
            <i class="fa fa-arrow-left"></i> Commande
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Référence</dt>
                    <dd><?= esc($livraison['reference']) ?></dd>
                    <dt>Date livraison</dt>
                    <dd><?= date('d/m/Y', strtotime($livraison['date_livraison'])) ?></dd>
                    <dt>Commande</dt>
                    <dd><a href="/commande_client/show/<?= $commande['id'] ?>"><?= esc($commande['reference']) ?></a></dd>
                    <dt>Client</dt>
                    <dd><?= esc($commande['client_nom'] ?? '—') ?></dd>
                    <dt>Transporteur</dt>
                    <dd><?= esc($livraison['transporteur'] ?? '—') ?></dd>
                    <dt>Référence transport</dt>
                    <dd><?= esc($livraison['reference_transport'] ?? '—') ?></dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php
                            $badges = ['BROUILLON' => 'label-default', 'EXPEDIEE' => 'label-primary', 'LIVREE' => 'label-success', 'RETOUR' => 'label-danger'];
                            $badge = $badges[$livraison['statut']] ?? 'label-default';
                        ?>
                        <span class="label <?= $badge ?>"><?= $livraison['statut'] ?></span>
                    </dd>
                    <dt>Magasinier</dt>
                    <dd><?= esc(($livraison['magasinier_prenom'] ?? '') . ' ' . ($livraison['magasinier_nom'] ?? '')) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Actions</div>
            <div class="panel-body">
                <?php if ($livraison['statut'] === 'BROUILLON'): ?>
                <button type="button" class="btn btn-primary btn-block" data-toggle="modal" data-target="#modalExpédier">
                    <i class="fa fa-send"></i> Marquer comme expédiée
                </button>
                <?php elseif ($livraison['statut'] === 'EXPEDIEE'): ?>
                <button type="button" class="btn btn-success btn-block" data-toggle="modal" data-target="#modalLivrer">
                    <i class="fa fa-check"></i> Marquer comme livrée
                </button>
                <?php elseif ($livraison['statut'] === 'LIVREE'): ?>
                <button type="button" class="btn btn-danger btn-block" data-toggle="modal" data-target="#modalRetour">
                    <i class="fa fa-undo"></i> Marquer comme retour
                </button>
                <?php endif; ?>

                <?php if (!empty($livraison['commentaire'])): ?>
                <hr>
                <strong>Commentaire :</strong>
                <p><?= nl2br(esc($livraison['commentaire'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Lignes de livraison -->
<div class="panel panel-default">
    <div class="panel-heading">Lignes de livraison</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Qté livrée</th>
                        <th>État</th>
                        <th>Prix unitaire</th>
                        <th>Remise %</th>
                        <th>Montant HT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lignes as $l):
                        $ht = (float)$l['prix_unitaire'] * (int)$l['quantite_livree'] * (1 - (float)($l['remise_pourcent'] ?? 0) / 100);
                    ?>
                    <tr class="<?= $l['etat'] === 'ABIME' ? 'warning' : ($l['etat'] === 'MANQUANT' ? 'danger' : '') ?>">
                        <td>
                            <strong><?= esc($l['designation']) ?></strong><br>
                            <small class="text-muted"><?= esc($l['code']) ?></small>
                        </td>
                        <td><?= number_format($l['quantite_livree'], 0, ' ', ' ') ?></td>
                        <td>
                            <?php
                                $etatBadges = ['CONFORME' => 'label-success', 'ABIME' => 'label-warning', 'MANQUANT' => 'label-danger'];
                                $badge = $etatBadges[$l['etat']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $l['etat'] ?></span>
                        </td>
                        <td><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td><?= number_format($l['remise_pourcent'] ?? 0, 2) ?>%</td>
                        <td><?= number_format($ht, 2, ',', ' ') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modals changement statut -->
<div class="modal fade" id="modalExpédier" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Expédier la livraison</h4>
            </div>
            <form method="post" action="/livraison_client/changer_statut/<?= $livraison['id'] ?>
    <?= csrf_field() ?>">
                <input type="hidden" name="statut" value="EXPEDIEE">
                <div class="modal-body">
                    <p>Confirmez l'expédition de cette livraison ?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalLivrer" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Livrer la commande</h4>
            </div>
            <form method="post" action="/livraison_client/changer_statut/<?= $livraison['id'] ?>
    <?= csrf_field() ?>">
                <input type="hidden" name="statut" value="LIVREE">
                <div class="modal-body">
                    <p>Confirmez la livraison effective ?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalRetour" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Retour de marchandise</h4>
            </div>
            <form method="post" action="/livraison_client/changer_statut/<?= $livraison['id'] ?>
    <?= csrf_field() ?>">
                <input type="hidden" name="statut" value="RETOUR">
                <div class="modal-body">
                    <p>Marquer cette livraison comme retournée ?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
