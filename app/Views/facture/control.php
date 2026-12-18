<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Contrôle 3-voies – Facture #' . $detail['facture']['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Contrôle 3-voies – Facture #<?= $detail['facture']['id'] ?></h2>
        <small>Facture: <?= esc($detail['facture']['numero_facture']) ?> | Fournisseur: <?= esc($detail['facture']['fournisseur_nom'] ?? '—') ?> | BC: <?= esc($detail['facture']['bc_reference'] ?? '—') ?></small>
    </div>
    <div class="col-md-4 text-right">
        <a href="/facture/show/<?= $detail['facture']['id'] ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Détail facture</a>
        <?php if ($detail['controle']['statut_validation'] === 'BLOQUEE' && in_array($currentUser['role'] ?? '', ['finance', 'dg'])): ?>
        <a href="/facture/show/<?= $detail['facture']['id'] ?>" class="btn btn-warning">
            <i class="fa fa-unlock"></i> Résoudre (Finance/DG)
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($detail['controle']['sans_bc'])): ?>
<div class="alert alert-info">
    <i class="fa fa-info-circle"></i> <strong>Pas de BC lié</strong> : Contrôle 3-voies non applicable. Validation manuelle requise.
</div>
<?php else: ?>

<!-- Résumé -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="panel panel-<?= $detail['controle']['statut_validation'] === 'BLOQUEE' ? 'warning' : 'success' ?>">
            <div class="panel-body text-center">
                <h3><?= $detail['controle']['statut_validation'] ?></h3>
                <small>Statut validation</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h3 class="text-danger"><?= $detail['controle']['lignes_bloquees'] ?></h3>
                <small>Lignes bloquées</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h3 class="text-success"><?= $detail['controle']['lignes_payables'] ?></h3>
                <small>Lignes payables</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h3><?= number_format($detail['controle']['total_ecart_quantite'], 0, ' ', ' ') ?></h3>
                <small>Écart quantités total</small>
            </div>
        </div>
    </div>
</div>

<!-- Tolérances -->
<div class="alert alert-info">
    <strong>Tolérances configurées :</strong>
    Prix : ±<?= number_format($detail['controle']['tolerance']['prix'], 2) ?>% |
    Quantité : ±<?= number_format($detail['controle']['tolerance']['quantite'], 2) ?>%
    <br><small>Lignes hors tolérance <i class="fa fa-arrow-right"></i> Facture BLOQUÉE (statut_validation = BLOQUEE)</small>
</div>

<!-- Détail ligne par ligne -->
<div class="panel panel-default">
    <div class="panel-heading">Analyse ligne par ligne (BC vs Réception acceptée vs Facture)</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Ref</th>
                        <th>BC commandé</th>
                        <th>Réception<br>acceptée (cumul)</th>
                        <th>Déjà<br>facturé</th>
                        <th>Facturable<br>(accepté - facturé)</th>
                        <th>Facturé<br>sur cette facture</th>
                        <th>Écart qté</th>
                        <th>Prix BC</th>
                        <th>Prix facture</th>
                        <th>Écart prix %</th>
                        <th>TVA BC</th>
                        <th>TVA facture</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($detail['controle']['details'] as $d): ?>
                    <tr class="<?= $d['bloque'] ? 'danger' : ($d['manquant'] ? 'warning' : 'success') ?>">
                        <td>
                            <strong><?= esc($d['designation']) ?></strong><br>
                            <small class="text-muted"><?= esc($d['reference']) ?></small>
                        </td>
                        <td><?= esc($d['reference']) ?></td>
                        <td><?= number_format($d['qte_commandee'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($d['qte_acceptee'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($d['qte_deja_facturee'], 0, ' ', ' ') ?></td>
                        <td class="text-success"><strong><?= number_format($d['qte_facturable'], 0, ' ', ' ') ?></strong></td>
                        <td><?= number_format($d['qte_facturee'], 0, ' ', ' ') ?></td>
                        <td class="<?= $d['ecart_quantite'] > 0 ? 'text-danger' : ($d['ecart_quantite'] < 0 ? 'text-warning' : 'text-success') ?>">
                            <?= $d['ecart_quantite'] > 0 ? '+' : '' ?><?= number_format($d['ecart_quantite'], 0, ' ', ' ') ?>
                            <br><small>(<?= $d['ecart_quantite_pct'] ?>%)</small>
                        </td>
                        <td><?= number_format($d['prix_bc'], 2, ',', ' ') ?></td>
                        <td><?= number_format($d['prix_facture'], 2, ',', ' ') ?></td>
                        <td class="<?= $d['prix_ok'] ? 'text-success' : 'text-danger' ?>">
                            <?= $d['ecart_prix_pct'] > 0 ? '+' : '' ?><?= number_format($d['ecart_prix_pct'], 2) ?>%
                        </td>
                        <td><?= number_format($d['taux_tva_bc'], 2) ?>%</td>
                        <td><?= number_format($d['taux_tva_facture'], 2) ?>%</td>
                        <td>
                            <?php if (!empty($d['manquant'])): ?>
                            <span class="label label-warning">Non facturé</span>
                            <?php elseif (!empty($d['bloque'])): ?>
                            <span class="label label-danger">BLOQUÉ</span>
                            <br><small class="text-danger"><?= esc($d['motif_bloque']) ?></small>
                            <?php else: ?>
                            <span class="label label-success">CONFORME</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Écarts enregistrés -->
<?php if (!empty($detail['ecarts'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Écarts enregistrés (rapprochement_ecart)</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Écart qté</th>
                        <th>Écart montant</th>
                        <th>Motif bloqué</th>
                        <th>Décision</th>
                        <th>Décidé par</th>
                        <th>Date décision</th>
                        <th>Commentaire</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($detail['ecarts'] as $e): ?>
                    <tr class="<?= $e['decision'] === 'BLOQUER' ? 'warning' : '' ?>">
                        <td><?= esc($e['designation'] ?? 'Article #' . $e['article_id']) ?></td>
                        <td><?= $e['ecart_quantite'] ?></td>
                        <td><?= number_format($e['ecart_montant'], 2, ',', ' ') ?></td>
                        <td><?= esc($e['motif_bloque']) ?></td>
                        <td>
                            <?php
                                $decBadges = ['BLOQUER' => 'label-warning', 'ACCEPTER' => 'label-success', 'PARTIEL' => 'label-info', 'AVOIR' => 'label-primary'];
                                $badge = $decBadges[$e['decision']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $e['decision'] ?></span>
                        </td>
                        <td><?= esc($e['decider_par'] ?? '—') ?></td>
                        <td><?= $e['date_decision'] ? date('d/m/Y H:i', strtotime($e['date_decision'])) : '—' ?></td>
                        <td><?= esc($e['commentaire'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>

<?= $this->endSection() ?>
