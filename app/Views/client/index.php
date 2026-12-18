<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Clients']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Clients</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/client/creer" class="btn btn-primary">
            <i class="fa fa-plus"></i> Nouveau client
        </a>
    </div>
</div>

<!-- Liste -->
<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableClients">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th>Ville</th>
                        <th>Plafond crédit</th>
                        <th>Encours restant</th>
                        <th>Disponible</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($clients as $c):
                        $depassement = !is_null($c['credit_disponible']) && $c['credit_disponible'] < 0;
                    ?>
                    <tr class="<?= $depassement ? 'danger' : ($c['actif'] ? '' : 'warning') ?>">
                        <td>#<?= $c['id'] ?></td>
                        <td><?= esc($c['nom']) ?></td>
                        <td><?= esc($c['contact'] ?? '—') ?></td>
                        <td><?= esc($c['email'] ?? '—') ?></td>
                        <td><?= esc($c['ville'] ?? '—') ?></td>
                        <td class="text-right"><?= number_format($c['plafond_credit'], 2, ',', ' ') ?></td>
                        <td class="text-right text-danger"><strong><?= number_format($c['encours_restant'], 2, ',', ' ') ?></strong></td>
                        <td class="text-right">
                            <?php if (is_null($c['credit_disponible'])): ?>
                            <span class="text-muted">Illimité</span>
                            <?php else: ?>
                            <strong class="<?= $depassement ? 'text-danger' : 'text-success' ?>"><?= number_format($c['credit_disponible'], 2, ',', ' ') ?></strong>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($c['actif']): ?>
                            <span class="label label-success">Actif</span>
                            <?php else: ?>
                            <span class="label label-warning">Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/client/show/<?= $c['id'] ?>" class="btn btn-xs btn-default" title="Voir">
                                <i class="fa fa-eye"></i> Ouvrir
                            </a>
                            <a href="/client/modifier/<?= $c['id'] ?>" class="btn btn-xs btn-primary" title="Modifier">
                                <i class="fa fa-edit"></i> Ouvrir
                            </a>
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
    $('#tableClients').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
