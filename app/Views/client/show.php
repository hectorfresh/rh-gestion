<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Client #' . $client['id']]) ?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2><?= esc($client['nom']) ?> <small>#<?= $client['id'] ?></small></h2>
    </div>
    <div class="col-md-4 text-right">
        <a href="/client" class="btn btn-default"><i class="fa fa-arrow-left"></i> Liste</a>
        <a href="/client/modifier/<?= $client['id'] ?>" class="btn btn-primary">
            <i class="fa fa-edit"></i> Modifier
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Informations générales</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Contact</dt>
                    <dd><?= esc($client['contact'] ?? '—') ?></dd>
                    <dt>Email</dt>
                    <dd><?= esc($client['email'] ?? '—') ?></dd>
                    <dt>Téléphone</dt>
                    <dd><?= esc($client['telephone'] ?? '—') ?></dd>
                    <dt>Adresse</dt>
                    <dd><?= nl2br(esc($client['adresse'] ?? '—')) ?></dd>
                    <dt>Ville</dt>
                    <dd><?= esc($client['ville'] ?? '—') ?> <?= esc($client['code_postal'] ?? '') ?></dd>
                    <dt>Pays</dt>
                    <dd><?= esc($client['pays'] ?? '—') ?></dd>
                    <dt>TVA intra</dt>
                    <dd><?= esc($client['tva_intra'] ?? '—') ?></dd>
                    <dt>Conditions paiement</dt>
                    <dd><?= esc($client['conditions_paiement'] ?? '30 jours') ?></dd>
                    <dt>Statut</dt>
                    <dd>
                        <?php if ($client['actif']): ?>
                        <span class="label label-success">Actif</span>
                        <?php else: ?>
                        <span class="label label-warning">Inactif</span>
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel panel-default">
            <div class="panel-heading">Situation financière</div>
            <div class="panel-body">
                <dl class="dl-horizontal">
                    <dt>Plafond de crédit</dt>
                    <dd><?= is_null($encours['plafond_credit']) || $encours['plafond_credit'] == 0 ? 'Illimité' : number_format($encours['plafond_credit'], 2, ',', ' ') ?></dd>
                    <dt>Encours TTC</dt>
                    <dd><?= number_format($encours['encours_ttc'], 2, ',', ' ') ?></dd>
                    <dt>Reste à payer</dt>
                    <dd class="text-danger"><strong><?= number_format($encours['encours_restant'], 2, ',', ' ') ?></strong></dd>
                    <dt>Crédit disponible</dt>
                    <dd class="<?= !is_null($encours['credit_disponible']) && $encours['credit_disponible'] < 0 ? 'text-danger' : 'text-success' ?>">
                        <strong>
                            <?php if (is_null($encours['credit_disponible'])): ?>
                            Illimité
                            <?php else: ?>
                            <?= number_format($encours['credit_disponible'], 2, ',', ' ') ?>
                            <?php endif; ?>
                        </strong>
                        <?php if ($encours['depassement_plafond']): ?>
                        <span class="label label-danger">DÉPASSEMENT</span>
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Factures à encaisser -->
<div class="panel panel-default">
    <div class="panel-heading">
        Factures à encaisser
        <?php if (!empty($factures)): ?>
        <span class="pull-right badge badge-primary"><?= count($factures) ?></span>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <?php if (empty($factures)): ?>
        <div class="alert alert-success">Aucune facture en attente d'encaissement.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Facture</th>
                        <th>Date</th>
                        <th>Échéance</th>
                        <th>TTC</th>
                        <th>Encaissé</th>
                        <th>Reste</th>
                        <th>Retard</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($factures as $f): ?>
                    <tr class="<?= $f['en_retard'] ? 'danger' : '' ?>">
                        <td><a href="/facture_client/show/<?= $f['id'] ?>"><?= esc($f['reference']) ?></a></td>
                        <td><?= date('d/m/Y', strtotime($f['date_facture'])) ?></td>
                        <td class="<?= $f['en_retard'] ? 'text-danger' : '' ?>"><?= date('d/m/Y', strtotime($f['date_echeance'])) ?></td>
                        <td class="text-right"><?= number_format($f['montant_ttc'], 2, ',', ' ') ?></td>
                        <td class="text-right"><?= number_format($f['encaisse'] ?? 0, 2, ',', ' ') ?></td>
                        <td class="text-right text-danger"><strong><?= number_format($f['reste_a_encaisser'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <?php if ($f['en_retard']): ?>
                            <span class="label label-danger">RETARD</span>
                            <br><small><?= floor((strtotime(date('Y-m-d')) - strtotime($f['date_echeance'])) / 86400) ?> j</small>
                            <?php else: ?>
                            <span class="label label-success">OK</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/encaissement/creer/<?= $f['id'] ?>" class="btn btn-xs btn-success">
                                <i class="fa fa-money"></i> Encaisser
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Encaissements récents -->
<div class="panel panel-default">
    <div class="panel-heading">Derniers encaissements</div>
    <div class="panel-body">
        <?php if (empty($encaissements)): ?>
        <div class="alert alert-info">Aucun encaissement récent.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Référence</th>
                        <th>Factures affectées</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($encaissements as $e):
                        $affectations = model('App\Models\EncaissementModel')->detailAvecAffectations($e['id'])['affectations'] ?? [];
                    ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($e['date_encaissement'])) ?></td>
                        <td class="text-right"><strong><?= number_format($e['montant'], 2, ',', ' ') ?></strong></td>
                        <td><?= esc($e['mode_paiement']) ?></td>
                        <td><?= esc($e['reference'] ?? '—') ?></td>
                        <td>
                            <?php foreach($affectations as $a): ?>
                            <span class="label label-info"><?= esc($a['facture_reference']) ?> : <?= number_format($a['montant_applique'], 2, ',', ' ') ?></span>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
