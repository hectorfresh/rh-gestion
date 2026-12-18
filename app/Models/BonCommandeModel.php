<?php namespace App\Models;

use CodeIgniter\Model;

class BonCommandeModel extends Model
{
    protected $table            = 'bon_commande';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'demande_achat_id',
        'fournisseur_id',
        'reference',
        'date_creation',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'statut',
        'date_validation',
        'valide_par'
    ];

    public function getLignes($bcId)
    {
        $db = $this->db;
        $sql = "
            SELECT bcl.id,
                   bcl.id AS bon_commande_ligne_id,
                   bcl.article_id,
                   a.code AS reference,
                   a.libelle AS designation,
                   a.unite_mesure,
                   bcl.quantite_commandee,
                   bcl.quantite_commandee AS qte_commandee,
                   bcl.prix_unitaire,
                   (bcl.quantite_commandee * bcl.prix_unitaire) AS total_ligne,
                   COALESCE((SELECT SUM(rl.quantite_acceptee) FROM reception_ligne rl
                             WHERE rl.bon_commande_ligne_id = bcl.id), 0) AS qte_acceptee_cumulee,
                   GREATEST(bcl.quantite_commandee - COALESCE((SELECT SUM(rl.quantite_acceptee) FROM reception_ligne rl
                             WHERE rl.bon_commande_ligne_id = bcl.id), 0), 0) AS qte_ral
            FROM bon_commande_ligne bcl
            JOIN article a ON a.id = bcl.article_id
            WHERE bcl.bon_commande_id = ?
        ";
        return $db->query($sql, [$bcId])->getResultArray();
    }

    public function calculerTotaux(array $lignes)
    {
        $ht = 0.00;
        foreach ($lignes as $l) {
            $ht += ($l['quantite_commandee'] ?? 0) * ($l['prix_unitaire'] ?? 0);
        }
        $tva  = $ht * 0.20;
        $ttc  = $ht + $tva;
        return ['montant_ht' => number_format($ht, 2),
                'montant_tva' => number_format($tva, 2),
                'montant_ttc' => number_format($ttc, 2)];
    }

    /**
     * Générer un BC depuis une proforma choisie.
     * Appelé après approbation finale (DG).
     */
    public function genererDepuisProforma(int $proformaId, string $reference = ''): int|false
    {
        $proforma = $this->db->table('proforma')
            ->where('id', $proformaId)
            ->join('fournisseur', 'fournisseur.id = proforma.fournisseur_id')
            ->join('demande_achat da', 'da.id = proforma.demande_achat_id')
            ->select('proforma.*, fournisseur.nom AS fournisseur_nom, da.*')
            ->get()->getRowArray();

        if (!$proforma) {
            return false;
        }

        // Récupérer les lignes de la DA
        $lignesDA = $this->db->table('demande_achat_ligne')
            ->select('produit_id, quantite')
            ->where('demande_achat_id', $proforma['demande_achat_id'])
            ->get()->getResultArray();

        $lignesBC = [];
        foreach ($lignesDA as $l) {
            // Récupérer le prix catalogue du fournisseur pour ce produit
            $prix = $this->db->table('fournisseur_produit')
                ->where('fournisseur_id', $proforma['fournisseur_id'])
                ->where('produit_id', $l['produit_id'])
                ->select('prix_catalogue')
                ->get()->getRowArray();

            $prixUnitaire = $prix ? (float) $prix['prix_catalogue'] : 0;

            $lignesBC[] = [
                'produit_id'          => $l['produit_id'],
                'quantite_commandee'  => $l['quantite'],
                'prix_unitaire'       => $prixUnitaire
            ];
        }

        $totaux = $this->calculerTotaux($lignesBC);

        $this->insert([
            'demande_achat_id' => $proforma['demande_achat_id'],
            'fournisseur_id'   => $proforma['fournisseur_id'],
            'reference'        => $reference ?? 'BC-' . $proformaId,
            'date_creation'    => date('Y-m-d H:i:s'),
            'montant_ht'       => $totaux['montant_ht'],
            'montant_tva'      => $totaux['montant_tva'],
            'montant_ttc'      => $totaux['montant_ttc'],
            'statut'           => 'VALIDE' // Engagement budgétaire, JAMAIS stock physique
        ]);
        $bcId = $this->getInsertID();

        foreach ($lignesBC as $l) {
            $this->db->table('bon_commande_ligne')->insert([
                'bon_commande_id'    => $bcId,
                'produit_id'         => $l['produit_id'],
                'quantite_commandee' => $l['quantite_commandee'],
                'prix_unitaire'      => $l['prix_unitaire']
            ]);
        }

        // Marquer la proforma comme choisie
        $this->db->table('proforma')
            ->where('id', $proformaId)
            ->update(['est_choisi' => true]);

        // Mettre à jour le statut de la DA
        $statutModel = new \App\Models\StatutBesoinModel();
        $statutCommande = $statutModel->where('libelle', 'COMMANDÉ')->first();
        if ($statutCommande) {
            $this->db->table('demande_achat')
                ->where('id', $proforma['demande_achat_id'])
                ->update(['statut_id' => (int) $statutCommande['id']]);
        }

        return $bcId;
    }

    /**
     * Récupérer un BC avec ses lignes pour affichage/PDF.
     */
    public function detail($id)
    {
        $bc = $this->db->table('bon_commande bc')
            ->select('bc.*, f.nom AS fournisseur_nom, f.adresse AS fournisseur_adresse, f.contact AS fournisseur_contact,
                      da.utilisateur_id, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom,
                      d.libelle AS departement_libelle')
            ->join('fournisseur f', 'f.id = bc.fournisseur_id')
            ->join('demande_achat da', 'da.id = bc.demande_achat_id')
            ->join('utilisateur u', 'u.id = da.utilisateur_id')
            ->join('departement d', 'd.id = da.departement_id', 'left')
            ->where('bc.id', $id)
            ->get()->getRowArray();

        if (!$bc) return null;

        $bc['lignes'] = $this->getLignes($id);
        return $bc;
    }

    /**
     * Lister les BC par statut.
     */
    public function parStatut(string $statut)
    {
        return $this->where('statut', $statut)
            ->orderBy('date_creation', 'DESC')
            ->findAll();
    }
}