<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Tableau de bord - Commercial']) ?>

<!-- Notifications -->
<?php if (!empty($notifications)): ?>
<div class="alert alert-info">
    <h4><i class="fa fa-bell"></i> Notifications</h4>
    <ul class="list-unstyled mb-0">
        <?php foreach($notifications as $n): ?>
        <li class="media">
            <div class="media-left"><i class="fa <?= $n['icone'] ?> fa-lg text-<?= $n['type'] ?>"></i></div>
            <div class="media-body">
                <strong><?= esc($n['message']) ?></strong>
                <?php if (!empty($n['lien'])): ?>
                <a href="<?= $n['lien'] ?>" class="btn btn-xs btn-<?= $n['type'] ?> pull-right">Voir</a>
                <?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<!-- KPIs -->
<div class="row">
    <?php foreach($kpis as $kpi): ?>
    <?= view('partials/kpi_card', $kpi) ?>
    <?php endforeach; ?>
</div>

<!-- Échéances clients -->
<div class="row mt-3">
    <div class="col-md-8">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Factures à encaisser (échéance ≤ J+7)</h3>
                <a href="/facture_client/a_encaisser" class="btn btn-xs btn-success pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <?php if (!empty($echeances)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr><th>Facture</th><th>Client</th><th>Échéance</th><th>TTC</th><th>Reste</th><th>Statut</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($echeances, 0, 10) as $e): ?>
                            <tr class="<?= $e['en_retard'] ?? false ? 'danger' : '' ?>">
                                <td><?= esc($e['reference']) ?></td>
                                <td><?= esc($e['client_nom'] ?? '—') ?></td>
                                <td class="<?= $e['en_retard'] ? 'text-danger' : '' ?>"><?= date('d/m/Y', strtotime($e['date_echeance'])) ?></td>
                                <td class="text-right"><?= number_format($e['montant_ttc'], 2, ',', ' ') ?></td>
                                <td class="text-right text-danger"><strong><?= number_format($e['reste_a_encaisser'] ?? 0, 2, ',', ' ') ?></strong></td>
                                <td>
                                    <?php
                                        $badges = ['EMITTEE' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'EN_RETARD' => 'label-danger'];
                                        $badge = $badges[$e['statut']] ?? 'label-default';
                                    ?>
                                    <span class="label <?= $badge ?>"><?= $e['statut'] ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Aucune échéance proche</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Retards clients</h3>
                <a href="/facture_client/retards" class="btn btn-xs btn-danger pull-right">Voir tout</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Factures clients > Retards</p>
            </div>
        </div>
    </div>
</div>

<!-- Devis & Commandes -->
<div class="row mt-3">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Devis envoyés (attente réponse)</h3>
                <a href="/devis?statut=ENVOYE" class="btn btn-xs btn-info pull-right">Voir</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Devis</p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Commandes en préparation</h3>
                <a href="/commande_client?statut=EN_PREPARATION" class="btn btn-xs btn-primary pull-right">Voir</a>
            </div>
            <div class="panel-body">
                <p class="text-center text-muted">Consultez le module Commandes clients</p>
            </div>
        </div>
    </div>
</div>

<!-- Actions rapides -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Actions rapides</h3>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <a href="/devis/creer" class="btn btn-info btn-block mb-2"><i class="fa fa-file-text"></i> Nouveau devis</a>
                    </div>
                    <div class="col-md-3">
                        <a href="/commande_client/creer" class="btn btn-primary btn-block mb-2"><i class="fa fa-shopping-cart"></i> Nouvelle commande</a>
                    </div>
                    <div class="col-md-3">
                        <a href="/facture_client/creer" class="btn btn-success btn-block mb-2"><i class="fa fa-file-text"></i> Nouvelle facture</a>
                    </div>
                    <div class="col-md-3">
                        <a href="/encaissement/creer" class="btn btn-warning btn-block mb-2"><i class="fa fa-money"></i> Nouvel encaissement</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export -->
<div class="row mt-3">
    <div class="col-md-12 text-right">
        <a href="/dashboard/export/encaissements" class="btn btn-success"><i class="fa fa-download"></i> Export Factures à encaisser (CSV)</a>
    </div>
</div>

<?= $this->endSection() ?>
