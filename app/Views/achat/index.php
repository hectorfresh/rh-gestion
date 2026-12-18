<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Demandes d’achat approuvées']) ?>

<h2>Demandes d’achat approuvées</h2>
<div class="table-responsive">
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>N°</th>
                <th>Demandeur</th>
                <th>Statut achat</th>
                <th>Urgence</th>
                <th>Montant estimé</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($demandes === []): ?>
            <tr><td colspan="6" class="text-center">Aucune DA approuvée.</td></tr>
        <?php endif; ?>
        <?php foreach ($demandes as $da): ?>
            <tr>
                <td>#<?= (int) $da['id'] ?></td>
                <td><?= esc(trim(($da['demandeur_prenom'] ?? '') . ' ' . ($da['demandeur_nom'] ?? ''))) ?></td>
                <td><?= esc($da['statut_achat'] ?? 'EN_ATTENTE_STOCK') ?></td>
                <td><?= ! empty($da['urgence']) ? 'Urgente' : 'Normale' ?></td>
                <td><?= number_format((float) ($da['montant_estime'] ?? 0), 0, ',', ' ') ?> Ar</td>
                <td>
                    <?php if (in_array($role, ['acheteur', 'magasinier'], true)): ?>
                        <a class="btn btn-primary btn-sm" href="<?= site_url('achats/' . $da['id'] . '/stock') ?>">Stock par ligne</a>
                    <?php endif; ?>
                    <?php if ($role === 'acheteur' && ($da['statut_achat'] ?? '') !== 'SATISFAITE_PAR_STOCK'): ?>
                        <a class="btn btn-info btn-sm" href="<?= site_url('achats/' . $da['id'] . '/offres') ?>">Offres</a>
                    <?php endif; ?>
                    <?php if (in_array($role, ['acheteur', 'chef_hierarchique', 'manager', 'finance', 'dg', 'employe', 'employee'], true)): ?>
                        <a class="btn btn-default btn-sm" href="<?= site_url('achats/' . $da['id'] . '/comparatif') ?>">Comparatif</a>
                    <?php endif; ?>
                    <?php if (in_array($role, ['acheteur', 'demandeur', 'chef_hierarchique', 'manager', 'finance', 'dg', 'employe', 'employee'], true)): ?>
                        <a class="btn btn-default btn-sm" href="<?= site_url('achats/' . $da['id'] . '/circuit') ?>">Circuit du choix</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>
