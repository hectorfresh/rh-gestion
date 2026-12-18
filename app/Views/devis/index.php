<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Devis clients']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Devis clients</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/devis/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouveau devis
        </a>
    </div>
</div>

<!-- Filtres -->
<div class="panel panel-default">
    <div class="panel-body">
        <form method="get" class="form-inline">
            <div class="form-group">
                <label>Client</label>
                <select name="client_id" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <?php foreach($clients as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= ($filtres['client_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                        <?= esc($c['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="BROUILLON" <?= ($filtres['statut'] ?? '') === 'BROUILLON' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="ENVOYE" <?= ($filtres['statut'] ?? '') === 'ENVOYE' ? 'selected' : '' ?>>Envoyé</option>
                    <option value="ACCEPTE" <?= ($filtres['statut'] ?? '') === 'ACCEPTE' ? 'selected' : '' ?>>Accepté</option>
                    <option value="REFUSE" <?= ($filtres['statut'] ?? '') === 'REFUSE' ? 'selected' : '' ?>>Refusé</option>
                    <option value="EXPIRE" <?= ($filtres['statut'] ?? '') === 'EXPIRE' ? 'selected' : '' ?>>Expiré</option>
                </select>
            </div>
            <div class="form-group">
                <label>Du</label>
                <input type="date" name="date_debut" class="form-control" value="<?= esc($filtres['date_debut'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Au</label>
                <input type="date" name="date_fin" class="form-control" value="<?= esc($filtres['date_fin'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-default">Filtrer</button>
            <a href="/devis" class="btn btn-link">Réinitialiser</a>
        </form>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableDevis">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Validité</th>
                        <th>Client</th>
                        <th>Commercial</th>
                        <th>HT</th>
                        <th>TVA</th>
                        <th>TTC</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($devis as $d): ?>
                    <tr class="<?= $d['statut'] === 'EXPIRE' ? 'danger' : ($d['statut'] === 'BROUILLON' ? 'warning' : '') ?>">
                        <td>#<?= $d['id'] ?></td>
                        <td><?= esc($d['reference']) ?></td>
                        <td><?= date('d/m/Y', strtotime($d['date_devis'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($d['date_validite'])) ?></td>
                        <td><?= esc($d['client_nom'] ?? '—') ?></td>
                        <td><?= esc(($d['commercial_prenom'] ?? '') . ' ' . ($d['commercial_nom'] ?? '')) ?></td>
                        <td class="text-right"><?= number_format($d['montant_ht'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($d['montant_tva'], 2, ',', ' ') ?></td>
                        <td class="text-right"><strong><?= number_format($d['montant_ttc'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php
                                $badges = ['BROUILLON' => 'label-default', 'ENVOYE' => 'label-primary', 'ACCEPTE' => 'label-success', 'REFUSE' => 'label-danger', 'EXPIRE' => 'label-warning'];
                                $badge = $badges[$d['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $badge ?>"><?= $d['statut'] ?></span>
                        </td>
                        <td>
                            <a href="/devis/show/<?= $d['id'] ?>" class="btn btn-xs btn-default" title="Voir">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <?php if ($d['statut'] === 'BROUILLON'): ?>
                            <a href="/devis/envoyer/<?= $d['id'] ?>" class="btn btn-xs btn-primary" title="Envoyer" onclick="return confirm('Envoyer ce devis ?')">
                                <i class="fa fa-send"></i> Ouvrir
                            </a>
                            <?php elseif ($d['statut'] === 'ENVOYE'): ?>
                            <a href="/devis/accepter/<?= $d['id'] ?>" class="btn btn-xs btn-success" title="Accepter" onclick="return confirm('Accepter ce devis et créer la commande ?')">
                                <i class="fa fa-check"></i> Ouvrir
                            </a>
                            <a href="/devis/refuser/<?= $d['id'] ?>" class="btn btn-xs btn-danger" title="Refuser" onclick="return confirm('Refuser ce devis ?')">
                                <i class="fa fa-times"></i> Ouvrir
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
    $('#tableDevis').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
