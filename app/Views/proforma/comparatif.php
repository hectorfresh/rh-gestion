<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Comparatif des offres']) ?>

<h2>Comparatif Prix / Délai / Distance</h2>

<?php if(!empty($analyse['manqueOffres'])): ?>
<div class="alert alert-warning">
    <strong> Attention :</strong> <?=$analyse['message']?>
</div>
<?php endif; ?>

<?php if(!empty($analyse['status']) && $analyse['status'] === 'aucune_offre'): ?>
<div class="alert alert-info">
    <?= $analyse['message'] ?>
</div>
<?php elseif(!empty($analyse['status']) && $analyse['status'] === 'ok'): ?>
<?php endif; ?>

<?php if(!empty($analyse['offres'])): ?>
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>#</th>
            <th>Fournisseur</th>
            <th>Prix HT (Ar)</th>
            <th>TVA 20%</th>
            <th>TTC (Ar)</th>
            <th>Délai livraison (j)</th>
            <th>Délai paiement (j)</th>
            <th>Distance (km)</th>
            <th>Écart Prix</th>
            <th>Écart Délai</th>
            <th>Score</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php $i = 1; ?>
        <?php foreach($analyse['offres'] as $p): ?>
        <tr class="<?= $p['est_recommandee'] ? 'table-active' : '' ?>">
            <td><?= $i++; ?></td>
            <td><?= esc($p['fournisseur_nom']) ?></td>
            <td><?= number_format($p['montant_total'] ?? 0, 0, ' ', ' ') ?> Ar</td>
            <td><?= number_format(($p['montant_total'] ?? 0) * 0.20, 0, ' ', ' ') ?> Ar</td>
            <td><?= number_format(($p['montant_total'] ?? 0) * 1.20, 0, ' ', ' ') ?> Ar</td>
            <td><?= $p['delai_livraison'] ?? 0 ?> j</td>
            <td><?= $p['delai_paiement'] ?? 0 ?> j</td>
            <td><?= number_format($p['distance_km'] ?? 0, 2) ?></td>
            <td><?= number_format($p['ecart_prix'] ?? 0, 1) ?> %</td>
            <td><?= number_format($p['ecart_delai'] ?? 0, 1) ?> j</td>
            <td>
                <div class="progress progress-sm" style="height: 8px;">
                    <div class="progress-bar" style="width: <?= round(100 - ($p['ecart_prix'] ?? 0), 1) ?>%"
                         title="Score: <?= number_format($p['score'] ?? 0, 3) ?>"
                         aria-valuenow="<?= round(100 - ($p['ecart_prix'] ?? 0), 1) ?>"
                         aria-valuemin="0"
                         aria-valuemax="100">
                    </div>
                </div>
                <?= number_format(round(100 - ($p['ecart_prix'] ?? 0), 1), 1) ?>
            </td>
            <td>
                <?php if(!$p['est_choisi']): ?>
                <?php if(!empty($analyse['circuitApprobation']) && $analyse['circuitApprobation']['etapeSuivante']): ?>
                    <?php if($analyse['circuitApprobation']['etapeSuivante'] === 'chef_hierarchique' && $currentUser['role'] === 'acheteur'): ?>
                        <a href="/proforma/choisir/<?=$demandeId?>/<?=$p['id'] ?>"
                           class="btn btn-primary btn-sm"
                           onclick="return confirm('Sélectionner cette offre et lancer le circuit d\'approbation ?')">
                            Sélectionner
                        </a>
                    <?php else: ?>
                        <span class="btn btn-secondary btn-sm disabled">Sélectionner</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="btn btn-success btn-sm disabled">Sélectionné</span>
                <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php endif; ?>

<div class="buttons">
    <?php foreach($analyse['offres'] as $p): ?>
        <?php if(!$p['est_choisi'] && $currentUser['role'] === 'acheteur'): ?>
            <a href="/proforma/choisir/<?=$demandeId?>/<?=$p['id'] ?>" class="btn btn-primary">Sélectionner cet offre</a>
        <?php elseif(!$p['est_choisi']): ?>
            <span class="btn btn-secondary disabled">Sélectionner cet offre</span>
        <?php elseif($p['est_choisi']): ?>
            <span class="btn btn-success">Choisie : <?= esc($p['fournisseur_nom']) ?></span>
        <?php endif; ?>
    <?php endforeach; ?>
    <a href="/proforma/<?=$demandeId ?>" class="btn btn-default">Retour</a>
</div>

<?php if(!empty($analyse['circuitApprobation'])): ?>
<div class="mt-3">
    <h4><i class="fa fa-clipboard"></i> Circuit d'approbation</h4>
    <p><strong>Montant :</strong> <?= number_format($analyse['circuitApprobation']['montant'] ?? 0, 0, ' ', ' ') ?> Ar</p>
    <p><strongSeuil N1 (chef hiérarchique) :</strong> <?= number_format($analyse['circuitApprobation']['montantSeuil'] ?? 100000, 0, ' ', ' ') ?> Ar</p>
    <?php foreach($analyse['circuitApprobation']['etapes'] as $etape): ?>
        <div class="mb-2">
            <strong><?= $etape['libelle'] ?> :</strong>
            <?php if($etape['peutApprouver']): ?>
                <span class="text-success">Peut valider</span>
            <?php else: ?>
                <span class="text-secondary">En attente / Bloqué</span>
            <?php endif; ?>
            <span class="text-muted small">Montant seuil : <?= number_format($etape['seuil'] ?? 0, 0, ' ', ' ') ?> Ar</span>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if(!empty($analyse['message'])): ?>
<div class="alert alert-info mt-3">
    <?= $analyse['message'] ?>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    // Gestion des écarts et mises à jour visuelles
    $('.progress-bar').each(function() {
        var width = parseFloat($(this).css('width')) || 0;
        $(this).css('width', Math.min(width, 100) + '%');
    });
});
</script>

<?= $this->endSection() ?>
