<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<div class="app-page-header">
    <div>
        <h1><i class="fa fa-check-square text-warning"></i> Étapes d'approbation</h1>
        <p class="page-subtitle">Document : <?= esc($document_type) ?> #<?= (int) $document_id ?></p>
    </div>
    <a href="<?= base_url('achats') ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
</div>

<div class="app-card">
    <?php if (empty($etapes)): ?>
        <div class="empty-state"><i class="fa fa-check-circle"></i>Aucune étape en cours.</div>
    <?php else: ?>
        <table class="table table-hover">
            <thead><tr><th>Ordre</th><th>Rôle</th><th>Approbateur</th><th>Décision</th><th>Commentaire</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($etapes as $etape): ?>
                <tr>
                    <td><?= (int) ($etape['level'] ?? $etape['ordre'] ?? 0) ?></td>
                    <td><?= esc($etape['role_approbateur'] ?? $etape['role'] ?? '') ?></td>
                    <td><?= esc($etape['approbateur_nom'] ?? $etape['approver_nom'] ?? '') ?></td>
                    <td><?= esc($etape['decision'] ?? '') ?></td>
                    <td><?= esc($etape['commentaire'] ?? '') ?></td>
                    <td><?= esc($etape['decided_at'] ?? $etape['date_decision'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
