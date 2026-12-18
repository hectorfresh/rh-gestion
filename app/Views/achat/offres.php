<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Offres fournisseurs — DA #' . $demande['id']]) ?>

<h2>Saisie des pro-formas — DA #<?= (int) $demande['id'] ?></h2>
<p>Quantités à consulter : seules les quantités manquantes sont achetées. Maximum : cinq fournisseurs.</p>

<?php if ($peutSaisir && count($offres) < $limiteOffres): ?>
<form method="post" action="<?= site_url('achats/' . $demande['id'] . '/offres') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-row">
        <div class="form-group col-md-4">
            <label for="fournisseur">Fournisseur</label>
            <select class="form-control" id="fournisseur" name="fournisseur_id" required>
                <option value="">Choisir…</option>
                <?php foreach ($fournisseurs as $fournisseur): ?>
                    <option value="<?= (int) $fournisseur['id'] ?>"><?= esc($fournisseur['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group col-md-2">
            <label for="delai-livraison">Livraison (jours)</label>
            <input class="form-control" id="delai-livraison" type="number" name="delai_livraison" min="0" required>
        </div>
        <div class="form-group col-md-2">
            <label for="delai-paiement">Paiement (jours)</label>
            <input class="form-control" id="delai-paiement" type="number" name="delai_paiement" min="0" required>
        </div>
        <div class="form-group col-md-4">
            <label for="qualite">Qualité</label>
            <select class="form-control" id="qualite" name="qualite" required>
                <option value="STANDARD">Standard</option>
                <option value="SUP">Supérieure</option>
                <option value="PREMIUM">Premium</option>
            </select>
        </div>
    </div>
    <h3>Prix unitaires proposés</h3>
    <?php foreach ($demande['lignes'] as $ligne): ?>
        <?php if ((int) $ligne['qte_a_acheter'] > 0): ?>
            <div class="form-group">
                <label for="prix-<?= (int) $ligne['id'] ?>"><?= esc($ligne['article_libelle']) ?> — <?= (int) $ligne['qte_a_acheter'] ?> <?= esc($ligne['unite_mesure']) ?> à acheter (Ar/unité)</label>
                <input class="form-control" id="prix-<?= (int) $ligne['id'] ?>" type="number" name="lignes[<?= (int) $ligne['id'] ?>]" min="0.01" step="0.01" required>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="form-group">
        <label for="conditions">Conditions particulières</label>
        <textarea class="form-control" id="conditions" name="conditions" rows="3" maxlength="5000"></textarea>
    </div>
    <div class="form-group">
        <label for="proforma">Fichier de pro-forma (PDF, JPG ou PNG — 5 Mo max.)</label>
        <input class="form-control" id="proforma" type="file" name="fichier_proforma" accept=".pdf,.jpg,.jpeg,.png" required>
    </div>
    <button class="btn btn-primary" type="submit">Enregistrer l’offre</button>
</form>
<?php elseif (! $peutSaisir): ?>
    <div class="alert alert-info">La DA est entièrement couverte par le stock : aucune offre ni commande n’est nécessaire.</div>
<?php else: ?>
    <div class="alert alert-warning">La consultation a atteint sa limite de cinq offres.</div>
<?php endif; ?>

<h3>Offres reçues (<?= count($offres) ?>/<?= (int) $limiteOffres ?>)</h3>
<div class="table-responsive">
    <table class="table table-bordered">
        <thead><tr><th>Fournisseur</th><th>Total estimé</th><th>Livraison</th><th>Paiement</th><th>Qualité</th><th>Conditions</th><th>Pro-forma</th></tr></thead>
        <tbody>
        <?php foreach ($offres as $offre): ?>
            <tr>
                <td><?= esc($offre['fournisseur_nom']) ?></td>
                <td><?= number_format((float) $offre['montant_total'], 0, ',', ' ') ?> Ar</td>
                <td><?= (int) $offre['delai_livraison'] ?> j</td>
                <td><?= (int) $offre['delai_paiement'] ?> j</td>
                <td><?= esc($offre['qualite']) ?></td>
                <td><?= nl2br(esc($offre['conditions'] ?? '—')) ?></td>
                <td>
                    <?php if (! empty($offre['fichier_proforma'])): ?>
                        <a href="<?= site_url('achats/proformas/' . $offre['id']) ?>">Télécharger le fichier</a>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<a class="btn btn-info" href="<?= site_url('achats/' . $demande['id'] . '/comparatif') ?>">Voir le comparatif</a>
<a class="btn btn-default" href="<?= site_url('achats/' . $demande['id'] . '/stock') ?>">Retour au stock</a>

<?= $this->endSection() ?>
