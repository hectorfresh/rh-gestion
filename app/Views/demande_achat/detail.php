<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Détail demande #' . $demande['id']]) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Demande d'achat #<?= $demande['id'] ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/demande_achat" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retours</a>
        <?php if($demande['statut_libelle'] === 'Brouillon' && $demande['utilisateur_id'] == session()->get('id')): ?>
        <form method="post" action="/demande_achat/<?= $demande['id'] ?>/valider" style="display:inline">
    <?= csrf_field() ?><button class="btn btn-primary">Valider</button>
</form>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Dépôt</dt>
                    <dd><?= $demande['departement_libelle'] ?></dd>
                    <dt>Montant estimé</dt>
                    <dd><?= number_format($demande['montant_estime'], 0, ' ', ' ') ?> Ar</dd>
                    <dt>Urgence</dt>
                    <dd><?= !empty($demande['urgence']) ? 'OUI' : 'NON' ?></dd>
                    <dt>Justification</dt>
                    <dd><?= $demande['justification'] ?></dd>
                    <dt>Date de soumission</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($demande['created_at'])) ?></dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php
                        $statuts = ['Brouillon' => 'info', 'SOUMIS' => 'warning', 'APPROUVE' => 'success', 'REJETE' => 'danger'];
                        echo '<span class="label ' . ($statuts[$demande['statut_libelle'] ?? ''] ?? 'default') . '">' . ucfirst($demande['statut_libelle'] ?? '-') . '</span>';
                        ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="panel panel-default">
            <div class="panel-heading">Lignes d'achat</div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Référence</th>
                                <th>Quantité</th>
                                <th>Prix unitaire</th>
                                <th>Total ligne</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($demande['lignes'] as $l): ?>
                            <tr>
                                <td><?= $l['designation'] ?></td>
                                <td><?= $l['reference'] ?></td>
                                <td><?= $l['quantite'] ?></td>
                                <td><?= number_format($l['prix_reference'] ?? 0, 0, ' ', ' ') ?> Ar</td>
                                <td><?= number_format(($l['quantite'] ?? 0) * ($l['prix_reference'] ?? 0), 0, ' ', ' ') ?> Ar</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Parcours de validation -->
<div class="panel panel-default mt-3">
    <div class="panel-heading">Parcours de validation</div>
    <div class="panel-body">
        <h4>Étapes d'approbation</h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Niveau</th>
                        <th>Rôle</th>
                        <th>Décision</th>
                        <th>Date</th>
                        <th>Motif</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($etapes as $e): ?>
                    <tr>
                        <td>N<?= $e['level'] ?></td>
                        <td><?= $etapeRoles[$e['etape']] ?? $e['etape'] ?></td>
                        <td>
                            <?php if($e['decision'] === 'accepte'): ?>
                                <span class="label label-success">Approuvé</span>
                            <?php elseif($e['decision'] === 'refuse'): ?>
                                <span class="label label-danger">Rejeté</span>
                            <?php else: ?>
                                <span class="label label-warning">En attente</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $e['date_decision'] ? date('d/m/Y H:i', strtotime($e['date_decision'])) : '—' ?></td>
                        <td><?= $e['commentaire'] ? substr($e['commentaire'], 0, 80) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h4>Historique des statuts</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ancien statut</th>
                        <th>Nouveau statut</th>
                        <th>Validateur</th>
                        <th>Motif</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($historique as $h): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($h['date_changement'])) ?></td>
                        <td><?= $h['ancien_statut'] ?></td>
                        <td><?= $h['nouveau_statut'] ?></td>
                        <td><?= $h['utilisateur_prenom'] . ' ' . $h['utilisateur_nom'] ?></td>
                        <td><?= $h['motif'] ? substr($h['motif'], 0, 60) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Module de rejet -->
<?php if($demande['statut_libelle'] !== 'REJETE'): ?>
<div class="panel panel-default mt-3">
    <div class="panel-heading">Rejet de la demande (si applicable)</div>
    <div class="panel-body">
        <p>Pour rejeter une demande, le motif est obligatoire.</p>
        <form method="post" action="/demande_achat/<?= $demande['id'] ?>
    <?= csrf_field() ?>/rejetter">
            <div class="form-group">
                <label>Motif du rejet <span class="text-danger">*</span></label>
                <textarea name="motif" class="form-control" rows="3" required></textarea>
            </div>
            <input type="hidden" name="decision" value="rejet">
            <button type="submit" class="btn btn-danger">Rejetter la demande</button>
            <a href="/demande_achat/detail/<?= $demande['id'] ?>" class="btn btn-default">Annuler</a>
        </form>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
