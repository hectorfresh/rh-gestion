<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouvel inventaire']) ?>

<h2>Créer un nouvel inventaire</h2>

<form id="formInventaire" method="post" action="/inventaire/store">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Magasin <span class="text-danger">*</span></label>
                <select name="magasin_id" class="form-control" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach($magasins as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= esc($m['code'] . ' - ' . $m['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Date d'inventaire <span class="text-danger">*</span></label>
                <input type="date" name="date_inventaire" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <div class="checkbox">
                    <label>
                        <input type="checkbox" name="aveugle" value="1"> Comptage <strong>à l'aveugle</strong>
                        <br><small class="text-muted">Sans afficher le stock théorique (prévention biais)</small>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Commentaire</label>
        <textarea name="commentaire" class="form-control" rows="3" placeholder="Observations, périmètre, instructions..."></textarea>
    </div>

    <div class="alert alert-info">
        <strong>Rappel :</strong>
        <ul>
            <li>Mode <strong>normal</strong> : le stock théorique est pré-rempli et visible lors du comptage</li>
            <li>Mode <strong>à l'aveugle</strong> : le comptage se fait sans connaître le théorique (plus fiable)</li>
            <li>Après comptage : <strong>rapprochement</strong> (écart = compté − théorique) <i class="fa fa-arrow-right"></i> approbation selon valeur écart</li>
            <li>L'inventaire traite aussi la <strong>quarantaine</strong> : libérer, retour fournisseur, rebut</li>
        </ul>
    </div>

    <div class="buttons">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Créer l'inventaire
        </button>
        <a href="/inventaire" class="btn btn-default">Annuler</a>
    </div>
</form>

<?= $this->endSection() ?>
