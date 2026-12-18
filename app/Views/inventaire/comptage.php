<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Comptage - Inventaire #' . $inventaire['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>Comptage - Inventaire #<?= $inventaire['id'] ?></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/inventaire" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
        <?php if ($inventaire['statut'] === 'EN_COURS'): ?>
        <a href="/inventaire/rapprochement/<?= $inventaire['id'] ?>" class="btn btn-info">
            <i class="fa fa-balance-scale"></i> Rapprochement
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="alert alert-<?= $inventaire['aveugle'] ? 'info' : 'warning' ?>">
    <strong><?= $inventaire['aveugle'] ? 'Mode À L\'AVEUGLE' : 'Mode NORMAL' ?></strong>
    <?= $inventaire['aveugle']
        ? 'Le stock théorique est MASQUÉ. Comptez sans connaître les quantités attendues.'
        : 'Le stock théorique est AFFICHÉ. Vous pouvez le comparer lors du comptage.' ?>
</div>

<div class="panel panel-default">
    <div class="panel-heading">
        Magasin : <?= esc($inventaire['magasin_libelle'] ?? '') ?> | Date : <?= date('d/m/Y', strtotime($inventaire['date_inventaire'])) ?>
        <span class="pull-right">
            <span class="label label-<?= $inventaire['statut'] === 'EN_COURS' ? 'primary' : 'success' ?>">
                <?= $inventaire['statut'] ?>
            </span>
        </span>
    </div>
    <div class="panel-body">
        <form id="formComptage">
            <input type="hidden" name="inventaire_id" value="<?= $inventaire['id'] ?>">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Code</th>
                            <th>Unité</th>
                            <?php if (!$inventaire['aveugle']): ?>
                            <th>Stock théorique</th>
                            <?php endif; ?>
                            <th>Comptage physique <span class="text-danger">*</span></th>
                            <th>Écart</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($lignes as $l): ?>
                        <tr data-article-id="<?= $l['article_id'] ?>" data-magasin-id="<?= $l['magasin_id'] ?>">
                            <td><?= esc($l['designation']) ?></td>
                            <td><?= esc($l['code']) ?></td>
                            <td><?= esc($l['unite_mesure']) ?></td>
                            <?php if (!$inventaire['aveugle']): ?>
                            <td>
                                <strong><?= number_format((int) $l['quantite_theorique'], 0, ' ', ' ') ?></strong>
                                <input type="hidden" name="quantite_theorique" value="<?= (int) $l['quantite_theorique'] ?>">
                            </td>
                            <?php endif; ?>
                            <td>
                                <input type="number"
                                       name="quantite_physique"
                                       class="form-control qte-physique"
                                       value="<?= (int) $l['quantite_physique'] ?>"
                                       min="0"
                                       required
                                       data-theorique="<?= (int) ($l['quantite_theorique'] ?? 0) ?>">
                            </td>
                            <td class="ecart-cell">
                                <?php if (!$inventaire['aveugle']): ?>
                                <span class="ecart-value">
                                    <?= number_format((int) $l['ecart'], 0, ' ', ' ') ?>
                                </span>
                                <?php else: ?>
                                <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary btn-save-ligne"
                                        data-ligne-id="<?= $l['id'] ?>">
                                    <i class="fa fa-save"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>

        <div class="text-right">
            <a href="/inventaire/rapprochement/<?= $inventaire['id'] ?>" class="btn btn-info">
                <i class="fa fa-balance-scale"></i> Passer au rapprochement
            </a>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Calcul d'écart en temps réel (mode normal)
    $('.qte-physique').on('input', function() {
        var $row = $(this).closest('tr');
        var physique = parseInt($(this).val()) || 0;
        var theorique = parseInt($(this).data('theorique')) || 0;
        var ecart = physique - theorique;

        $row.find('.ecart-value').text(formatNumber(ecart));
        $row.find('.ecart-value').toggleClass('text-danger', ecart < 0)
                                 .toggleClass('text-success', ecart > 0)
                                 .toggleClass('text-muted', ecart === 0);
    });

    // Sauvegarde ligne par ligne (AJAX)
    $('.btn-save-ligne').on('click', function() {
        var $btn = $(this);
        var $row = $btn.closest('tr');
        var articleId = $row.data('article-id');
        var magasinId = $row.data('magasin-id');
        var inventaireId = $('input[name="inventaire_id"]').val();
        var physique = parseInt($row.find('.qte-physique').val()) || 0;

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        $.post('/inventaire/enregistrer_comptage', {
            inventaire_id: inventaireId,
            article_id: articleId,
            magasin_id: magasinId,
            quantite_physique: physique
        }, function(response) {
            if (response.status === 'success') {
                $row.find('.ecart-value').text(formatNumber(response.ecart));
                $row.find('.ecart-value').toggleClass('text-danger', response.ecart < 0)
                                         .toggleClass('text-success', response.ecart > 0)
                                         .toggleClass('text-muted', response.ecart === 0);
                $btn.html('<i class="fa fa-check text-success"></i>');
                setTimeout(function() { $btn.html('<i class="fa fa-save"></i>'); }, 1000);
            } else {
                alert('Erreur : ' + (response.message || 'Inconnue'));
                $btn.html('<i class="fa fa-save"></i>');
            }
            $btn.prop('disabled', false);
        }, 'json').fail(function() {
            alert('Erreur de communication');
            $btn.prop('disabled', false).html('<i class="fa fa-save"></i>');
        });
    });

    function formatNumber(n) {
        return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
});
</script>

<?= $this->endSection() ?>
