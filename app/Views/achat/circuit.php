<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Circuit du choix — DA #' . $demande['id']]) ?>

<h2>Circuit de validation du choix — DA #<?= (int) $demande['id'] ?></h2>
<p>Le choix est proposé par l’acheteur, puis transmis au demandeur, au chef hiérarchique, à la finance et enfin à la DG. La décision finale revient toujours à la DG.</p>
<p>Poids de priorité : demandeur <?= ! empty($demande['urgence']) ? '2 (urgence)' : '1' ?> ; finance <?= ! empty($demande['urgence']) ? '1' : '2 (normal)' ?>.</p>

<?php if ($etapes === []): ?>
    <div class="alert alert-info">Aucune proposition de choix n’a encore été soumise.</div>
<?php else: ?>
    <?php
    $courante = null;
    foreach ($etapes as $etape) {
        if ($etape['decision'] === 'EN_ATTENTE') {
            $courante = $etape;
            break;
        }
    }
    ?>
    <div class="alert alert-info">
        <strong>Proposition acheteur — <?= esc($etapes[0]['fournisseur_nom']) ?></strong>
        — <?= number_format((float) $etapes[0]['montant_total'], 0, ',', ' ') ?> Ar
        — <?= esc($etapes[0]['statut_choix']) ?><br>
        Livraison : <?= (int) $etapes[0]['delai_livraison'] ?> j ; paiement : <?= (int) $etapes[0]['delai_paiement'] ?> j ; qualité : <?= esc($etapes[0]['qualite']) ?><br>
        <strong>Motif :</strong> <?= esc($etapes[0]['motif']) ?><br>
        <strong>Conditions :</strong> <?= nl2br(esc($etapes[0]['conditions'] ?? '—')) ?><br>
        <strong>Avantages :</strong> <?= esc($etapes[0]['avantages']) ?><br>
        <strong>Inconvénients :</strong> <?= esc($etapes[0]['inconvenients']) ?>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered">
            <thead><tr><th>Étape</th><th>Décideur</th><th>Poids</th><th>Décision</th><th>Commentaire</th></tr></thead>
            <tbody>
            <?php foreach ($etapes as $etape): ?>
                <tr class="<?= $etape['decision'] === 'EN_ATTENTE' ? 'warning' : '' ?>">
                    <td><?= (int) $etape['ordre'] ?>. <?= esc(ucfirst($etape['role_approbateur'])) ?></td>
                    <td><?= esc(trim(($etape['prenom'] ?? '') . ' ' . ($etape['nom'] ?? '')) ?: $etape['role_approbateur']) ?></td>
                    <td><?= (int) $etape['poids'] ?></td>
                    <td><?= esc($etape['decision']) ?></td>
                    <td><?= esc($etape['commentaire'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($courante && ($courante['role_approbateur'] === 'demandeur'
        ? (int) $courante['valideur_id'] === $utilisateurId
        : in_array($courante['role_approbateur'], [$role, $role === 'manager' ? 'chef_hierarchique' : ''], true))): ?>
        <form method="post" action="<?= site_url('achats/' . $demande['id'] . '/circuit') ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="decision">Décision — <?= esc($courante['role_approbateur']) ?></label>
                <select class="form-control" id="decision" name="decision" required>
                    <option value="APPROUVE">Approuver</option>
                    <option value="REJETE">Rejeter</option>
                </select>
            </div>
            <div class="form-group">
                <label for="commentaire">Commentaire</label>
                <textarea class="form-control" id="commentaire" name="commentaire" maxlength="5000"></textarea>
            </div>
            <button class="btn btn-primary" type="submit">Enregistrer la décision</button>
        </form>
    <?php endif; ?>
<?php endif; ?>
<p><a class="btn btn-default" href="<?= site_url('achats') ?>">Retour aux demandes</a></p>

<?= $this->endSection() ?>
