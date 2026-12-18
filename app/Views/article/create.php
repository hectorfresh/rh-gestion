<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvel article']) ?>

<div class="row mb-3">
    <div class="col-md-6">
        <h2>Nouvel article</h2>
    </div>
    <div class="col-md-6 text-right">
        <a href="/article" class="btn btn-default"><i class="fa fa-arrow-left"></i> Retour</a>
    </div>
</div>

<?php if(session()->getFlashdata('error')): ?>
<div class="alert alert-danger">
    <?= session()->getFlashdata('error') ?>
</div>
<?php endif; ?>

<form method="post" action="/article/store">
    <?= csrf_field() ?>
    <div class="panel panel-default">
        <div class="panel-heading">Informations article</div>
        <div class="panel-body">
            <div class="form-group">
                <label>Code <span class="text-danger">*</span></label>
                <input type="text" name="code" class="form-control" required
                       placeholder="Code unique (ex: FARINE-01)">
            </div>

            <div class="form-group">
                <label>Libellé <span class="text-danger">*</span></label>
                <input type="text" name="libelle" class="form-control" required
                       placeholder="Libellé de l'article">
            </div>

            <div class="form-group">
                <label>Type <span class="text-danger">*</span></label>
                <select name="type_matiere" class="form-control" required>
                    <option value="">-- Sélectionner --</option>
                    <option value="matiere_premiere">Matière première</option>
                    <option value="consommable">Consommable</option>
                    <option value="produit_fini">Produit fini</option>
                </select>
            </div>

            <div class="form-group">
                <label>Unité <span class="text-danger">*</span></label>
                <input type="text" name="unite_mesure" class="form-control" required
                       placeholder="Ex: Unité, Kg, Litre">
            </div>

            <div class="form-group">
                <label>Seuil mini <span class="text-danger">*</span></label>
                <input type="number" name="seuil_alerte" class="form-control" required
                       min="0" step="1"
                       placeholder="Ex: 10">
            </div>

            <div class="form-group">
                <label>Prix référence <span class="text-danger">*</span></label>
                <input type="number" name="prix_reference" class="form-control" required
                       step="0.01" min="0"
                       placeholder="Ex: 500">
            </div>

            <div class="form-group">
                <label>Actif <span class="text-danger">*</span></label>
                <select name="actif" class="form-control" required>
                    <option value="1">Oui</option>
                    <option value="0">Non</option>
                </select>
            </div>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">Magasin (optionnel)</div>
        <div class="panel-body">
            <p>Sélectionner un magasin affectera ce article à cet entrepôt.</p>
            <select name="magasin_id" class="form-control">
                <option value="">Aucun magasin</option>
                <?php foreach($magasins as $m): ?>
                <option value="<?= $m['id'] ?>"><?= esc($m['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="glyphicon glyphicon-ok"></i> Enregistrer l'article
        </button>
        <a href="/article" class="btn btn-default">Annuler</a>
    </div>
</form>

<?= $this->endSection() ?>
