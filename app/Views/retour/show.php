<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Détail retour #' . $retour['id']]) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Bon de retour #<?= $retour['id'] ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/retour" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Date retour</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($retour['date_retour'])) ?></dd>
                    <dt>Fournisseur</dt>
                    <dd><?= esc($retour['fournisseur_nom'] ?? '—') ?></dd>
                    <dt>Origine</dt>
                    <dd>
                        <?php if (!empty($retour['reclamation_id'])): ?>
                            <a href="/reclamation/show/<?= $retour['reclamation_id'] ?>">Réclamation #<?= $retour['reclamation_id'] ?></a>
                        <?php elseif (!empty($retour['reception_ligne_id'])): ?>
                            <a href="/bon_reception/show/<?= $retour['reception_ligne_id'] ?>">Réception ligne #<?= $retour['reception_ligne_id'] ?></a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </dd>
                    <dt>Motif</dt>
                    <dd><?= esc($retour['motif_retour']) ?></dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php
                            $statutBadges = [
                                'EN_COURS' => 'label-primary',
                                'RECU' => 'label-warning',
                                'TRAITE' => 'label-success'
                            ];
                            $statutBadge = $statutBadges[$retour['statut']] ?? 'label-default';
                        ?>
                        <span class="label <?= $statutBadge ?>"><?= $retour['statut'] ?></span>
                    </dd>
                    <?php if (!empty($retour['avoir_id'])): ?>
                    <dt>Avoir lié</dt>
                    <dd><a href="/facture/avoir/<?= $retour['avoir_id'] ?>">Avoir #<?= $retour['avoir_id'] ?></a></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Actions</div>
            <div class="panel-body">
                <form id="formStatut" method="post" action="/retour/changer_statut/<?= $retour['id'] ?>
    <?= csrf_field() ?>" class="mb-3">
                    <div class="form-group">
                        <label>Changer le statut</label>
                        <select name="statut" class="form-control" required>
                            <option value="EN_COURS" <?= $retour['statut'] === 'EN_COURS' ? 'selected' : '' ?>>EN COURS</option>
                            <option value="RECU" <?= $retour['statut'] === 'RECU' ? 'selected' : '' ?>>REÇU PAR FOURNISSEUR</option>
                            <option value="TRAITE" <?= $retour['statut'] === 'TRAITE' ? 'selected' : '' ?>>TRAITÉ (Avoir créé)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Mettre à jour</button>
                </form>

                <?php if (empty($retour['avoir_id'])): ?>
                <form id="formAvoir" method="post" action="/retour/lier_avoir/<?= $retour['id'] ?>
    <?= csrf_field() ?>">
                    <div class="form-group">
                        <label>Lier un avoir fournisseur</label>
                        <input type="number" name="avoir_id" class="form-control" placeholder="ID de l'avoir" required>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm">Lier l'avoir</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">Lignes du retour</div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Référence</th>
                                <th>Qté retournée</th>
                                <th>Motif état</th>
                                <th>État final</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($retour['lignes'] as $l): ?>
                            <tr>
                                <td><?= esc($l['designation']) ?></td>
                                <td><?= esc($l['reference']) ?></td>
                                <td><?= $l['quantite_retournee'] ?> <?= esc($l['unite_mesure'] ?? '') ?></td>
                                <td><?= esc($l['motif_etat']) ?></td>
                                <td>
                                    <?php
                                        $etatBadges = [
                                            'REPARABLE' => 'label-success',
                                            'RECYCLABLE' => 'label-info',
                                            'DECHET' => 'label-danger'
                                        ];
                                        $badge = $etatBadges[$l['etat_final']] ?? 'label-default';
                                    ?>
                                    <span class="label <?= $badge ?>"><?= $l['etat_final'] ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#formStatut').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this);
        $.post($form.attr('action'), $form.serialize(), function(response) {
            if (response.status === 'success') {
                location.reload();
            } else {
                alert('Erreur : ' + (response.message || 'Inconnue'));
            }
        }, 'json').fail(function() {
            alert('Erreur de communication');
        });
    });

    $('#formAvoir').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this);
        $.post($form.attr('action'), $form.serialize(), function(response) {
            if (response.status === 'success') {
                location.reload();
            } else {
                alert('Erreur : ' + (response.message || 'Inconnue'));
            }
        }, 'json').fail(function() {
            alert('Erreur de communication');
        });
    });
});
</script>

<?= $this->endSection() ?>
