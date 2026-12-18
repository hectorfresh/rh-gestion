<?php
// partials/parcours_validation.php
// Usage: view('partials/parcours_validation', ['etapes' => [...], 'etape_actuelle' => 2])
// etapes = [['titre' => 'Création', 'statut' => 'termine'], ['titre' => 'Validation N1', 'statut' => 'actuel'], ['titre' => 'Validation N2', 'statut' => 'attente']]

$etapes = $etapes ?? [];
$etapeActuelle = $etapeActuelle ?? 1;
$compact = $compact ?? false;
?>

<div class="parcours-validation <?= $compact ? 'compact' : '' ?>">
    <?php foreach ($etapes as $index => $etape):
        $num = $index + 1;
        $statut = $etape['statut'] ?? 'attente'; // termine, actuel, attente, bloque
        $titre = $etape['titre'] ?? 'Étape ' . $num;
        $date = $etape['date'] ?? null;
        $acteur = $etape['acteur'] ?? null;
        $commentaire = $etape['commentaire'] ?? null;

        $classes = ['etape'];
        if ($num < $etapeActuelle) $classes[] = 'termine';
        elseif ($num === $etapeActuelle) $classes[] = 'actuel';
        else $classes[] = 'attente';
        if ($statut === 'bloque') $classes[] = 'bloque';
    ?>
    <div class="<?= implode(' ', $classes) ?>">
        <div class="etape-numero"><?= $num ?></div>
        <div class="etape-contenu">
            <div class="etape-titre"><?= esc($titre) ?></div>
            <?php if ($compact): ?>
                <?php if ($date): ?><small class="text-muted"><?= date('d/m/Y', strtotime($date)) ?></small><?php endif; ?>
            <?php else: ?>
                <div class="etape-details">
                    <?php if ($date): ?><span><i class="fa fa-calendar"></i> <?= date('d/m/Y H:i', strtotime($date)) ?></span><?php endif; ?>
                    <?php if ($acteur): ?><span><i class="fa fa-user"></i> <?= esc($acteur) ?></span><?php endif; ?>
                    <?php if ($commentaire): ?><span class="text-muted"><i class="fa fa-comment"></i> <?= esc($commentaire) ?></span><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($num < count($etapes)): ?>
        <div class="etape-fleche">
            <i class="fa fa-chevron-right"></i>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<style>
.parcours-validation { display: flex; align-items: center; flex-wrap: wrap; gap: 0; }
.parcours-validation.compact { font-size: 0.85em; }
.etape { display: flex; align-items: center; position: relative; padding: 10px 20px; background: #f5f5f5; border-radius: 4px; min-width: 180px; }
.parcours-validation.compact .etape { padding: 6px 12px; min-width: 140px; }
.etape-numero { width: 28px; height: 28px; border-radius: 50%; background: #ddd; color: #999; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 10px; flex-shrink: 0; }
.etape.termine .etape-numero { background: #28a745; color: white; }
.etape.actuel .etape-numero { background: #007bff; color: white; animation: pulse 2s infinite; }
.etape.bloque .etape-numero { background: #dc3545; color: white; }
@keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(0,123,255,0.7); } 70% { box-shadow: 0 0 0 10px rgba(0,123,255,0); } 100% { box-shadow: 0 0 0 0 rgba(0,123,255,0); } }
.etape-contenu { flex: 1; }
.etape-titre { font-weight: 600; color: #333; }
.etape.termine .etape-titre { color: #28a745; }
.etape.actuel .etape-titre { color: #007bff; }
.etape.bloque .etape-titre { color: #dc3545; }
.etape-details { font-size: 0.8em; color: #666; display: flex; gap: 10px; flex-wrap: wrap; margin-top: 4px; }
.etape-fleche { color: #ccc; margin: 0 10px; }
.etape:last-child .etape-fleche { display: none; }
.etape.termine { background: #e8f5e9; }
.etape.actuel { background: #e3f2fd; border: 2px solid #007bff; }
.etape.bloque { background: #fce4ec; border: 2px solid #dc3545; }
</style>