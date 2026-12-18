<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<?= view('partials/page_header', ['titre' => 'Nouveau besoin']) ?>

<form method="post" action="/besoins" class="app-card">
    <?= csrf_field() ?>

    <div class="form-group">
        <label>Demandeur (employé)</label>
        <select name="utilisateur_id" class="form-control" required>
            <option value="">-- Choix --</option>
            <?php foreach (session()->get('users') ?? [] as $u): ?>
                <option value="<?= $u['id'] ?>"><?= esc($u['prenom'] . ' ' . $u['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Département (optionnel)</label>
        <input type="number" name="departement_id" class="form-control"
               placeholder="ID département">
    </div>

    <div class="form-group">
        <label>Date du besoin</label>
        <input type="date" name="date_besoin" class="form-control" required>
    </div>

    <h4>Lignes de besoin</h4>
    <div id="lignes-container">
        <!-- Ligne par défaut (cloneable) -->
        <div class="ligne-row">
            <select name="lignes[0][produit_id]" class="form-control produit-select" required>
                <option value="">-- Produit --</option>
                <?php foreach ($produits as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= esc($p['reference'] . ' - ' . $p['designation']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="lignes[0][quantite_demandee]"
                   class="form-control quantite" min="1" value="1">
            <button type="button" class="btn btn-small btn-danger supprimer-ligne">×</button>
        </div>
    </div>

    <button type="button" class="btn btn-success add-ligne"><i class="fa fa-plus"></i> Ajouter une ligne</button>

    <button type="submit" class="btn btn-primary mt-3"><i class="fa fa-save"></i> Enregistrer le besoin</a>
    <a href="/besoins" class="btn btn-default">Annuler</a>
</form>

<script>
    // ---- Ajout dynamique de lignes ----
    const ajouterLigne = () => {
        const container = document.getElementById('lignes-container');
        const nbLignes = container.querySelectorAll('.ligne-row').length;
        const div = document.createElement('div');
        div.className = 'ligne-row';
        div.innerHTML = `
            <select name="lignes[${nbLignes}][produit_id]" class="form-control produit-select" required>
                <option value="">-- Produit --</option>
                <?php foreach ($produits as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= esc($p['reference'] . ' - ' . $p['designation']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="lignes[${nbLignes}][quantite_demandee]"
                   class="form-control quantite" min="1" value="1">
            <button type="button" class="btn btn-small btn-danger supprimer-ligne">×</button>
        `;
        container.appendChild(div);
    };

    const supprimerLigne = (btn) => {
        btn.parentElement.parentElement.remove();
    };

    document.querySelectorAll('.add-ligne').forEach(b => b.addEventListener('click', ajouterLigne));
    document.querySelectorAll('.supprimer-ligne').forEach(b => b.addEventListener('click', () => supprimerLigne(b)));
</script>

<?= $this->endSection() ?>
