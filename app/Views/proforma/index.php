<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Proformas']) ?>

<h2>Proformas – Demande <?= $demandeId ?></h2>

<table class="table table-striped">
    <thead>
        <tr>
            <th>Fournisseur</th>
            <th>Montant total (Ar)</th>
            <th>Délai livraison (j)</th>
            <th>Distance (km)</th>
            <th>Choisie</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($proformas as $p): ?>
            <tr>
                <td><?= esc($p['fournisseur_nom']) ?></td>
                <td><?= number_format($p['montant_total'], 0, ' ', ' ') ?> Ar</td>
                <td><?= $p['delai_livraison'] ?> j</td>
                <td><?= number_format(/* distance calculée */ 0, 2) ?></td>
                <td><span class="badge <?= $p['est_choisi'] ? 'bg-success' : 'bg-secondary' ?>"><?= $p['est_choisi'] ? 'Oui' : 'Non' ?></span></td>
                <td>
                    <a href="/proforma/comparatif/<?= $demandeId ?>" class="btn btn-small btn-info">Comparer</a>
                    <?php if (!$p['est_choisi']): ?>
                        <a href="/proforma/choisir/<?= $demandeId ?>/<?= $p['id'] ?>" class="btn btn-small btn-primary">Sélectionner</a>
                    <?php else: ?>
                        <span class="text-secondary">Déjà choisi</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p><a href="/demande_achat" class="btn btn-default">Retour</a></p>

<?= $this->endSection() ?>
