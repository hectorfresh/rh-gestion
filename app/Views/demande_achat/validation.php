<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<div class="app-page-header">
    <div>
        <h1><i class="fa fa-check-square text-warning"></i> Demandes d'achat à valider</h1>
        <p class="page-subtitle">Demandes en attente de votre décision (N1, N2 ou N3 selon le montant).</p>
    </div>
    <a href="<?= base_url('demande_achat') ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Toutes les DA</a>
</div>

<div class="app-card">
    <?php if (empty($das)): ?>
        <div class="empty-state"><i class="fa fa-check-circle"></i>Aucune demande à valider.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr><th>#</th><th>Demandeur</th><th>Département</th><th class="text-right">Montant estimé</th><th>Statut</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($das as $da): ?>
                    <tr>
                        <td><strong>#<?= (int) $da['id'] ?></strong></td>
                        <td><?= esc(($da['demandeur_prenom'] ?? '') . ' ' . ($da['demandeur_nom'] ?? '')) ?></td>
                        <td><?= esc($da['departement_libelle'] ?? '') ?></td>
                        <td class="text-right money"><?= tf_money($da['montant_estime'] ?? 0) ?></td>
                        <td><span class="label label-warning"><?= esc($da['statut_libelle'] ?? '') ?></span></td>
                        <td><?= tf_datetime($da['created_at'] ?? null) ?></td>
                        <td class="text-right">
                            <a href="<?= base_url('demande_achat/' . (int) $da['id']) ?>" class="btn btn-xs btn-info">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
