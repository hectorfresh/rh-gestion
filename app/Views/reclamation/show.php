<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Détail réclamation #' . $reclamation['id']]) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Réclamation #<?= $reclamation['id'] ?></h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/reclamation" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
        <a href="/reclamation/envoyer_email/<?= $reclamation['id'] ?>" class="btn btn-default">
            <i class="fa fa-envelope"></i> Renvoyer par email
        </a>
        <?php if ($reclamation['statut'] !== 'CLOTUREE' && in_array($reclamation['type'], ['DOMMAGE', 'MALA_QUALITE'])): ?>
        <a href="/reclamation/bon_retour/<?= $reclamation['id'] ?>" class="btn btn-danger">
            <i class="glyphicon glyphicon-share"></i> Créer bon de retour
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Date création</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($reclamation['created_at'])) ?></dd>
                    <dt>Bon de commande</dt>
                    <dd><a href="/bon_commande/show/<?= $reclamation['bc_id'] ?>"><?= esc($reclamation['bc_reference']) ?></a></dd>
                    <dt>Produit</dt>
                    <dd><?= esc($reclamation['reference']) ?> - <?= esc($reclamation['designation']) ?></dd>
                    <dt>Type</dt>
                    <dd>
                        <?php
                            $badges = [
                                'DOMMAGE' => 'label-danger',
                                'MALA_QUALITE' => 'label-warning',
                                'RETARD' => 'label-info',
                                'AUTRE' => 'label-default'
                            ];
                            $labels = [
                                'DOMMAGE' => 'Détérioration',
                                'MALA_QUALITE' => 'Mauvaise qualité',
                                'RETARD' => 'Retard livraison',
                                'AUTRE' => 'Autre'
                            ];
                            $badge = $badges[$reclamation['type']] ?? 'label-default';
                            $label = $labels[$reclamation['type']] ?? $reclamation['type'];
                        ?>
                        <span class="label <?= $badge ?>"><?= $label ?></span>
                    </dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php
                            $statutBadges = [
                                'OUVERTE' => 'label-primary',
                                'EN_COURS' => 'label-warning',
                                'CLOTUREE' => 'label-success'
                            ];
                            $statutBadge = $statutBadges[$reclamation['statut']] ?? 'label-default';
                        ?>
                        <span class="label <?= $statutBadge ?>"><?= $reclamation['statut'] ?></span>
                    </dd>
                    <?php if ($reclamation['statut'] === 'CLOTUREE'): ?>
                    <dt>Clôturée le</dt>
                    <dd><?= date('d/m/Y H:i', strtotime($reclamation['date_cloture'])) ?></dd>
                    <dt>Clôturée par</dt>
                    <dd><?= esc(($reclamation['cloture_par_prenom'] ?? '') . ' ' . ($reclamation['cloture_par_nom'] ?? '')) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Détails de la ligne concernée</div>
            <div class="panel-body">
                <?php if (!empty($receptionLigne)): ?>
                <dl class="dl-horizontal">
                    <dt>Qté reçue</dt>
                    <dd><?= $receptionLigne['quantite_recue'] ?></dd>
                    <dt>Qté acceptée</dt>
                    <dd><?= $receptionLigne['quantite_acceptee'] ?></dd>
                    <dt>Qté refusée (quarantaine)</dt>
                    <dd><?= $receptionLigne['quantite_refusee'] ?></dd>
                    <dt>Unité</dt>
                    <dd><?= esc($receptionLigne['unite_mesure']) ?></dd>
                </dl>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">Commentaire</div>
            <div class="panel-body">
                <p><?= nl2br(esc($reclamation['commentaire'])) ?></p>
            </div>
        </div>
    </div>
</div>

<?php if ($reclamation['statut'] !== 'CLOTUREE'): ?>
<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">Changer le statut</div>
            <div class="panel-body">
                <form id="formStatut" method="post" action="/reclamation/changer_statut/<?= $reclamation['id'] ?>
    <?= csrf_field() ?>">
                    <div class="form-group">
                        <label>Nouveau statut</label>
                        <select name="statut" class="form-control" required>
                            <option value="OUVERTE" <?= $reclamation['statut'] === 'OUVERTE' ? 'selected' : '' ?>>OUVERTE</option>
                            <option value="EN_COURS" <?= $reclamation['statut'] === 'EN_COURS' ? 'selected' : '' ?>>EN COURS</option>
                            <option value="CLOTUREE" <?= $reclamation['statut'] === 'CLOTUREE' ? 'selected' : '' ?>>CLÔTURÉE</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Mettre à jour</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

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
});
</script>

<?= $this->endSection() ?>
