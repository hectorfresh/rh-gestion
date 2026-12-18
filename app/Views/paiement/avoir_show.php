<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Avoir #' . $avoir['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Avoir #<?= $avoir['id'] ?></h2>
        <small>Fournisseur: <?= esc($avoir['fournisseur_nom'] ?? '—') ?> | Facture: <?= esc($avoir['numero_facture'] ?? '—') ?></small>
    </div>
    <div class="col-md-4 text-right">
        <a href="/paiement/avoirs" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
        <?php if ($avoir['statut'] === 'BROUILLON' && in_array($currentUser['role'] ?? '', ['finance', 'dg'])): ?>
        <a href="/paiement/valider_avoir/<?= $avoir['id'] ?>" class="btn btn-primary" onclick="return confirm('Valider cet avoir ?')">
            <i class="fa fa-check"></i> Valider
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Résumé -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="panel panel-<?= $avoir['statut'] === 'VALIDE' ? 'success' : ($avoir['statut'] === 'UTILISE' ? 'info' : 'warning') ?>">
            <div class="panel-body text-center">
                <h4>Statut</h4>
                <h3><?= $avoir['statut'] ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-body text-center">
                <h4>HT</h4>
                <h3><?= number_format($avoir['montant_ht'], 2, ',', ' ') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-warning">
            <div class="panel-body text-center">
                <h4>TVA (<?= number_format($avoir['taux_tva'], 2) ?>%)</h4>
                <h3><?= number_format($avoir['montant_tva'], 2, ',', ' ') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="panel panel-success">
            <div class="panel-body text-center">
                <h4>TTC</h4>
                <h3><?= number_format($avoir['montant_ttc'], 2, ',', ' ') ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <dl class="dl-horizontal">
            <dt>Date création</dt>
            <dd><?= date('d/m/Y H:i', strtotime($avoir['date_creation'])) ?></dd>
            <dt>Créé par</dt>
            <dd><?= esc(($avoir['user_prenom'] ?? '') . ' ' . ($avoir['user_nom'] ?? '')) ?></dd>
            <dt>Facture d'origine</dt>
            <dd><a href="/facture/show/<?= $avoir['facture_fournisseur_id'] ?>"><?= esc($avoir['numero_facture']) ?></a></dd>
            <dt>Motif</dt>
            <dd><?= esc($avoir['motif']) ?></dd>
        </dl>
    </div>
</div>

<!-- Lignes d'avoir -->
<div class="panel panel-default">
    <div class="panel-heading">Détail des lignes</div>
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
                    <?php foreach($avoir['lignes'] as $l):
                        $ht = (float) $l['prix_unitaire'] * (int) $l['quantite'] * (1 - (float) ($l['remise_pourcent'] ?? 0) / 100);
                        $tva = $ht * ((float) $l['taux_tva_fige'] / 100);
                    ?>
                    <tr>
                        <td><?= esc($l['designation']) ?></td>
                        <td><?= esc($l['code'] ?? $l['reference'] ?? '') ?></td>
                        <td><?= number_format($l['quantite'], 0, ' ', ' ') ?></td>
                        <td><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td><?= number_format($l['taux_tva_fige'], 2) ?>%</td>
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

<!-- Impact sur la facture -->
<div class="panel panel-default">
    <div class="panel-heading">Impact sur la facture d'origine</div>
    <div class="panel-body">
        <?php
        $facture = model('App\Models/FactureModel')->find($avoir['facture_fournisseur_id']);
        if ($facture) {
            $paye = model('App\Models/PaiementFournisseurModel')->totalPayeFacture($facture['id']);
            $avoirs = model('App\Models/PaiementFournisseurModel')->totalAvoirsFacture($facture['id']);
            $reste = max(0, (float) $facture['montant_ttc'] - $paye - $avoirs);
        ?>
        <div class="row">
            <div class="col-md-4">
                <div class="panel panel-primary">
                    <div class="panel-body text-center">
                        <h4>TTC Facture</h4>
                        <h3><?= number_format($facture['montant_ttc'], 2, ',', ' ') ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel panel-success">
                    <div class="panel-body text-center">
                        <h4>Total Avoirs</h4>
                        <h3 class="text-success"><?= number_format($avoirs, 2, ',', ' ') ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel panel-<?= $reste > 0 ? 'danger' : 'success' ?>">
                    <div class="panel-body text-center">
                        <h4>Reste à payer</h4>
                        <h3><?= number_format($reste, 2, ',', ' ') ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <?php } else { ?>
        <p class="text-muted">Facture d'origine introuvable.</p>
        <?php } ?>
    </div>
</div>

<?= $this->endSection() ?>
