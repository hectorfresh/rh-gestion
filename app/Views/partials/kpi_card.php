<?php
// partials/kpi_card.php
// Usage: view('partials/kpi_card', ['titre' => 'DA en attente', 'valeur' => 12, 'icone' => 'fa-file-text', 'couleur' => 'primary', 'lien' => '/demande_achat/mes/validation'])

$titre   = $titre ?? 'KPI';
$valeur  = $valeur ?? 0;
$icone   = $icone ?? 'fa-chart-bar';
$couleur = $couleur ?? 'primary'; // primary, success, warning, danger, info
$lien    = $lien ?? null;
$unite   = $unite ?? '';
$trend   = $trend ?? null; // 'up', 'down', null
$trendVal = $trendVal ?? null;
?>

<div class="col-md-3 col-sm-6">
    <div class="panel panel-<?= $couleur ?> kpi-card">
        <div class="panel-body">
            <div class="kpi-icon pull-left">
                <i class="fa <?= $icone ?> fa-3x"></i>
            </div>
            <div class="kpi-value pull-right">
                <h3 class="text-right"><?= number_format((float) $valeur, 0, ',', ' ') ?><?= !empty($unite) ? ' <small>' . esc($unite) . '</small>' : '' ?></h3>
                <p class="text-right text-muted"><?= esc($titre) ?></p>
                <?php if (!empty($trend) && !empty($trendVal)): ?>
                <span class="kpi-trend text-<?= $trend === 'up' ? 'success' : 'danger' ?> pull-right">
                    <i class="fa fa-arrow-<?= $trend === 'up' ? 'up' : 'down' ?>"></i> <?= $trendVal ?>
                </span>
                <?php endif; ?>
            </div>
            <div class="clearfix"></div>
            <?php if ($lien): ?>
            <div class="kpi-footer">
                <a href="<?= $lien ?>" class="btn btn-xs btn-<?= $couleur ?> btn-block">
                    <i class="fa fa-arrow-right"></i> Voir détails
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>