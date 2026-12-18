<?php

namespace App\Controllers;

use App\Services\AchatWorkflowService;

class AchatController extends BaseController
{
    private ?AchatWorkflowService $workflow = null;

    private function workflow(): AchatWorkflowService
    {
        return $this->workflow ??= new AchatWorkflowService();
    }

    protected function role(): string
    {
        return mb_strtolower(parent::role());
    }

    private function utilisateurId(): int
    {
        return (int) (session()->get('user')['id'] ?? (session()->get('user')['id'] ?? null) ?? 0);
    }

    public function index(): string|object
    {
        if ($redirect = $this->exigerRoles(['acheteur', 'magasinier', 'chef_hierarchique', 'manager', 'finance', 'dg', 'employe', 'employee'])) {
            return $redirect;
        }

        $demandeurId = in_array($this->role(), ['employe', 'employee'], true) ? $this->utilisateurId() : null;
        return $this->vue('achat/index', [
            'titre' => 'Demandes d’achat approuvées',
            'active' => 'achats',
            'demandes' => $this->workflow()->demandesApprouvees($demandeurId),
            'role' => $this->role(),
        ]);
    }

    public function stock(int $demandeId): string|object
    {
        if ($redirect = $this->exigerRoles(['acheteur', 'magasinier'])) {
            return $redirect;
        }
        if ($this->request->is('post') && $this->role() !== 'acheteur') {
            return $this->erreur('Seul le service achat peut lancer la vérification du stock.', 'achats');
        }

        try {
            $demande = $this->request->is('post')
                ? $this->workflow()->verifierStock($demandeId, $this->utilisateurId())
                : $this->workflow()->detailAchat($demandeId);
        } catch (\DomainException $e) {
            return $this->erreur($e->getMessage(), 'achats');
        }

        return $this->vue('achat/stock', [
            'titre' => 'Vérification du stock — DA #' . $demandeId,
            'active' => 'achats',
            'demande' => $demande,
            'role' => $this->role(),
        ]);
    }

    public function confirmerStock(int $demandeId): object
    {
        if ($redirect = $this->exigerRoles(['magasinier'])) {
            return $redirect;
        }

        try {
            $this->workflow()->confirmerStockMagasinier(
                $demandeId,
                $this->utilisateurId(),
                (array) $this->request->getPost('quantites')
            );
        } catch (\DomainException $e) {
            return $this->erreur($e->getMessage(), 'achats/' . $demandeId . '/stock');
        }

        return $this->ok('Les quantités réelles ont été confirmées.', 'achats/' . $demandeId . '/stock');
    }

    public function offres(int $demandeId): string|object
    {
        if ($redirect = $this->exigerRoles(['acheteur'])) {
            return $redirect;
        }

        try {
            $demande = $this->workflow()->detailAchat($demandeId);
            $offres = $this->workflow()->obtenirOffres($demandeId);
        } catch (\DomainException $e) {
            return $this->erreur($e->getMessage(), 'achats');
        }

        $fournisseurs = db_connect()->table('fournisseur')
            ->where('actif', 1)
            ->orderBy('nom')
            ->get()
            ->getResultArray();

        return $this->vue('achat/offres', [
            'titre' => 'Offres fournisseurs — DA #' . $demandeId,
            'active' => 'achats',
            'demande' => $demande,
            'offres' => $offres,
            'limiteOffres' => $this->workflow()->maximumOffres(),
            'fournisseurs' => $fournisseurs,
            'peutSaisir' => $demande['statut_achat'] !== 'SATISFAITE_PAR_STOCK',
        ]);
    }

    public function enregistrerOffre(int $demandeId): object
    {
        if ($redirect = $this->exigerRoles(['acheteur'])) {
            return $redirect;
        }

        $rules = [
            'fournisseur_id' => 'required|is_natural_no_zero',
            'delai_livraison' => 'required|is_natural',
            'delai_paiement' => 'required|is_natural',
            'qualite' => 'required|in_list[STANDARD,SUP,PREMIUM]',
            'conditions' => 'permit_empty|max_length[5000]',
        ];
        if (! $this->validate($rules)) {
            return $this->erreur(implode(' ', $this->validator->getErrors()), 'achats/' . $demandeId . '/offres');
        }

        $fichier = $this->request->getFile('fichier_proforma');
        $nomFichier = null;
        if ($fichier && $fichier->isValid() && ! $fichier->hasMoved()) {
            if (! in_array($fichier->getMimeType(), ['application/pdf', 'image/jpeg', 'image/png'], true) || $fichier->getSize() > 5 * 1024 * 1024) {
                return $this->erreur('La pro-forma doit être un PDF, JPG ou PNG de 5 Mo maximum.', 'achats/' . $demandeId . '/offres');
            }
            $nomFichier = $fichier->getRandomName();
            $repertoire = WRITEPATH . 'uploads/proformas';
            if (! is_dir($repertoire) && ! mkdir($repertoire, 0750, true) && ! is_dir($repertoire)) {
                return $this->erreur('Le répertoire de dépôt des pro-formas ne peut pas être créé.', 'achats/' . $demandeId . '/offres');
            }
            $fichier->move($repertoire, $nomFichier);
            $nomFichier = 'proformas/' . $nomFichier;
        } elseif ($fichier && $fichier->getError() !== UPLOAD_ERR_NO_FILE) {
            return $this->erreur('Le fichier de pro-forma n’a pas pu être téléversé.', 'achats/' . $demandeId . '/offres');
        } else {
            return $this->erreur('Joignez le fichier de pro-forma du fournisseur.', 'achats/' . $demandeId . '/offres');
        }

        try {
            $this->workflow()->enregistrerOffre(
                $demandeId,
                [
                    'fournisseur_id' => (int) $this->request->getPost('fournisseur_id'),
                    'delai_livraison' => (int) $this->request->getPost('delai_livraison'),
                    'delai_paiement' => (int) $this->request->getPost('delai_paiement'),
                    'qualite' => $this->request->getPost('qualite'),
                    'conditions' => $this->request->getPost('conditions'),
                    'lignes' => (array) $this->request->getPost('lignes'),
                ],
                $nomFichier
            );
        } catch (\DomainException $e) {
            if ($nomFichier !== null && is_file(WRITEPATH . 'uploads/' . $nomFichier)) {
                unlink(WRITEPATH . 'uploads/' . $nomFichier);
            }
            return $this->erreur($e->getMessage(), 'achats/' . $demandeId . '/offres');
        } catch (\Throwable $e) {
            if ($nomFichier !== null && is_file(WRITEPATH . 'uploads/' . $nomFichier)) {
                unlink(WRITEPATH . 'uploads/' . $nomFichier);
            }
            throw $e;
        }

        return $this->ok('L’offre fournisseur a été enregistrée.', 'achats/' . $demandeId . '/offres');
    }

    public function comparatif(int $demandeId): string|object
    {
        if ($redirect = $this->exigerRoles(['acheteur', 'demandeur', 'chef_hierarchique', 'manager', 'finance', 'dg', 'employe', 'employee'])) {
            return $redirect;
        }

        try {
            $comparatif = $this->workflow()->comparatif($demandeId);
        } catch (\DomainException $e) {
            return $this->erreur($e->getMessage(), 'achats');
        }
        if (in_array($this->role(), ['employe', 'employee'], true)
            && (int) $comparatif['demande']['utilisateur_id'] !== $this->utilisateurId()) {
            return $this->erreur('Vous ne pouvez consulter que le comparatif de votre propre demande.', 'achats');
        }

        return $this->vue('achat/comparatif', [
            'titre' => 'Comparatif des offres — DA #' . $demandeId,
            'active' => 'achats',
            'comparatif' => $comparatif,
            'role' => $this->role(),
        ]);
    }

    public function proposerChoix(int $demandeId): object
    {
        if ($redirect = $this->exigerRoles(['acheteur'])) {
            return $redirect;
        }

        try {
            $choixId = $this->workflow()->proposerChoix(
                $demandeId,
                (int) $this->request->getPost('offre_id'),
                $this->utilisateurId(),
                (string) $this->request->getPost('motif')
            );
        } catch (\DomainException $e) {
            return $this->erreur($e->getMessage(), 'achats/' . $demandeId . '/comparatif');
        }

        return $this->ok('Proposition de choix #' . $choixId . ' envoyée dans le circuit de validation.', 'achats/' . $demandeId . '/circuit');
    }

    public function circuit(int $demandeId): string|object
    {
        if ($redirect = $this->exigerRoles(['acheteur', 'demandeur', 'chef_hierarchique', 'manager', 'finance', 'dg', 'employe', 'employee'])) {
            return $redirect;
        }
        try {
            $demande = $this->workflow()->detailAchat($demandeId);
            $etapes = $this->workflow()->circuitChoix($demandeId);
        } catch (\DomainException $e) {
            return $this->erreur($e->getMessage(), 'achats');
        }
        if (in_array($this->role(), ['employe', 'employee'], true)
            && (int) $demande['utilisateur_id'] !== $this->utilisateurId()) {
            return $this->erreur('Vous ne pouvez consulter que le circuit de votre propre demande.', 'achats');
        }

        return $this->vue('achat/circuit', [
            'titre' => 'Circuit du choix — DA #' . $demandeId,
            'active' => 'achats',
            'demande' => $demande,
            'etapes' => $etapes,
            'role' => $this->role(),
            'utilisateurId' => $this->utilisateurId(),
        ]);
    }

    public function decider(int $demandeId): object
    {
        if ($redirect = $this->exigerRoles(['demandeur', 'chef_hierarchique', 'manager', 'finance', 'dg', 'employe', 'employee'])) {
            return $redirect;
        }
        try {
            $this->workflow()->deciderChoix(
                $demandeId,
                $this->utilisateurId(),
                $this->role() === 'manager' ? 'chef_hierarchique' : $this->role(),
                (string) $this->request->getPost('decision'),
                (string) $this->request->getPost('commentaire')
            );
        } catch (\DomainException $e) {
            return $this->erreur($e->getMessage(), 'achats/' . $demandeId . '/circuit');
        }

        return $this->ok('La décision a été enregistrée.', 'achats/' . $demandeId . '/circuit');
    }

    public function telechargerProforma(int $offreId): object
    {
        if ($redirect = $this->exigerRoles(['acheteur', 'chef_hierarchique', 'manager', 'finance', 'dg'])) {
            return $redirect;
        }

        $relativePath = $this->workflow()->cheminFichierOffre($offreId);
        if (! $relativePath || ! str_starts_with($relativePath, 'proformas/')) {
            return $this->erreur('Fichier de pro-forma introuvable.', 'achats');
        }
        $path = realpath(WRITEPATH . 'uploads/' . $relativePath);
        $racine = realpath(WRITEPATH . 'uploads/proformas');
        if (! $path || ! $racine || ! str_starts_with($path, $racine . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            return $this->erreur('Fichier de pro-forma introuvable.', 'achats');
        }

        return $this->response->download($path, null);
    }
}
