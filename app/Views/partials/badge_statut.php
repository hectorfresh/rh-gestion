<?php
// partials/badge_statut.php
// Usage: view('partials/badge_statut', ['statut' => 'VALIDEE', 'config' => 'achat'])

$statut = is_string($statut ?? null) ? $statut : 'INCONNU';
$config = $config ?? 'default';

$badgeConfigs = [
    'default' => [
        'BROUILLON'     => 'default',
        'EN_ATTENTE'    => 'primary',
        'EN_COURS'      => 'info',
        'VALIDEE'       => 'success',
        'APPROUVEE'     => 'success',
        'REJETEE'       => 'danger',
        'REFUSEE'       => 'danger',
        'ANNULEE'       => 'default',
        'TERMINE'       => 'success',
        'CLOTURE'       => 'info',
    ],
    'achat' => [
        'BROUILLON'       => 'default',
        'EN_ATTENTE_STOCK'=> 'info',
        'A_VERIFIER'      => 'warning',
        'A_CONFIRMER'     => 'warning',
        'ATTENTE_MAGASINIER'=> 'info',
        'SATISFAITE_STOCK'=> 'success',
        'ACHAT_PARTIEL'   => 'warning',
        'A_ACHETER'       => 'primary',
        'EN_ATTENTE'      => 'primary',
        'APPROUVEE'       => 'success',
        'REJETEE'         => 'danger',
        'VALIDEE'         => 'success',
        'BLOQUEE'         => 'danger',
        'PARTIELLEMENT_PAYEE' => 'warning',
        'SOLDEE'          => 'success',
        'EN_RETARD'       => 'danger',
    ],
    'stock' => [
        'EN_COURS'    => 'primary',
        'TERMINE'     => 'success',
        'APPROUVE'    => 'success',
        'EN_ALERTE'   => 'danger',
        'RUPTURE'     => 'danger',
    ],
    'vente' => [
        'BROUILLON'           => 'default',
        'ENVOYE'              => 'primary',
        'ACCEPTE'             => 'success',
        'REFUSE'              => 'danger',
        'EXPIRE'              => 'warning',
        'VALIDEE'             => 'success',
        'EN_PREPARATION'      => 'info',
        'LIVREE_PARTIELLE'    => 'warning',
        'LIVREE'              => 'success',
        'FACTUREE'            => 'info',
        'ANNULEE'             => 'default',
        'EMITTEE'             => 'primary',
        'PARTIELLEMENT_PAYEE' => 'warning',
        'PAYEE'               => 'success',
        'EN_RETARD'           => 'danger',
    ],
    'rh' => [
        'EN_ATTENTE'  => 'primary',
        'VALIDE'      => 'success',
        'REJETE'      => 'danger',
        'ANNULE'      => 'default',
    ],
];

$badges = $badgeConfigs[$config] ?? $badgeConfigs['default'];
$badgeClass = $badges[$statut] ?? 'default';

$labels = [
    'EN_ATTENTE_STOCK' => 'En attente stock',
    'A_VERIFIER'       => 'À vérifier',
    'A_CONFIRMER'      => 'À confirmer',
    'ATTENTE_MAGASINIER'=> 'Attente magasinier',
    'SATISFAITE_STOCK' => 'Satisfaite stock',
    'ACHAT_PARTIEL'    => 'Achat partiel',
    'A_ACHETER'        => 'À acheter',
    'PARTIELLEMENT_PAYEE'=> 'Partiellement payée',
    'EN_RETARD'        => 'En retard',
    'EN_PREPARATION'   => 'En préparation',
    'LIVREE_PARTIELLE' => 'Livrée partie',
];

$label = $labels[$statut] ?? $statut;
$badgeClass = $badgeClass ?? 'default';
?>

<span class="label label-<?= $badgeClass ?? 'default' ?>"><?= esc(is_string($label ?? null) ? $label : '') ?></span>