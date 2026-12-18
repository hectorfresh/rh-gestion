<?= view('partials/page_header', ['titre' => $titre]) ?>

<form method="post" action="/fournisseur/<?= $four ? 'update/' . $four['id'] : 'store' ?>" class="app-card">
    <?= csrf_field() ?>

    <input type="hidden" name="id" value="<?= $four['id'] ?? '' ?>">

    <div class="form-group">
        <label>Nom</label>
        <input type="text" name="nom" class="form-control" value="<?= $four['nom'] ?? '' ?>" required>
    </div>

    <div class="form-group">
        <label>Adresse</label>
        <textarea name="adresse" class="form-control"><?= $four['adresse'] ?? '' ?></textarea>
    </div>

    <div class="form-group">
        <label>Ville</label>
        <input type="text" name="ville" class="form-control" value="<?= $four['ville'] ?? '' ?>" required>
    </div>

    <div class="form-group">
        <label>Distance (km)</label>
        <input type="number" step="0.01" name="distance_km" class="form-control"
               value="<?= $four['distance_km'] ?? '' ?>" required>
    </div>

    <div class="form-group">
        <label>Conditions de paiement</label>
        <input type="text" name="conditions_paiement" class="form-control"
               value="<?= $four['conditions_paiement'] ?? '' ?>">
    </div>

    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Enregistrer</a>
    <a href="/fournisseur" class="btn btn-default">Annuler</a>
</form>