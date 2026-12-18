<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Modifier client #' . ($client['id'] ?? '')]) ?>

<h2>Modifier le client</h2>

<form id="formClient" method="post" action="/client/update/<?= (int) ($client['id'] ?? 0) ?>
    <?= csrf_field() ?>">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Nom <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control" required maxlength="100"
                       value="<?= esc($client['nom'] ?? '') ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Contact</label>
                <input type="text" name="contact" class="form-control" maxlength="100"
                       value="<?= esc($client['contact'] ?? '') ?>">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" maxlength="100"
                       value="<?= esc($client['email'] ?? '') ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" name="telephone" class="form-control" maxlength="20"
                       value="<?= esc($client['telephone'] ?? '') ?>">
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Adresse</label>
        <textarea name="adresse" class="form-control" rows="3" maxlength="500"><?= esc($client['adresse'] ?? '') ?></textarea>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Ville</label>
                <input type="text" name="ville" class="form-control" maxlength="100"
                       value="<?= esc($client['ville'] ?? '') ?>">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Code postal</label>
                <input type="text" name="code_postal" class="form-control" maxlength="20"
                       value="<?= esc($client['code_postal'] ?? '') ?>">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Pays</label>
                <input type="text" name="pays" class="form-control" maxlength="50"
                       value="<?= esc($client['pays'] ?? 'Madagascar') ?>">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>TVA intracommunautaire</label>
                <input type="text" name="tva_intra" class="form-control" maxlength="30"
                       value="<?= esc($client['tva_intra'] ?? '') ?>">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Plafond de crédit</label>
                <input type="number" step="0.01" name="plafond_credit" class="form-control" min="0"
                       value="<?= esc($client['plafond_credit'] ?? 0) ?>">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Conditions de paiement</label>
                <input type="text" name="conditions_paiement" class="form-control" maxlength="100"
                       value="<?= esc($client['conditions_paiement'] ?? '30 jours') ?>">
            </div>
        </div>
    </div>

    <div class="form-group">
        <div class="checkbox">
            <label>
                <input type="checkbox" name="actif" value="1" <?= ! empty($client['actif']) ? 'checked' : '' ?>> Client actif
            </label>
        </div>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Enregistrer
        </button>
        <a href="/client" class="btn btn-default">Annuler</a>
    </div>
</form>

<?= $this->endSection() ?>
