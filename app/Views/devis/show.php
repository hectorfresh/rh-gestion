<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Devis #' . $devis['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Devis #<?= $devis['id'] ?> <small>(<?= esc($devis['reference']) ?>)</small></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/devis" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Référence</dt>
                    <dd><?= esc($devis['reference']) ?></dd>
                    <dt>Date devis</dt>
                    <dd><?= date('d/m/Y', strtotime($devis['date_devis'])) ?></dd>
                    <dt>Date validité</dt>
                    <dd>
                        <?= date('d/m/Y', strtotime($devis['date_validite'])) ?>
                        <?php if ($devis['date_validite'] < date('Y-m-d') && $devis['statut'] === 'ENVOYE'): ?>
                        <span class="label label-danger">EXPIRÉ</span>
                        <?php endif; ?>
                    </dd>
                    <dt>Client</dt>
                    <dd><?= esc($client['nom'] ?? '—') ?></dd>
                    <dt>Commercial</dt>
                    <dd><?= esc(($devis['commercial_prenom'] ?? '') . ' ' . ($devis['commercial_nom'] ?? '')) ?></dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php
                            $badges = ['BROUILLON' => 'label-default', 'ENVOYE' => 'label-primary', 'ACCEPTE' => 'label-success', 'REFUSE' => 'label-danger', 'EXPIRE' => 'label-warning'];
                            $badge = $badges[$devis['statut']] ?? 'label-default';
                        ?>
                        <span class="label <?= $badge ?>"><?= $devis['statut'] ?></span>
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
                    <dd><?= number_format($devis['montant_ht'], 2, ',', ' ') ?></dd>
                    <dt>TVA (<?= number_format($devis['taux_tva'], 2) ?>%)</dt>
                    <dd><?= number_format($devis['montant_tva'], 2, ',', ' ') ?></dd>
                    <dt>Total TTC</dt>
                    <dd><strong><?= number_format($devis['montant_ttc'], 2, ',', ' ') ?></strong></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($devis['commentaire'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Commentaire</div>
    <div class="panel-body">
        <?= nl2br(esc($devis['commentaire'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- Lignes de devis -->
<div class="panel panel-default">
    <div class="panel-heading">Lignes de devis</div>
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
                        $tva = $ht * ((float)($l['taux_tva'] ?? 20) / 100);
                    ?>
                    <tr>
                        <td><?= esc($l['designation']) ?> <br><small class="text-muted"><?= esc($l['code']) ?></small></td>
                        <td><?= number_format($l['quantite'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td><?= number_format($l['remise_pourcent'] ?? 0, 2) ?>%</td>
                        <td><?= number_format($l['taux_tva'] ?? 20, 2) ?>%</td>
                        <td><?= number_format($ht, 2, ',', ' ') ?></td>
                        <td><?= number_format($ht + $tva, 2, ',', ' ') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Actions selon statut -->
<?php if ($devis['statut'] === 'BROUILLON'): ?>
<div class="text-right">
    <a href="/devis/envoyer/<?= $devis['id'] ?>" class="btn btn-primary" onclick="return confirm('Envoyer ce devis au client ?')">
        <i class="fa fa-send"></i> Envoyer au client
    </a>
<?php elseif ($devis['statut'] === 'ENVOYE'): ?>
<div class="text-right">
    <a href="/devis/accepter/<?= $devis['id'] ?>" class="btn btn-success" onclick="return confirm('Accepter ce devis et créer la commande client ?')">
        <i class="fa fa-check"></i> Accepter (créer commande)
    </a>
    <a href="/devis/refuser/<?= $devis['id'] ?>" class="btn btn-danger" onclick="return confirm('Refuser ce devis ?')">
        <i class="fa fa-times"></i> Refuser
    </a>
<?php endif; ?>

<?= $this->endSection() ?>
