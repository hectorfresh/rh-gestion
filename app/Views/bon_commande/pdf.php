<?= view('partials/page_header', ['titre' => 'Bon de commande #'.$bc['id']]) ?>

<h2>Bon de commande</h2>
<p><strong>Référence :</strong> <?= esc($bc['reference']) ?></p>
<p><strong>Fournisseur :</strong> <?= esc($bc['fournisseur_nom']) ?></p>
<p><strong>Date :</strong> <?= date('d/m/Y', strtotime($bc['date_creation'])) ?></p>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Produit</th>
            <th>Réf.</th>
            <th>Qté</th>
            <th>Prix unitaire</th>
            <th>Total ligne</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= esc($l['designation']) ?></td>
                <td><?= esc($l['reference']) ?></td>
                <td><?= $l['quantite_commandee'] ?></td>
                <td><?= number_format($l['prix_unitaire'], 0, ' ', ' ') ?> Ar</td>
                <td><?= number_format($l['quantite_commandee'] * $l['prix_unitaire'], 0, ' ', ' ') ?> Ar</td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p><strong>HT :</strong> <?= number_format($bc['montant_ht'], 0, ' ', ' ') ?> Ar</p>
<p><strong>TVA (20 %) :</strong> <?= number_format($bc['montant_tva'], 0, ' ', ' ') ?> Ar</p>
<p><strong>TTC :</strong> <?= number_format($bc['montant_ttc'], 0, ' ', ' ') ?> Ar</p>

<p>Statut : <span class="badge badge-<?= $bc['statut'] === 'VALIDÉ' ? 'success' : 'warning' ?>"><?= ucfirst($bc['statut']) ?></span></p>

<p><a href="/bon_commande" class="btn btn-default">Retour</a> | <a href="/facture/creer/<?= $bc['id'] ?>" class="btn btn-primary">Créer la facture</a></p>