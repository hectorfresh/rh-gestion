<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Échéancier fournisseurs']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Échéancier des paiements fournisseurs</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/paiement_fournisseur/a_payer" class="btn btn-default"><i class="fa fa-arrow-left"></i> Factures à payer</a>
        <a href="/paiement_fournisseur/retards" class="btn btn-danger">
            <i class="fa fa-exclamation-triangle"></i> Retards
        </a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Fournisseur</label>
                <select name="fournisseur_id" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <?php foreach($fournisseurs as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= ($filtres['fournisseur_id'] ?? '') == $f['id'] ? 'selected' : '' ?>>
                        <?= esc($f['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Du</label>
                <input type="date" name="date_debut" class="form-control" value="<?= esc($filtres['date_debut'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Au</label>
                <input type="date" name="date_fin" class="form-control" value="<?= esc($filtres['date_fin'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-default">Filtrer</button>
        </form>
    </div>
</div>

<?php if (empty($echeancier)): ?>
<div class="alert alert-info">Aucune échéance dans la période sélectionnée.</div>
<?php else: ?>
<?php foreach($echeancier as $periode): ?>
<div class="panel panel-default mb-3">
    <div class="panel-heading">
        <h3 class="panel-title">
            <?= date('F Y', strtotime($periode['periode'] . '-01')) ?>
            <span class="pull-right">
                <span class="label label-primary">TTC: <?= number_format($periode['total_ttc'], 2, ',', ' ') ?></span>
                <span class="label label-warning">Avoirs: <?= number_format($periode['total_avoirs'], 2, ',', ' ') ?></span>
                <span class="label label-success">Payé: <?= number_format($periode['total_paye'], 2, ',', ' ') ?></span>
                <span class="label label-danger">Reste: <?= number_format($periode['total_reste'], 2, ',', ' ') ?></span>
            </span>
        </h3>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Fournisseur</th>
                        <th>Date facture</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Avoirs</th>
                        <th>Payé</th>
                        <th>Reste</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($periode['factures'] as $f):
                        $enRetard = $f['en_retard'] ?? false;
                        $reste = (float) ($f['reste_a_payer'] ?? 0);
                    ?>
                    <tr class="<?= $enRetard ? 'danger' : '' ?>">
                        <td>
                            <a href="/facture/show/<?= $f['id'] ?>"><?= esc($f['numero_facture']) ?></a>
                        </td>
                        <td><?= esc($f['fournisseur_nom']) ?></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td class="<?= $enRetard ? 'text-danger' : '' ?>">
                            <?= date('d/m/Y', strtotime($f['date_echeance'])) ?>
                        </td>
                        <td class="text-right"><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['total_avoirs'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['total_paye'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right text-danger"><strong><?= number_format($reste, 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $regBadges = ['À_PAYER' => 'label-primary', 'PARTIELLEMENT_PAYEE' => 'label-warning', 'SOLDEE' => 'label-success', 'EN_RETARD' => 'label-danger'];
                                $badge = $regBadges[$f['statut_reglement']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $f['statut_reglement'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?= $this->endSection() ?>
