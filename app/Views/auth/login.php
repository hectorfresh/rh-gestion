<?= $this->extend('layout/base') ?>

<?= $this->section('content') ?>
<div class="login-wrap">
    <div class="app-card">
        <h3 class="text-center"><i class="fa fa-sign-in text-warning"></i> Connexion</h3>
        <p class="text-center text-muted">Accédez à votre espace TalentFlow.</p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('login') ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" required
                       value="<?= esc(old('email')) ?>" placeholder="vous@exemple.com">
            </div>
            <div class="form-group">
                <label for="mdp">Mot de passe</label>
                <input type="password" class="form-control" id="mdp" name="mdp" required placeholder="••••••">
            </div>
            <button type="submit" class="btn btn-warning btn-block">
                <i class="fa fa-sign-in"></i> Se connecter
            </button>
        </form>

        <?php if (! empty($demoUsers)): ?>
        <hr>
        <div class="card bg-light mt-3">
            <div class="card-header bg-warning text-dark">
                <strong><i class="fa fa-flask"></i> Comptes de démonstration (mot de passe : <code>password</code>)</strong>
            </div>
            <div class="card-body p-2">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Rôle</th>
                                <th>Email</th>
                                <th>Nom / Prénom</th>
                                <th>Droits principaux</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        // Style du badge selon le rôle
                        $styles = [
                            'dg'          => ['danger',     'DG'],
                            'rh'          => ['primary',    'RH'],
                            'manager'     => ['warning',    'Manager'],
                            'acheteur'    => ['info',       'Acheteur'],
                            'magasinier'  => ['secondary',  'Magasinier'],
                            'finance'     => ['success',    'Finance'],
                            'commercial'  => ['success',    'Commercial'],
                            'employe'     => ['dark',       'Employé'],
                            'candidat'    => ['dark',       'Candidat'],
                        ];
                        foreach ($demoUsers as $u):
                            $lib = strtolower((string) $u['role']);
                            [$badge, $label] = $styles[$lib] ?? ['default', ucfirst($lib)];
                        ?>
                            <tr>
                                <td><span class="badge badge-<?= $badge ?>"><?= esc($label) ?></span></td>
                                <td><code><?= esc($u['email']) ?></code></td>
                                <td><?= esc($u['nom'] . ' ' . $u['prenom']) ?></td>
                                <td><?= esc($u['description'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <hr>
        <p class="text-center small text-muted">
            Pas de compte ? <a href="<?= base_url('inscription') ?>">Créer un compte candidat</a>
        </p>
    </div>
</div>
<?= $this->endSection() ?>
