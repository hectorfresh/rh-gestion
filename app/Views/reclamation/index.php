<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Réclamations']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Liste des réclamations</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/bon_reception" class="btn btn-default"><i class="fa fa-arrow-left"></i> Réceptions</a>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableReclamations">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>BC</th>
                        <th>Produit</th>
                        <th>Type</th>
                        <th>Statut</th>
                        <th>Commentaire</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reclamations as $r): ?>
                    <tr>
                        <td>#<?= $r['id'] ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                        <td>
                            <a href="/bon_commande/show/<?= $r['bc_id'] ?>"><?= esc($r['bc_reference']) ?></a>
                        </td>
                        <td><?= esc($r['prod_ref'] ?? '') ?> - <?= esc($r['prod_designation'] ?? '') ?></td>
                        <td>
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
                                $badge = $badges[$r['type']] ?? 'label-default';
                                $label = $labels[$r['type']] ?? $r['type'];
                            ?>
                            <span class="label <?= $badge ?>"><?= $label ?></span>
                        </td>
                        <td>
                            <?php
                                $statutBadges = [
                                    'OUVERTE' => 'label-primary',
                                    'EN_COURS' => 'label-warning',
                                    'CLOTUREE' => 'label-success'
                                ];
                                $statutBadge = $statutBadges[$r['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $statutBadge ?>"><?= $r['statut'] ?></span>
                        </td>
                        <td><?= esc(mb_strimwidth($r['commentaire'], 0, 80, '...')) ?></td>
                        <td>
                            <a href="/reclamation/show/<?= $r['id'] ?>" class="btn btn-xs btn-default" title="Voir">
                                <i class="glyphicon glyphicon-eye-open"></i> Voir
                            </a>
                            <?php if ($r['statut'] !== 'CLOTUREE' && in_array($r['type'], ['DOMMAGE', 'MALA_QUALITE'])): ?>
                            <a href="/reclamation/bon_retour/<?= $r['id'] ?>" class="btn btn-xs btn-danger" title="Créer bon de retour">
                                <i class="glyphicon glyphicon-share"></i> Retour
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tableReclamations').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
