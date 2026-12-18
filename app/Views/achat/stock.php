<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Vérification du stock — DA #' . $demande['id']]) ?>

<h2>Vérification du stock — DA #<?= (int) $demande['id'] ?></h2>
<p>Les quantités disponibles sont calculées sur les lots utilisables, après déduction des réservations actives.</p>

<?php if (! in_array($demande['statut_achat'] ?? '', ['STOCK_A_CONFIRMER', 'CONSULTATION_A_LANCER', 'SATISFAITE_PAR_STOCK'], true) && $role === 'acheteur'): ?>
    <form method="post" action="<?= site_url('achats/' . $demande['id'] . '/stock') ?>">
        <?= csrf_field() ?>
        <button class="btn btn-primary" type="submit">Vérifier et réserver le stock</button>
    </form>
<?php endif; ?>

<div class="table-responsive mt-3">
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Article</th>
                <th>Type</th>
                <th>Demandé</th>
                <th>Stock disponible</th>
                <th>Quantité réelle confirmée</th>
                <th>Réservé / couvert</th>
                <th>À acheter</th>
                <th>État</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($demande['lignes'] as $ligne): ?>
            <tr>
                <td><?= esc($ligne['article_code'] . ' — ' . $ligne['article_libelle']) ?></td>
                <td><?= esc($ligne['article_type']) ?></td>
                <td><?= (int) $ligne['quantite'] ?> <?= esc($ligne['unite_mesure']) ?></td>
                <td><?= (int) $ligne['stock_disponible'] ?></td>
                <td><?= $ligne['qte_stock_confirmee'] === null ? '—' : (int) $ligne['qte_stock_confirmee'] ?></td>
                <td><?= (int) $ligne['qte_stock_couverte'] ?></td>
                <td><?= (int) $ligne['qte_a_acheter'] ?></td>
                <td><?= esc($ligne['statut_ligne']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php $aConfirmer = array_filter($demande['lignes'], static fn (array $ligne): bool => ($ligne['statut_ligne'] ?? '') === 'ATTENTE_MAGASINIER'); ?>
<?php if ($aConfirmer !== [] && $role === 'magasinier'): ?>
    <h3>Confirmation des matières premières</h3>
    <p>Indiquez pour chaque ligne la quantité réelle constatée en magasin.</p>
    <form method="post" action="<?= site_url('achats/' . $demande['id'] . '/stock/confirmer') ?>">
        <?= csrf_field() ?>
        <?php foreach ($aConfirmer as $ligne): ?>
            <div class="form-group">
                <label for="qte-<?= (int) $ligne['id'] ?>"><?= esc($ligne['article_libelle']) ?> (sur <?= (int) $ligne['stock_disponible'] ?> déclaré disponible)</label>
                <input class="form-control" id="qte-<?= (int) $ligne['id'] ?>" type="number" min="0" max="<?= (int) $ligne['stock_disponible'] ?>" name="quantites[<?= (int) $ligne['id'] ?>]" required>
            </div>
        <?php endforeach; ?>
        <button class="btn btn-success" type="submit">Confirmer et réserver</button>
    </form>
<?php endif; ?>

<p class="mt-3"><strong>Statut de l’étape achat :</strong> <?= esc($demande['statut_achat'] ?? 'EN_ATTENTE_STOCK') ?></p>
<a class="btn btn-default" href="<?= site_url('achats') ?>">Retour à la liste</a>

<?= $this->endSection() ?>
