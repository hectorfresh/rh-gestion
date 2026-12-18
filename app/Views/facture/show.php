<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Facture #' . $detail['facture']['id']]) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Facture #<?= $detail['facture']['id'] ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/facture" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
        <?php if (!empty($detail['facture']['bon_commande_id'])): ?>
        <a href="/facture/controle/<?= $detail['facture']['id'] ?>" class="btn btn-info">
            <i class="fa fa-balance-scale"></i> Contrôle 3-voies
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Fournisseur</dt>
                    <dd><?= esc($detail['facture']['fournisseur_nom'] ?? '—') ?></dd>
                    <dt>N° facture</dt>
                    <dd><?= esc($detail['facture']['numero_facture']) ?></dd>
                    <dt>Date facture</dt>
                    <dd><?= date('d/m/Y', strtotime($detail['facture']['date_facture'])) ?></dd>
                    <dt>Date échéance</dt>
                    <dd><?= date('d/m/Y', strtotime($detail['facture']['date_echeance'])) ?></dd>
                    <dt>BC lié</dt>
                    <dd>
                        <?php if (!empty($detail['facture']['bc_reference'])): ?>
                        <a href="/bon_commande/show/<?= $detail['facture']['bon_commande_id'] ?>">
                            <?= esc($detail['facture']['bc_reference']) ?>
                        </a>
                        <?php else: ?>
                        —
                        <?php endif; ?>
                    </dd>
                    <dt>Taux TVA</dt>
                    <dd><?= number_format($detail['facture']['taux_tva'], 2) ?>%</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Statuts</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Validation</dt>
                    <dd>
                        <?php
                            $badges = ['EN_ATTENTE' => 'label-primary', 'VALIDEE' => 'label-success', 'BLOQUEE' => 'label-warning', 'REFUSEE' => 'label-danger'];
                            $badge = $badges[$detail['facture']['statut_validation']] ?? 'label-default';
                        ?>
                        <span class="label <?= $badge ?>"><?= $detail['facture']['statut_validation'] ?></span>
                    </dd>
                    <dt>Règlement</dt>
                    <dd>
                        <?php
                            $regBadges = ['À_PAYER' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'SOLDEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                            $badge = $regBadges[$detail['facture']['statut_reglement']] ?? 'label-default';
                        ?>
                        <span class="label <?= $badge ?>"><?= $detail['facture']['statut_reglement'] ?></span>
                    </dd>
                    <?php if (!empty($detail['facture']['utilisateur_valide'])): ?>
                    <dt>Validée par</dt>
                    <dd><?= esc(($detail['facture']['valide_par_prenom'] ?? '') . ' ' . ($detail['facture']['valide_par_nom'] ?? '')) ?></dd>
                    <dt>Date validation</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($detail['facture']['date_validation'])) ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($detail['facture']['commentaire_validation'])): ?>
                    <dt>Commentaire validation</dt>
                    <dd><?= esc($detail['facture']['commentaire_validation']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Montants -->
<div class="row mb-3">
    <div class="col-md-4">
        <div class="panel panel-primary">
            <div class="panel-heading">Montant HT</div>
            <div class="panel-body text-center">
                <h3><?= number_format($detail['facture']['montant_ht'], 2, ',', ' ') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="panel panel-warning">
            <div class="panel-heading">TVA (<?= number_format($detail['facture']['taux_tva'], 2) ?>%)</div>
            <div class="panel-body text-center">
                <h3><?= number_format($detail['facture']['montant_tva'], 2, ',', ' ') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="panel panel-success">
            <div class="panel-heading">Total TTC</div>
            <div class="panel-body text-center">
                <h3><?= number_format($detail['facture']['montant_ttc'], 2, ',', ' ') ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Règlement -->
<div class="row mb-3">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">État du règlement</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Total TTC</dt>
                    <dd><strong><?= number_format($detail['facture']['montant_ttc'], 2, ',', ' ') ?></strong></dd>
                    <dt>Total payé</dt>
                    <dd><strong class="text-success"><?= number_format($detail['total_paye'], 2, ',', ' ') ?></strong></dd>
                    <dt>Reste à payer</dt>
                    <dd><strong class="text-danger"><?= number_format(max(0, $detail['facture']['montant_ttc'] - $detail['total_paye']), 2, ',', ' ') ?></strong></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Actions</div>
            <div class="panel-body">
                <?php if ($detail['facture']['statut_validation'] === 'VALIDEE' && in_array($detail['facture']['statut_reglement'], ['À_PAYER', 'PARTIELLEMENT_PAYEE', 'EN_RETARD'])): ?>
                <a href="/facture/paiement/<?= $detail['facture']['id'] ?>" class="btn btn-success btn-block">
                    <i class="fa fa-money"></i> Enregistrer un paiement
                </a>
                <?php endif; ?>
                <?php if ($detail['facture']['statut_validation'] === 'BLOQUEE' && in_array($currentUser['role'] ?? '', ['finance', 'dg'])): ?>
                <a href="/facture/show/<?= $detail['facture']['id'] ?>" class="btn btn-warning btn-block">
                    <i class="fa fa-unlock"></i> Débloquer (Finance/DG)
                </a>
                <?php endif; ?>
                <?php if ($detail['facture']['statut_validation'] === 'EN_ATTENTE' && in_array($currentUser['role'] ?? '', ['finance', 'dg'])): ?>
                <button class="btn btn-primary btn-block" data-toggle="modal" data-target="#modalValider">
                    <i class="fa fa-check"></i> Valider manuellement
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Lignes de facture -->
<div class="panel panel-default">
    <div class="panel-heading">Lignes de facture</div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Ref</th>
                        <th>Qté</th>
                        <th>Prix unitaire</th>
                        <th>TVA %</th>
                        <th>Remise %</th>
                        <th>Montant HT</th>
                        <th>Montant TTC</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($detail['lignes'] as $l):
                        $ht = (float) $l['prix_unitaire'] * (int) $l['quantite'] * (1 - (float) ($l['remise_pourcent'] ?? 0) / 100);
                        $tva = $ht * ((float) ($l['taux_tva_fige'] ?? $detail['facture']['taux_tva']) / 100);
                    ?>
                    <tr>
                        <td><?= esc($l['designation']) ?></td>
                        <td><?= esc($l['reference']) ?></td>
                        <td><?= number_format($l['quantite'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td><?= number_format($l['taux_tva_fige'] ?? $detail['facture']['taux_tva'], 2) ?>%</td>
                        <td><?= number_format($l['remise_pourcent'] ?? 0, 2) ?>%</td>
                        <td><?= number_format($ht, 2, ',', ' ') ?></td>
                        <td><?= number_format($ht + $tva, 2, ',', ' ') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Paiements -->
<?php if (!empty($detail['paiements'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Historique des paiements</div>
    <div class="panel-body">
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
                    <?php foreach($detail['paiements'] as $p): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                        <td class="text-right"><strong><?= number_format($p['montant'], 2, ',', ' ') ?></strong></td>
                        <td><?= esc($p['mode_paiement']) ?></td>
                        <td><?= esc($p['reference']) ?></td>
                        <td><?= esc(($p['user_prenom'] ?? '') . ' ' . ($p['user_nom'] ?? '')) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Écarts rapprochement -->
<?php if (!empty($detail['ecarts'])): ?>
<div class="panel panel-default">
    <div class="panel-heading">Écarts de rapprochement 3-voies</div>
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
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal validation manuelle -->
<div class="modal fade" id="modalValider" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Validation manuelle de la facture</h4>
            </div>
            <form id="formValiderManuelle" method="post" action="/facture/valider_bloquee/<?= $detail['facture']['id'] ?>
    <?= csrf_field() ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Décision <span class="text-danger">*</span></label>
                        <select name="decision" class="form-control" required>
                            <option value="ACCEPTER">Accepter (valider tout)</option>
                            <option value="PARTIEL">Partiel (rejeter l'excédent)</option>
                            <option value="AVOIR">Demander un avoir</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Commentaire / Motif <span class="text-danger">*</span></label>
                        <textarea name="commentaire" class="form-control" rows="3" required placeholder="Justifiez la décision..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Valider</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
