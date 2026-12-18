<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Comparatif des offres — DA #' . $comparatif['demande']['id']]) ?>

<h2>Comparatif des offres — DA #<?= (int) $comparatif['demande']['id'] ?></h2>
<p>Règle appliquée : <?= ! empty($comparatif['demande']['urgence']) ? 'urgence : livraison, prix, paiement' : 'normal : prix, puis livraison si écart de prix ≤ ' . esc($comparatif['seuil']['seuil_ecart_prixpourcent'] ?? 1) . ' %, puis paiement' ?>.</p>
<p>Seuil de consultation : <?= number_format((float) $comparatif['seuil']['montant_seuil'], 0, ',', ' ') ?> Ar. Montant estimé du manque : <?= number_format((float) $comparatif['montant_manquant_estime'], 0, ',', ' ') ?> Ar.</p>

<?php if ($comparatif['consultation_bloquee']): ?>
    <div class="alert alert-danger"><?= esc($comparatif['message_blocage']) ?> Offres reçues : <?= count($comparatif['offres']) ?>/<?= (int) $comparatif['offres_minimum'] ?>.</div>
<?php endif; ?>
<?php if ($comparatif['offres'] === []): ?>
    <div class="alert alert-info">Aucune offre reçue. <a href="<?= site_url('achats/' . $comparatif['demande']['id'] . '/offres') ?>">Saisir une pro-forma</a>.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Critère</th>
                    <?php foreach ($comparatif['offres'] as $offre): ?>
                        <th class="<?= $offre['est_recommandee'] ? 'success' : '' ?>">
                            <?= esc($offre['fournisseur_nom']) ?>
                            <?php if ($offre['est_recommandee']): ?><span class="label label-success">Recommandation</span><?php endif; ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr><th>Montant total</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= number_format((float) $offre['montant_total'], 0, ',', ' ') ?> Ar</td><?php endforeach; ?></tr>
                <tr><th>Délai livraison</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= (int) $offre['delai_livraison'] ?> j</td><?php endforeach; ?></tr>
                <tr><th>Délai paiement</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= (int) $offre['delai_paiement'] ?> j</td><?php endforeach; ?></tr>
                <tr><th>Qualité</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= esc($offre['qualite']) ?></td><?php endforeach; ?></tr>
                <tr><th>Conditions</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= nl2br(esc($offre['conditions'] ?? '—')) ?></td><?php endforeach; ?></tr>
                <tr><th>Écart prix vs recommandation</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= number_format((float) $offre['ecart_prix_ar'], 0, ',', ' ') ?> Ar (<?= number_format((float) $offre['ecart_prix_pourcent'], 2, ',', ' ') ?> %)</td><?php endforeach; ?></tr>
                <tr><th>Écart livraison</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= sprintf('%+d', (int) $offre['ecart_livraison_jours']) ?> j</td><?php endforeach; ?></tr>
                <tr><th>Écart paiement</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= sprintf('%+d', (int) $offre['ecart_paiement_jours']) ?> j</td><?php endforeach; ?></tr>
                <tr><th>Avantages</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= esc(implode(' ; ', $offre['avantages'])) ?></td><?php endforeach; ?></tr>
                <tr><th>Inconvénients</th><?php foreach ($comparatif['offres'] as $offre): ?><td><?= esc(implode(' ; ', $offre['inconvenients'])) ?></td><?php endforeach; ?></tr>
            </tbody>
        </table>
    </div>
    <?php if ($comparatif['recommandation']): ?>
        <div class="alert alert-success">
            Proposition du système : <strong><?= esc($comparatif['recommandation']['fournisseur_nom']) ?></strong>
            pour <?= number_format((float) $comparatif['recommandation']['montant_total'], 0, ',', ' ') ?> Ar.
        </div>
    <?php endif; ?>
    <?php if ($role === 'acheteur' && ! $comparatif['consultation_bloquee']): ?>
        <form method="post" action="<?= site_url('achats/' . $comparatif['demande']['id'] . '/choix') ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="offre-id">Proposition de l’acheteur</label>
                <select class="form-control" id="offre-id" name="offre_id" required>
                    <?php foreach ($comparatif['offres'] as $offre): ?>
                        <option value="<?= (int) $offre['id'] ?>" <?= $offre['est_recommandee'] ? 'selected' : '' ?>>
                            <?= esc($offre['fournisseur_nom']) ?> — <?= number_format((float) $offre['montant_total'], 0, ',', ' ') ?> Ar
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="motif">Motif de la proposition</label>
                <textarea class="form-control" id="motif" name="motif" maxlength="5000" required></textarea>
            </div>
            <button class="btn btn-primary" type="submit">Proposer et lancer les validations</button>
        </form>
    <?php endif; ?>
<?php endif; ?>
<p><a class="btn btn-default" href="<?= site_url('achats/' . $comparatif['demande']['id'] . '/offres') ?>">Retour aux offres</a></p>

<?= $this->endSection() ?>
