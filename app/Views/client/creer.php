<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouveau client']) ?>

<h2>Créer un nouveau client</h2>

<form id="formClient" method="post" action="/client/store">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Nom <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control" required maxlength="100" placeholder="Nom du client / raison sociale">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Contact</label>
                <input type="text" name="contact" class="form-control" maxlength="100" placeholder="Nom du contact">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" maxlength="100" placeholder="email@domaine.com">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" name="telephone" class="form-control" maxlength="20" placeholder="+261 34 XX XX XX">
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Adresse</label>
        <textarea name="adresse" class="form-control" rows="3" maxlength="500" placeholder="Adresse complète"></textarea>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Ville</label>
                <input type="text" name="ville" class="form-control" maxlength="100" placeholder="Antananarivo">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Code postal</label>
                <input type="text" name="code_postal" class="form-control" maxlength="20" placeholder="101">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Pays</label>
                <input type="text" name="pays" class="form-control" maxlength="50" value="Madagascar">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>TVA intracommunautaire</label>
                <input type="text" name="tva_intra" class="form-control" maxlength="30" placeholder="FR12345678901">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Plafond de crédit</label>
                <input type="number" step="0.01" name="plafond_credit" class="form-control" min="0" value="0" placeholder="0 = illimité">
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Conditions de paiement</label>
                <input type="text" name="conditions_paiement" class="form-control" maxlength="100" value="30 jours" placeholder="30 jours, 60 jours...">
            </div>
        </div>
    </div>

    <div class="form-group">
        <div class="checkbox">
            <label>
                <input type="checkbox" name="actif" value="1" checked> Client actif
            </label>
        </div>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Créer le client
        </button>
        <a href="/client" class="btn btn-default">Annuler</a>
    </div>
</form>

<?= $this->endSection() ?>
