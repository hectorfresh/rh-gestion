<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Retours fournisseur']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Retours fournisseur</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/bon_reception" class="btn btn-default"><i class="fa fa-arrow-left"></i> Réceptions</a>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tableRetours">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Origine</th>
                        <th>Fournisseur</th>
                        <th>Articles</th>
                        <th>Statut</th>
                        <th>Avoir</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($retours as $r): ?>
                    <tr>
                        <td>#<?= $r['id'] ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($r['date_retour'])) ?></td>
                        <td>
                            <?php if (!empty($r['reclamation_id'])): ?>
                                <a href="/reclamation/show/<?= $r['reclamation_id'] ?>">Réclamation #<?= $r['reclamation_id'] ?></a>
                            <?php elseif (!empty($r['reception_ligne_id'])): ?>
                                <a href="/bon_reception/show/<?= $r['reception_ligne_id'] ?>">Réception ligne #<?= $r['reception_ligne_id'] ?></a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= esc($r['fournisseur_nom'] ?? '—') ?></td>
                        <td>
                            <?php
                            $lignes = $r['lignes'] ?? [];
                            if (empty($lignes) && isset($this->model)) {
                                $lignes = $this->model->db->table('retour_fournisseur_ligne rfl')
                                    ->select('rfl.*, a.designation')
                                    ->join('article a', 'a.id = rfl.article_id')
                                    ->where('rfl.retour_id', $r['id'])
                                    ->findAll();
                            }
                            foreach ($lignes as $idx => $l) {
                                if ($idx > 0) echo ', ';
                                echo esc($l['designation'] ?? 'Article #' . $l['article_id']) . ' (x' . $l['quantite_retournee'] . ')';
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                                $statutBadges = [
                                    'EN_COURS' => 'label-primary',
                                    'RECU' => 'label-warning',
                                    'TRAITE' => 'label-success'
                                ];
                                $statutBadge = $statutBadges[$r['statut']] ?? 'label-default';
                            ?>
                            <span class="label <?= $statutBadge ?>"><?= $r['statut'] ?></span>
                        </td>
                        <td>
                            <?php if (!empty($r['avoir_id'])): ?>
                                <a href="/facture/avoir/<?= $r['avoir_id'] ?>">Avoir #<?= $r['avoir_id'] ?></a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/retour/show/<?= $r['id'] ?>" class="btn btn-xs btn-default" title="Voir">
                                <i class="glyphicon glyphicon-eye-open"></i> Voir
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
    $('#tableRetours').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?= $this->endSection() ?>
