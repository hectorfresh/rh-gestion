<?php
// partials/tableau_standard.php
// Usage: view('partials/tableau_standard', ['colonnes' => [...], 'donnees' => [...], 'actions' => [...], 'export' => true, 'id' => 'table1'])

$colonnes  = $colonnes ?? [];    // ['champ' => 'Libellé', 'champ2' => 'Libellé 2', ...]
$donnees   = $donnees ?? [];     // array of arrays
$actions   = $actions ?? [];     // ['voir' => '/url/{id}', 'modifier' => '/url/{id}', ...] ou callback
$export    = $export ?? false;   // bool ou ['filename' => 'export.csv', 'colonnes' => [...]]
$id        = $id ?? 'table_' . uniqid();
$tri       = $tri ?? true;
$pagination = $pagination ?? true;
$recherche = $recherche ?? true;
$responsive = $responsive ?? true;
$classTable = $classTable ?? 'table table-bordered table-striped table-hover';
?>

<?php if ($export): ?>
<div class="export-toolbar mb-2">
    <button type="button" class="btn btn-sm btn-default btn-export-csv" data-table="#<?= $id ?>" data-filename="<?= $export['filename'] ?? 'export.csv' ?>">
        <i class="fa fa-download"></i> Export CSV
    </button>
</div>
<?php endif; ?>

<?php if ($responsive): ?>
<div class="table-responsive">
<?php endif; ?>

<table id="<?= $id ?>" class="<?= $classTable ?>" style="width:100%">
    <thead>
        <tr>
            <?php foreach ($colonnes as $champ => $libelle): ?>
            <th><?= esc($libelle) ?></th>
            <?php endforeach; ?>
            <?php if (!empty($actions)): ?>
            <th style="width:120px;">Actions</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($donnees as $row): ?>
        <tr data-id="<?= $row['id'] ?? '' ?>">
            <?php foreach ($colonnes as $champ => $libelle):
                $valeur = $row[$champ] ?? '';
                // Formatage automatique
                if (is_numeric($valeur) && strpos($champ, 'montant') !== false || strpos($champ, 'prix') !== false || strpos($champ, 'total') !== false) {
                    $valeur = number_format($valeur, 2, ',', ' ');
                } elseif (is_numeric($valeur) && (strpos($champ, 'qte') !== false || strpos($champ, 'quantite') !== false)) {
                    $valeur = number_format($valeur, 0, ' ', ' ');
                } elseif ($valeur instanceof DateTime || (is_string($valeur) && preg_match('/^\d{4}-\d{2}-\d{2}/', $valeur))) {
                    $valeur = date('d/m/Y', strtotime($valeur));
                } elseif (is_string($valeur) && strlen($valeur) > 50) {
                    $valeur = mb_substr($valeur, 0, 50) . '...';
                }
            ?>
            <td><?= $valeur !== '' ? esc($valeur) : '<span class="text-muted">—</span>' ?></td>
            <?php endforeach; ?>
            <?php if (!empty($actions)): ?>
            <td class="text-center">
                <div class="btn-group btn-group-xs">
                    <?php foreach ($actions as $nom => $url):
                        if (is_callable($url)) {
                            $href = $url($row);
                        } else {
                            $href = str_replace('{id}', $row['id'] ?? '', $url);
                        }
                    ?>
                    <a href="<?= esc($href) ?>" class="btn btn-default btn-action" title="<?= ucfirst($nom) ?>">
                        <i class="fa fa-<?= $nom === 'supprimer' ? 'trash' : ($nom === 'modifier' ? 'edit' : ($nom === 'voir' ? 'eye' : 'cog')) ?>"></i> Ouvrir
                    </a>
                    <?php endforeach; ?>
                </div>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if ($responsive): ?>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    var table = $('#<?= $id ?>').DataTable({
        order: [],
        pageLength: 25,
        responsive: true,
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json'
        },
        dom: '<?= $tri ? 'frtip' : 'rtip' ?>',
        paging: <?= $pagination ? 'true' : 'false' ?>,
        searching: <?= $recherche ? 'true' : 'false' ?>,
        ordering: <?= $tri ? 'true' : 'false' ?>
    });

    // Export CSV
    $('.btn-export-csv').on('click', function() {
        var $table = $($(this).data('table'));
        var filename = $(this).data('filename') || 'export.csv';
        var rows = [];

        // Headers
        var headers = [];
        $table.find('thead th:not(:last-child)').each(function() {
            headers.push($(this).text().trim());
        });
        rows.push(headers.join(';'));

        // Data rows
        $table.find('tbody tr').each(function() {
            var row = [];
            $(this).find('td:not(:last-child)').each(function() {
                row.push('"' + $(this).text().trim().replace(/"/g, '""') + '"');
            });
            rows.push(row.join(';'));
        });

        var csv = rows.join('\n');
        var blob = new Blob(['﻿' + csv], {type: 'text/csv;charset=utf-8;'});
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename;
        link.click();
    });
});
</script>