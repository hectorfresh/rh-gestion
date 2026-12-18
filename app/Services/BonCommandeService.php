<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class BonCommandeService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function budgetSuffisant(float $budgetAnnuel, float $engagementsEnCours, float $montantBc): bool
    {
        return $montantBc >= 0 && $montantBc <= max(0, $budgetAnnuel - $engagementsEnCours);
    }

    public static function avenantNecessiteApprobation(array $anciennesLignes, array $nouvellesLignes, float $seuilPourcent): bool
    {
        $ancienTotal = self::totalHt($anciennesLignes);
        $nouveauTotal = self::totalHt($nouvellesLignes);
        if (self::variationPourcent($ancienTotal, $nouveauTotal) > $seuilPourcent) {
            return true;
        }

        $anciennes = [];
        foreach ($anciennesLignes as $ligne) {
            $anciennes[(int) $ligne['id']] = $ligne;
        }
        $nouvelles = [];
        foreach ($nouvellesLignes as $ligne) {
            $nouvelles[(int) $ligne['id']] = $ligne;
        }
        if (array_keys($anciennes) !== array_keys($nouvelles)) {
            $anciennesIds = array_keys($anciennes);
            $nouvellesIds = array_keys($nouvelles);
            sort($anciennesIds);
            sort($nouvellesIds);
            if ($anciennesIds !== $nouvellesIds) {
                return true;
            }
        }

        foreach ($anciennes as $id => $ancienne) {
            $nouvelle = $nouvelles[$id] ?? null;
            if (! $nouvelle
                || self::variationPourcent((float) $ancienne['quantite_commandee'], (float) $nouvelle['quantite_commandee']) > $seuilPourcent
                || self::variationPourcent((float) $ancienne['prix_unitaire'], (float) $nouvelle['prix_unitaire']) > $seuilPourcent) {
                return true;
            }
        }

        return false;
    }

    public function creerDepuisChoix(int $choixId): int
    {
        $existant = $this->db->table('bon_commande')
            ->where('choix_fournisseur_id', $choixId)
            ->get()
            ->getRowArray();
        if ($existant) {
            return (int) $existant['id'];
        }

        $choix = $this->db->table('choix_fournisseur c')
            ->select('c.*, da.departement_id, da.utilisateur_id AS demandeur_id, da.statut_achat, o.fournisseur_id, o.delai_livraison, o.delai_paiement, o.conditions')
            ->join('demande_achat da', 'da.id = c.demande_achat_id')
            ->join('offre_fournisseur o', 'o.id = c.offre_id')
            ->where('c.id', $choixId)
            ->where('c.statut', 'VALIDEE')
            ->get()
            ->getRowArray();
        if (! $choix) {
            throw new \DomainException('Le choix fournisseur doit être validé par la DG avant de créer le BC.');
        }

        $offresLignes = $this->db->table('offre_ligne')
            ->where('offre_id', $choix['offre_id'])
            ->orderBy('id')
            ->get()
            ->getResultArray();
        if ($offresLignes === []) {
            throw new \DomainException('L’offre retenue ne comporte aucune ligne à commander.');
        }

        $tva = $this->tauxTva(date('Y-m-d'));
        $lignesBc = [];
        $ht = 0.0;
        foreach ($offresLignes as $ligneOffre) {
            $daLigneId = $ligneOffre['da_ligne_id'] ?? null;
            if (! $daLigneId) {
                $daLigne = $this->db->table('demande_achat_ligne')
                    ->where('demande_achat_id', $choix['demande_achat_id'])
                    ->where('article_id', $ligneOffre['article_id'])
                    ->where('qte_a_acheter', $ligneOffre['quantite_offre'])
                    ->get()
                    ->getRowArray();
                $daLigneId = $daLigne['id'] ?? null;
            }
            if (! $daLigneId) {
                throw new \DomainException('La ligne de l’offre ne peut pas être reliée à sa ligne de DA d’origine.');
            }
            $origine = $this->db->table('demande_achat_ligne')
                ->where('id', $daLigneId)
                ->where('demande_achat_id', $choix['demande_achat_id'])
                ->get()
                ->getRowArray();
            if (! $origine || (int) $origine['article_id'] !== (int) $ligneOffre['article_id']
                || (int) $ligneOffre['quantite_offre'] !== (int) $origine['qte_a_acheter']) {
                throw new \DomainException('La quantité ou l’article de l’offre ne correspond plus au manque de la DA.');
            }

            $tauxTva = (float) $tva['taux'];
            $montantLigne = (float) $ligneOffre['prix_unitaire'] * (int) $ligneOffre['quantite_offre']
                * (1 - (float) ($ligneOffre['remise_pourcent'] ?? 0) / 100);
            $ht += $montantLigne;
            $lignesBc[] = [
                'article_id' => (int) $ligneOffre['article_id'],
                'da_ligne_id' => (int) $daLigneId,
                'quantite_commandee' => (int) $ligneOffre['quantite_offre'],
                'prix_unitaire' => (float) $ligneOffre['prix_unitaire'],
                'taux_tva_fige' => $tauxTva,
                'remise_pourcent' => (float) ($ligneOffre['remise_pourcent'] ?? 0),
            ];
        }
        $tvaMontant = self::totalTva($lignesBc);
        $ttc = $ht + $tvaMontant;
        $reference = 'BC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->transBegin();
        try {
            $this->db->table('bon_commande')->insert([
                'demande_achat_id' => (int) $choix['demande_achat_id'],
                'fournisseur_id' => (int) $choix['fournisseur_id'],
                'choix_fournisseur_id' => $choixId,
                'acheteur_id' => (int) $choix['choisi_par'],
                'reference' => $reference,
                'date_creation' => date('Y-m-d H:i:s'),
                'montant_ht' => round($ht, 2),
                'montant_tva' => round($tvaMontant, 2),
                'montant_ttc' => round($ttc, 2),
                'delai_livraison' => (int) $choix['delai_livraison'],
                'delai_paiement' => (int) $choix['delai_paiement'],
                'conditions_paiement' => trim((string) ($choix['conditions'] ?? '')),
                'statut' => 'BROUILLON',
                'engagement_budgetaire' => 0,
            ]);
            $bcId = (int) $this->db->insertID();
            foreach ($lignesBc as $ligneBc) {
                $ligneBc['bon_commande_id'] = $bcId;
                $this->db->table('bon_commande_ligne')->insert($ligneBc);
            }
            $this->db->table('demande_achat')
                ->where('id', $choix['demande_achat_id'])
                ->update(['statut_achat' => 'BC_BROUILLON']);
            $this->notifier((int) $choix['choisi_par'], 'Le BC ' . $reference . ' est créé en brouillon et attend la confirmation budgétaire de la finance.', '/bon_commande/' . $bcId);
            $this->terminerTransaction('Impossible de créer le bon de commande.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof \DomainException) {
                throw $e;
            }
            throw new \RuntimeException('Erreur lors de la création du bon de commande : ' . $e->getMessage(), 0, $e);
        }

        return $bcId;
    }

    public function approuver(int $bcId, int $financeId): void
    {
        $this->db->transBegin();
        try {
            $bc = $this->verrouillerBc($bcId);
            if ($bc['statut'] !== 'BROUILLON') {
                throw new \DomainException('Seul un BC brouillon peut être approuvé.');
            }
            if ($this->db->table('engagement_budgetaire')->where('bon_commande_id', $bcId)->countAllResults() > 0) {
                throw new \DomainException('Un engagement existe déjà pour ce BC.');
            }

            $annee = (int) date('Y');
            $budget = $this->budgetAchat((int) $bc['departement_id'], $annee, true);
            $engagements = $this->engagementsActifs((int) $bc['departement_id'], $annee);
            if (! self::budgetSuffisant($budget, $engagements, (float) $bc['montant_ttc'])) {
                throw new \DomainException('Budget achat insuffisant : disponible ' . number_format(max(0, $budget - $engagements), 0, ',', ' ') . ' Ar, BC ' . number_format((float) $bc['montant_ttc'], 0, ',', ' ') . ' Ar.');
            }

            $this->db->table('engagement_budgetaire')->insert([
                'bon_commande_id' => $bcId,
                'demande_achat_id' => (int) $bc['demande_achat_id'],
                'departement_id' => (int) $bc['departement_id'],
                'montant_engage' => (float) $bc['montant_ttc'],
                'montant_restant' => max(0, $budget - $engagements - (float) $bc['montant_ttc']),
                'annee' => $annee,
            ]);
            $this->db->table('bon_commande')->where('id', $bcId)->update([
                'statut' => 'APPROUVE',
                'date_validation' => date('Y-m-d H:i:s'),
                'valide_par' => $financeId,
                'engagement_budgetaire' => 1,
            ]);
            $this->db->table('demande_achat')
                ->where('id', $bc['demande_achat_id'])
                ->update(['statut_achat' => 'COMMANDÉ']);
            $this->enregistrerDecisionFinance($bcId, $financeId, 'BC approuvé et engagement budgétaire créé.');
            $this->notifier((int) $bc['acheteur_id'], 'Le BC ' . $bc['reference'] . ' est approuvé et son engagement budgétaire est créé.', '/bon_commande/' . $bcId);
            $this->terminerTransaction('Impossible d’approuver le bon de commande.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function envoyer(int $bcId, int $acheteurId): void
    {
        $bc = $this->verrouillerBc($bcId);
        if ($bc['statut'] !== 'APPROUVE' || (int) $bc['acheteur_id'] !== $acheteurId) {
            throw new \DomainException('Seul l’acheteur responsable peut envoyer un BC approuvé.');
        }
        $this->db->table('bon_commande')->where('id', $bcId)->update(['statut' => 'ENVOYE']);
        $this->notifier((int) $bc['acheteur_id'], 'Le BC ' . $bc['reference'] . ' a été marqué comme envoyé au fournisseur.', '/bon_commande/' . $bcId);
    }

    public function changerStatut(int $bcId, string $nouveauStatut, int $acteurId): void
    {
        $transitions = [
            'ENVOYE' => ['PARTIELLEMENT_RECU', 'RECU', 'ANNULE'],
            'PARTIELLEMENT_RECU' => ['RECU', 'ANNULE'],
            'RECU' => ['CLOTURE'],
        ];
        $bc = $this->verrouillerBc($bcId);
        if (! in_array($nouveauStatut, $transitions[$bc['statut']] ?? [], true)) {
            throw new \DomainException('Transition de statut BC non autorisée.');
        }
        if ($nouveauStatut === 'ANNULE' && ! in_array($this->roleUtilisateur($acteurId), ['finance', 'dg'], true)) {
            throw new \DomainException('Seuls Finance ou la DG peuvent annuler un BC envoyé.');
        }
        $this->db->transBegin();
        try {
            $this->db->table('bon_commande')->where('id', $bcId)->update(['statut' => $nouveauStatut]);
            if ($nouveauStatut === 'ANNULE') {
                $this->db->table('engagement_budgetaire')
                    ->where('bon_commande_id', $bcId)
                    ->update(['montant_engage' => 0, 'montant_restant' => 0]);
                $this->db->table('bon_commande')->where('id', $bcId)->update(['engagement_budgetaire' => 0]);
            }
            $this->terminerTransaction('Impossible de mettre à jour le statut du BC.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function enregistrerAvenant(int $bcId, int $acteurId, string $motif, array $lignesSoumises): int
    {
        if (trim($motif) === '') {
            throw new \DomainException('Le motif de l’avenant est obligatoire.');
        }
        $this->db->transBegin();
        try {
            $bc = $this->verrouillerBc($bcId);
            if (! in_array($bc['statut'], ['APPROUVE', 'ENVOYE', 'PARTIELLEMENT_RECU'], true)) {
                throw new \DomainException('Un avenant nécessite un BC déjà approuvé.');
            }
            if ($this->db->table('bon_commande_version')->where('bon_commande_id', $bcId)->where('statut', 'Brouillon')->countAllResults() > 0) {
                throw new \DomainException('Un avenant attend déjà une validation.');
            }
            $anciennes = $this->lignes($bcId);
            $nouvelles = [];
            foreach ($anciennes as $ligne) {
                $input = $lignesSoumises[$ligne['id']] ?? null;
                if (! is_array($input) || ! is_numeric($input['quantite'] ?? null) || (int) $input['quantite'] < 1
                    || ! is_numeric($input['prix_unitaire'] ?? null) || (float) $input['prix_unitaire'] < 0) {
                    throw new \DomainException('Chaque ligne de BC doit avoir une quantité positive et un prix valide.');
                }
                $nouvelles[] = array_merge($ligne, [
                    'quantite_commandee' => (int) $input['quantite'],
                    'prix_unitaire' => (float) $input['prix_unitaire'],
                ]);
            }
            $seuil = $this->seuilAvenant();
            $approbationRequise = self::avenantNecessiteApprobation($anciennes, $nouvelles, $seuil);
            $ht = self::totalHt($nouvelles);
            $tva = self::totalTva($nouvelles);
            $parent = $this->db->table('bon_commande_version')
                ->where('bon_commande_id', $bcId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            $instantane = [
                'lignes' => array_map(static fn (array $ligne): array => [
                    'id' => (int) $ligne['id'],
                    'da_ligne_id' => (int) $ligne['da_ligne_id'],
                    'article_id' => (int) $ligne['article_id'],
                    'quantite_commandee' => (int) $ligne['quantite_commandee'],
                    'prix_unitaire' => (float) $ligne['prix_unitaire'],
                    'taux_tva_fige' => (float) $ligne['taux_tva_fige'],
                    'remise_pourcent' => (float) $ligne['remise_pourcent'],
                ], $nouvelles),
            ];
            $this->db->table('bon_commande_version')->insert([
                'bon_commande_id' => $bcId,
                'version_parent' => $parent['id'] ?? null,
                'date_version' => date('Y-m-d H:i:s'),
                'motif_avenant' => trim($motif),
                'montant_ht' => round($ht, 2),
                'montant_tva' => round($tva, 2),
                'montant_ttc' => round($ht + $tva, 2),
                'statut' => $approbationRequise ? 'Brouillon' : 'Validé',
                'instantane_json' => json_encode($instantane, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'valide_par' => $approbationRequise ? null : $acteurId,
            ]);
            $versionId = (int) $this->db->insertID();
            if (! $approbationRequise) {
                $this->appliquerAvenant($bc, $versionId, $instantane, $ht, $tva, $acteurId);
            } else {
                $this->notifierAuxRoles(['finance'], 'L’avenant du BC ' . $bc['reference'] . ' attend une nouvelle validation budgétaire.', '/bon_commande/' . $bcId);
            }
            $this->terminerTransaction('Impossible d’enregistrer l’avenant du BC.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        return $versionId;
    }

    public function approuverAvenant(int $bcId, int $versionId, int $financeId): void
    {
        $this->db->transBegin();
        try {
            $bc = $this->verrouillerBc($bcId);
            $version = $this->db->query(
                "SELECT * FROM bon_commande_version WHERE id = ? AND bon_commande_id = ? AND statut = 'Brouillon' FOR UPDATE",
                [$versionId, $bcId]
            )->getRowArray();
            if (! $version) {
                throw new \DomainException('Aucun avenant brouillon correspondant à ce BC.');
            }
            $instantane = json_decode($version['instantane_json'], true, 512, JSON_THROW_ON_ERROR);
            $this->verifierBudgetAvenant($bc, (float) $version['montant_ttc']);
            $this->appliquerAvenant($bc, $versionId, $instantane, (float) $version['montant_ht'], (float) $version['montant_tva'], $financeId);
            $this->terminerTransaction('Impossible d’approuver l’avenant.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function detail(int $bcId): array
    {
        $bc = $this->db->table('bon_commande bc')
            ->select('bc.*, f.nom AS fournisseur_nom, f.adresse AS fournisseur_adresse, f.contact AS fournisseur_contact, da.utilisateur_id AS demandeur_id, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, d.libelle AS departement_libelle, d.id AS departement_id, a.nom AS acheteur_nom, a.prenom AS acheteur_prenom')
            ->join('fournisseur f', 'f.id = bc.fournisseur_id')
            ->join('demande_achat da', 'da.id = bc.demande_achat_id')
            ->join('utilisateur u', 'u.id = da.utilisateur_id')
            ->join('departement d', 'd.id = da.departement_id', 'left')
            ->join('utilisateur a', 'a.id = bc.acheteur_id', 'left')
            ->where('bc.id', $bcId)
            ->get()
            ->getRowArray();
        if (! $bc) {
            throw new \DomainException('Bon de commande introuvable.');
        }
        $bc['lignes'] = $this->lignes($bcId);
        $bc['versions'] = $this->db->table('bon_commande_version')
            ->where('bon_commande_id', $bcId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        $bc['budget_disponible'] = null;
        $bc['engagements_en_cours'] = null;
        if ($bc['statut'] === 'BROUILLON') {
            $bc['budget_annuel'] = $this->budgetAchat((int) $bc['departement_id'], (int) date('Y'));
            $bc['engagements_en_cours'] = $this->engagementsActifs((int) $bc['departement_id'], (int) date('Y'));
            $bc['budget_disponible'] = max(0, $bc['budget_annuel'] - $bc['engagements_en_cours']);
        }
        return $bc;
    }

    public function lister(): array
    {
        return $this->db->table('bon_commande bc')
            ->select('bc.*, f.nom AS fournisseur_nom')
            ->join('fournisseur f', 'f.id = bc.fournisseur_id')
            ->orderBy('bc.date_creation', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function synchroniserReception(int $bcId): void
    {
        $totaux = $this->db->query(
            "SELECT COALESCE(SUM(bcl.quantite_commandee), 0) AS commande,
                    COALESCE(SUM(COALESCE(recues.quantite_acceptee, 0)), 0) AS acceptee
             FROM bon_commande_ligne bcl
             LEFT JOIN (
                 SELECT brl.bon_commande_ligne_id, SUM(brl.quantite_acceptee) AS quantite_acceptee
                 FROM bon_reception_ligne brl
                 JOIN reception r ON r.id = brl.bon_reception_id
                 WHERE r.bon_commande_id = ?
                 GROUP BY brl.bon_commande_ligne_id
             ) recues ON recues.bon_commande_ligne_id = bcl.id
             WHERE bcl.bon_commande_id = ?",
            [$bcId, $bcId]
        )->getRowArray();
        if ((int) $totaux['acceptee'] === 0) {
            return;
        }
        $statut = (int) $totaux['acceptee'] >= (int) $totaux['commande'] ? 'RECU' : 'PARTIELLEMENT_RECU';
        $this->db->table('bon_commande')->where('id', $bcId)->whereIn('statut', ['ENVOYE', 'PARTIELLEMENT_RECU'])->update(['statut' => $statut]);
    }

    private function appliquerAvenant(array $bc, int $versionId, array $instantane, float $ht, float $tva, int $acteurId): void
    {
        $ttc = $ht + $tva;
        $this->verifierBudgetAvenant($bc, $ttc);
        foreach ($instantane['lignes'] as $ligne) {
            $this->db->table('bon_commande_ligne')
                ->where('bon_commande_id', $bc['id'])
                ->where('id', $ligne['id'])
                ->update([
                    'quantite_commandee' => (int) $ligne['quantite_commandee'],
                    'prix_unitaire' => (float) $ligne['prix_unitaire'],
                    'taux_tva_fige' => (float) $ligne['taux_tva_fige'],
                    'remise_pourcent' => (float) $ligne['remise_pourcent'],
                ]);
        }
        $this->db->table('bon_commande')
            ->where('id', $bc['id'])
            ->update([
                'montant_ht' => round($ht, 2),
                'montant_tva' => round($tva, 2),
                'montant_ttc' => round($ttc, 2),
            ]);
        $this->db->table('bon_commande_version')
            ->where('id', $versionId)
            ->update(['statut' => 'Validé', 'valide_par' => $acteurId]);
        $engagement = $this->db->table('engagement_budgetaire')->where('bon_commande_id', $bc['id'])->get()->getRowArray();
        if ($engagement) {
            $budget = $this->budgetAchat((int) $bc['departement_id'], (int) $engagement['annee'], true);
            $enCours = $this->engagementsActifs((int) $bc['departement_id'], (int) $engagement['annee'], (int) $bc['id']);
            $this->db->table('engagement_budgetaire')->where('id', $engagement['id'])->update([
                'montant_engage' => round($ttc, 2),
                'montant_restant' => max(0, $budget - $enCours - $ttc),
            ]);
        }
        $this->notifier((int) $bc['acheteur_id'], 'L’avenant du BC ' . $bc['reference'] . ' est validé.', '/bon_commande/' . $bc['id']);
    }

    private function verifierBudgetAvenant(array $bc, float $nouveauMontant): void
    {
        $engagement = $this->db->table('engagement_budgetaire')->where('bon_commande_id', $bc['id'])->get()->getRowArray();
        if (! $engagement) {
            throw new \DomainException('Aucun engagement budgétaire n’existe pour ce BC.');
        }
        $budget = $this->budgetAchat((int) $bc['departement_id'], (int) $engagement['annee'], true);
        $enCours = $this->engagementsActifs((int) $bc['departement_id'], (int) $engagement['annee'], (int) $bc['id']);
        if (! self::budgetSuffisant($budget, $enCours, $nouveauMontant)) {
            throw new \DomainException('L’avenant dépasse le budget achat disponible : ' . number_format(max(0, $budget - $enCours), 0, ',', ' ') . ' Ar disponibles.');
        }
    }

    private function lignes(int $bcId): array
    {
        return $this->db->table('bon_commande_ligne bcl')
            ->select('bcl.*, a.code AS reference, a.libelle AS designation, a.unite_mesure, (bcl.quantite_commandee * bcl.prix_unitaire * (1 - bcl.remise_pourcent / 100)) AS montant_ht_ligne, (bcl.quantite_commandee * bcl.prix_unitaire * (1 - bcl.remise_pourcent / 100) * bcl.taux_tva_fige / 100) AS montant_tva_ligne, (bcl.quantite_commandee * bcl.prix_unitaire * (1 - bcl.remise_pourcent / 100) * (1 + bcl.taux_tva_fige / 100)) AS total_ligne')
            ->join('article a', 'a.id = bcl.article_id')
            ->where('bcl.bon_commande_id', $bcId)
            ->orderBy('bcl.id')
            ->get()
            ->getResultArray();
    }

    private function tauxTva(string $date): array
    {
        $taux = $this->db->table('taux_tva')
            ->where('actif', 1)
            ->where('date_debut <=', $date)
            ->groupStart()
                ->where('date_fin', null)
                ->orWhere('date_fin >=', $date)
            ->groupEnd()
            ->orderBy('date_debut', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        if (! $taux) {
            throw new \DomainException('Aucun taux de TVA actif à la date de création du BC.');
        }
        return $taux;
    }

    private function budgetAchat(int $departementId, int $annee, bool $verrouiller = false): float
    {
        if ($verrouiller) {
            $row = $this->db->query(
                "SELECT montant_annuel FROM budget_departement WHERE departement_id = ? AND annee = ? AND type = 'achat' FOR UPDATE",
                [$departementId, $annee]
            )->getRowArray();
        } else {
            $row = $this->db->table('budget_departement')
                ->select('montant_annuel')
                ->where('departement_id', $departementId)
                ->where('annee', $annee)
                ->where('type', 'achat')
                ->get()
                ->getRowArray();
        }
        if (! $row) {
            throw new \DomainException('Aucun budget achat n’est défini pour ce département et cette année.');
        }
        return (float) $row['montant_annuel'];
    }

    private function engagementsActifs(int $departementId, int $annee, ?int $exclureBcId = null): float
    {
        $builder = $this->db->table('engagement_budgetaire e')
            ->selectSum('e.montant_engage', 'total')
            ->where('e.departement_id', $departementId)
            ->where('e.annee', $annee);
        if ($exclureBcId !== null) {
            $builder->groupStart()
                ->where('e.bon_commande_id !=', $exclureBcId)
                ->orWhere('e.bon_commande_id', null)
                ->groupEnd();
        }
        return (float) (($builder->get()->getRowArray()['total'] ?? 0));
    }

    private function verrouillerBc(int $bcId): array
    {
        $bc = $this->db->query(
            'SELECT bc.*, da.departement_id FROM bon_commande bc JOIN demande_achat da ON da.id = bc.demande_achat_id WHERE bc.id = ? FOR UPDATE',
            [$bcId]
        )->getRowArray();
        if (! $bc) {
            throw new \DomainException('Bon de commande introuvable.');
        }
        return $bc;
    }

    private function enregistrerDecisionFinance(int $bcId, int $financeId, string $commentaire): void
    {
        if (! $this->db->tableExists('approval_step')) {
            return;
        }
        $config = $this->db->table('approval_config')
            ->where('document_type', 'bon_commande')
            ->where('role_approver', 'finance')
            ->where('actif', 1)
            ->get()
            ->getRowArray();
        $this->db->table('approval_step')->insert([
            'document_type' => 'bon_commande',
            'document_id' => $bcId,
            'level' => (int) ($config['level'] ?? 1),
            'approver_id' => $financeId,
            'decision' => 'Approuvé',
            'commentaire' => $commentaire,
            'decided_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function roleUtilisateur(int $utilisateurId): string
    {
        $row = $this->db->table('utilisateur u')
            ->select('r.libelle')
            ->join('role r', 'r.id = u.role_id')
            ->where('u.id', $utilisateurId)
            ->get()
            ->getRowArray();
        return mb_strtolower((string) ($row['libelle'] ?? ''));
    }

    private function seuilAvenant(): float
    {
        if (! $this->db->tableExists('regle_avenant_bc')) {
            return 1.0;
        }
        $row = $this->db->table('regle_avenant_bc')->where('actif', 1)->get()->getRowArray();
        return (float) ($row['seuil_ecart_pourcent'] ?? 1.0);
    }

    private function notifier(int $utilisateurId, string $message, string $lien): void
    {
        if ($utilisateurId > 0) {
            (new NotificationService())->envoyer($utilisateurId, $message, $lien);
        }
    }

    private function notifierAuxRoles(array $roles, string $message, string $lien): void
    {
        (new NotificationService())->envoyerAuxRoles($roles, $message, $lien);
    }

    private function terminerTransaction(string $messageErreur): void
    {
        if (! $this->db->transStatus() || ! $this->db->transCommit()) {
            throw new \RuntimeException($messageErreur);
        }
    }

    private static function totalHt(array $lignes): float
    {
        return array_sum(array_map(
            static fn (array $ligne): float => (float) $ligne['quantite_commandee'] * (float) $ligne['prix_unitaire']
                * (1 - (float) ($ligne['remise_pourcent'] ?? 0) / 100),
            $lignes
        ));
    }

    private static function totalTva(array $lignes): float
    {
        return array_sum(array_map(
            static fn (array $ligne): float => (float) $ligne['quantite_commandee'] * (float) $ligne['prix_unitaire']
                * (1 - (float) ($ligne['remise_pourcent'] ?? 0) / 100)
                * (float) $ligne['taux_tva_fige'] / 100,
            $lignes
        ));
    }

    private static function variationPourcent(float $ancien, float $nouveau): float
    {
        if ($ancien === 0.0) {
            return $nouveau === 0.0 ? 0.0 : INF;
        }
        return abs($nouveau - $ancien) / abs($ancien) * 100;
    }
}
