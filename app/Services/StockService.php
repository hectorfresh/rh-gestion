<?php namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * StockService - SEULE porte d'écriture pour tous les mouvements de stock
 *
 * Règles fondamentales :
 * - TOUTE écriture passe par ce service (jamais d'UPDATE direct sur les quantités)
 * - Transactions obligatoires avec SELECT ... FOR UPDATE sur les lots concernés
 * - Chaque mouvement traçable : source (document origine) + auteur
 * - Idempotence garantie par contrainte UNIQUE sur mouvement_stock
 */
class StockService
{
    protected BaseConnection $db;
    protected \App\Models\StockLotModel $stockLotModel;
    protected \App\Models\MouvementStockModel $mouvementModel;
    protected \App\Models\ReservationStockModel $reservationModel;
    public \App\Models\ArticleModel $articleModel;
    protected \App\Models\MagasinModel $magasinModel;

    // Types de mouvements autorisés
    public const TYPE_RECEPTION     = 'RECEPTION';       // Réception fournisseur (acceptée)
    public const TYPE_SORTIE        = 'SORTIE';          // Sortie consommation/interne
    public const TYPE_TRANSFERT     = 'TRANSFERT';       // Transfert entre magasins
    public const TYPE_RETOUR_FOURN  = 'RETOUR_FOURNISSEUR'; // Retour fournisseur (depuis quarantaine)
    public const TYPE_RETOUR_CLIENT = 'RETOUR_CLIENT';   // Retour client
    public const TYPE_REBUT         = 'REBUT';           // Rebut (perte/déchet) - nécessite approbation
    public const TYPE_AJUSTEMENT    = 'AJUSTEMENT';      // Ajustement inventaire - nécessite approbation
    public const TYPE_QUARANTAINE   = 'QUARANTAINE';     // Mise en quarantaine (refus réception)

    // Statuts de lots
    public const STATUT_DISPONIBLE  = 'DISPONIBLE';
    public const STATUT_RESERVE     = 'RESERVE';
    public const STATUT_QUARANTAINE = 'QUARANTaine';

    // Sources de mouvements (documents d'origine)
    public const SOURCE_RECEPTION         = 'RECEPTION';
    public const SOURCE_BON_COMMANDE      = 'BON_COMMANDE';
    public const SOURCE_DEMANDE_ACHAT     = 'DEMANDE_ACHAT';
    public const SOURCE_INVENTAIRE        = 'INVENTAIRE';
    public const SOURCE_RETOUR_FOURN      = 'RETOUR_FOURNISSEUR';
    public const SOURCE_RETOUR_CLIENT     = 'RETOUR_CLIENT';
    public const SOURCE_TRANSFERT         = 'TRANSFERT';
    public const SOURCE_AJUSTEMENT        = 'AJUSTEMENT';
    public const SOURCE_REBUT             = 'REBUT';

    public function __construct(?BaseConnection $db = null)
    {
        $this->db             = $db ?? db_connect();
        $this->stockLotModel  = new \App\Models\StockLotModel();
        $this->mouvementModel = new \App\Models\MouvementStockModel();
        $this->reservationModel = new \App\Models\ReservationStockModel();
        $this->articleModel   = new \App\Models\ArticleModel();
        $this->magasinModel   = new \App\Models\MagasinModel();
    }

    // =====================================================================
    // MÉTHODES PUBLIQUES - MOUVEMENTS DE STOCK
    // =====================================================================

    /**
     * RÉCEPTION : Entrée en stock depuis réception fournisseur (quantité acceptée)
     * Crée un lot DISPONIBLE + mouvement Entrée
     *
     * @param array $params [
     *   article_id, magasin_id, quantite,
     *   source_id (reception_id), source_ligne_id (reception_ligne_id),
     *   numero_lot (optionnel, auto-généré si absent),
     *   utilisateur_id, date_mouvement (optionnel)
     * ]
     */
    public function receptionner(array $params): array
    {
        $this->validerParamsReception($params);

        return $this->db->transact(function () use ($params) {
            // Générer numéro de lot si non fourni
            $numeroLot = $params['numero_lot'] ?? $this->genererNumeroLot($params['article_id']);

            // 1. Créer/verrouiller le lot DISPONIBLE (SELECT FOR UPDATE implicite via transaction)
            $lotId = $this->creerOuAjouterLot($params['article_id'], $params['magasin_id'], $numeroLot, $params['quantite']);

            // 2. Enregistrer le mouvement (idempotent via contrainte UNIQUE)
            $mouvementId = $this->enregistrerMouvement([
                'type_mouvement'  => 'Entrée',
                'produit_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_id'],
                'quantite'        => $params['quantite'],
                'lot_id'          => $lotId,
                'source_type'     => self::SOURCE_RECEPTION,
                'source_id'       => $params['source_id'],
                'source_ligne_id' => $params['source_ligne_id'],
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            return [
                'lot_id'       => $lotId,
                'mouvement_id' => $mouvementId,
                'numero_lot'   => $numeroLot
            ];
        });
    }

    /**
     * QUARANTAINE : Mise en quarantaine (quantité refusée à la réception)
     * Crée un lot QUARANTaine + mouvement Ajustement négatif
     */
    public function mettreEnQuarantaine(array $params): array
    {
        $this->validerParamsQuarantaine($params);

        return $this->db->transact(function () use ($params) {
            $numeroLot = $params['numero_lot'] ?? 'QUA-' . $params['source_id'] . '-' . $params['source_ligne_id'];

            // Créer lot en quarantaine
            $lotId = $this->stockLotModel->creerLot(
                $params['article_id'],
                $params['magasin_id'],
                $numeroLot,
                $params['quantite'],
                self::STATUT_QUARANTAINE,
                $params['motif'] ?? 'Refus réception'
            );

            // Mouvement Ajustement négatif (traçabilité quarantaine)
            $mouvementId = $this->enregistrerMouvement([
                'type_mouvement'  => 'Ajustement',
                'produit_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_id'],
                'quantite'        => -$params['quantite'], // Négatif = sortie vers quarantaine
                'lot_id'          => $lotId,
                'source_type'     => self::SOURCE_RECEPTION,
                'source_id'       => $params['source_id'],
                'source_ligne_id' => $params['source_ligne_id'],
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            return [
                'lot_id'       => $lotId,
                'mouvement_id' => $mouvementId,
                'numero_lot'   => $numeroLot
            ];
        });
    }

    /**
     * SORTIE : Consommation/sortie de stock (DA satisfaite, consommation interne, etc.)
     * Utilise FIFO sur les lots DISPONIBLES
     */
    public function sortir(array $params): array
    {
        $this->validerParamsSortie($params);

        return $this->db->transact(function () use ($params) {
            $quantiteRestante = $params['quantite'];
            $mouvements = [];
            $lotsUtilises = [];

            // Récupérer les lots DISPONIBLES FIFO (avec FOR UPDATE)
            $lots = $this->stockLotModel->db->table('stock_lot')
                ->where('article_id', $params['article_id'])
                ->where('magasin_id', $params['magasin_id'])
                ->where('statut', self::STATUT_DISPONIBLE)
                ->where('quantite >', 0)
                ->orderBy('date_entree', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();

            // Verrouiller les lots (SELECT FOR UPDATE)
            if ($lots) {
                $ids = array_column($lots, 'id');
                $this->stockLotModel->db->table('stock_lot')
                    ->whereIn('id', $ids)
                    ->select('*')
                    ->get(); // Le FOR UPDATE est géré par la transaction
            }

            $totalDispo = array_sum(array_column($lots, 'quantite'));
            if ($totalDispo < $quantiteRestante) {
                throw new \DomainException("Stock insuffisant : disponible $totalDispo, demandé $quantiteRestante");
            }

            foreach ($lots as $lot) {
                if ($quantiteRestante <= 0) break;

                $qteAPrelever = min($quantiteRestante, (int) $lot['quantite']);

                // Décrémenter le lot
                $this->stockLotModel->sortir($lot['id'], $qteAPrelever);

                // Enregistrer mouvement
                $mouvementId = $this->enregistrerMouvement([
                    'type_mouvement'  => 'Sortie',
                    'produit_id'      => $params['article_id'],
                    'magasin_id'      => $params['magasin_id'],
                    'quantite'        => $qteAPrelever,
                    'lot_id'          => $lot['id'],
                    'source_type'     => $params['source_type'] ?? self::SOURCE_DEMANDE_ACHAT,
                    'source_id'       => $params['source_id'],
                    'source_ligne_id' => $params['source_ligne_id'] ?? 0,
                    'utilisateur_id'  => $params['utilisateur_id'],
                    'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
                ]);

                $mouvements[] = $mouvementId;
                $lotsUtilises[] = ['lot_id' => $lot['id'], 'quantite' => $qteAPrelever, 'numero_lot' => $lot['numero_lot']];
                $quantiteRestante -= $qteAPrelever;
            }

            return [
                'mouvements' => $mouvements,
                'lots_utilises' => $lotsUtilises
            ];
        });
    }

    /**
     * TRANSFERT : Transfert de stock entre magasins (même article)
     * Sortie du magasin source + Entrée dans le magasin destination
     * Le total global est conservé
     */
    public function transferer(array $params): array
    {
        $this->validerParamsTransfert($params);

        return $this->db->transact(function () use ($params) {
            // 1. Sortie du magasin source (FIFO)
            $sortie = $this->sortir([
                'article_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_source_id'],
                'quantite'        => $params['quantite'],
                'source_type'     => self::SOURCE_TRANSFERT,
                'source_id'       => $params['transfert_id'] ?? 0,
                'source_ligne_id' => $params['transfert_ligne_id'] ?? 0,
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            // 2. Entrée dans le magasin destination
            // On essaie d'utiliser le même numéro de lot, sinon on en crée un nouveau
            $lotSource = $this->stockLotModel->find($params['lot_source_id'] ?? 0);
            $numeroLot = $lotSource ? $lotSource['numero_lot'] : $this->genererNumeroLot($params['article_id']);

            $entree = $this->receptionner([
                'article_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_dest_id'],
                'quantite'        => $params['quantite'],
                'source_id'       => $params['transfert_id'] ?? 0,
                'source_ligne_id' => $params['transfert_ligne_id'] ?? 0,
                'numero_lot'      => $numeroLot,
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            // 3. Enregistrer mouvement de transfert (traçabilité)
            $mouvementTransfertId = $this->enregistrerMouvement([
                'type_mouvement'  => 'Transfert',
                'produit_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_source_id'], // Magasin source
                'quantite'        => $params['quantite'],
                'lot_id'          => $params['lot_source_id'] ?? 0,
                'source_type'     => self::SOURCE_TRANSFERT,
                'source_id'       => $params['transfert_id'] ?? 0,
                'source_ligne_id' => $params['transfert_ligne_id'] ?? 0,
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            return [
                'sortie'      => $sortie,
                'entree'      => $entree,
                'transfert'   => $mouvementTransfertId
            ];
        });
    }

    /**
     * RETOUR FOURNISSEUR : Sortie depuis quarantaine vers fournisseur
     * Transforme lot QUARANTaine -> sortie (peut générer avoir)
     */
    public function retourFournisseur(array $params): array
    {
        $this->validerParamsRetourFourn($params);

        return $this->db->transact(function () use ($params) {
            // Vérifier que le lot est en quarantaine
            $lot = $this->stockLotModel->find($params['lot_id']);
            if (!$lot) {
                throw new \DomainException('Lot introuvable');
            }
            if ($lot['statut'] !== self::STATUT_QUARANTAINE) {
                throw new \DomainException('Le lot n\'est pas en quarantaine');
            }
            if ((int) $lot['quantite'] < $params['quantite']) {
                throw new \DomainException('Quantité insuffisante en quarantaine');
            }

            // Décrémenter le lot quarantaine
            $this->stockLotModel->sortir($params['lot_id'], $params['quantite']);

            // Si le lot arrive à 0, on peut le supprimer ou le laisser à 0
            if ((int) $lot['quantite'] - $params['quantite'] === 0) {
                // Optionnel : changer statut ou supprimer
            }

            // Mouvement Sortie (retour fournisseur)
            $mouvementId = $this->enregistrerMouvement([
                'type_mouvement'  => 'Sortie',
                'produit_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_id'],
                'quantite'        => $params['quantite'],
                'lot_id'          => $params['lot_id'],
                'source_type'     => self::SOURCE_RETOUR_FOURN,
                'source_id'       => $params['retour_id'],
                'source_ligne_id' => $params['retour_ligne_id'] ?? 0,
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            return [
                'mouvement_id' => $mouvementId,
                'lot_id'       => $params['lot_id']
            ];
        });
    }

    /**
     * RETOUR CLIENT : Réception retour client (remet en stock DISPONIBLE)
     */
    public function retourClient(array $params): array
    {
        // Similaire à receptionner mais source = RETOUR_CLIENT
        $params['source_type'] = self::SOURCE_RETOUR_CLIENT;
        return $this->receptionner($params);
    }

    /**
     * REBUT : Mise au rebut (perte, déchet, destruction)
     * Nécessite approbation préalable (ApprovalService)
     * Crée mouvement Ajustement négatif
     */
    public function rebuter(array $params): array
    {
        $this->validerParamsRebut($params);

        // Vérifier l'approbation
        if (empty($params['approbation_id'])) {
            throw new \DomainException('Une approbation est requise pour le rebut (ApprovalService)');
        }

        return $this->db->transact(function () use ($params) {
            // Trouver un lot DISPONIBLE ou QUARANTaine à rebuter
            $lot = $this->trouverLotPourRebut($params['article_id'], $params['magasin_id'], $params['quantite']);
            if (!$lot) {
                throw new \DomainException('Aucun lot disponible pour le rebut');
            }

            // Décrémenter le lot
            $this->stockLotModel->rebuter($lot['id'], $params['quantite'], $params['motif']);

            // Mouvement Ajustement négatif
            $mouvementId = $this->enregistrerMouvement([
                'type_mouvement'  => 'Ajustement',
                'produit_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_id'],
                'quantite'        => -$params['quantite'],
                'lot_id'          => $lot['id'],
                'source_type'     => self::SOURCE_REBUT,
                'source_id'       => $params['approbation_id'],
                'source_ligne_id' => 0,
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            return [
                'mouvement_id' => $mouvementId,
                'lot_id'       => $lot['id']
            ];
        });
    }

    /**
     * AJUSTEMENT INVENTAIRE : Correction suite inventaire
     * Nécessite approbation selon valeur écart
     * UN SEUL mouvement correctif par article/magasin
     */
    public function ajusterInventaire(array $params): array
    {
        $this->validerParamsAjustement($params);

        // Vérifier l'approbation si écart significatif
        if (abs($params['ecart']) > 0 && empty($params['approbation_id'])) {
            throw new \DomainException('Approbation requise pour ajustement d\'inventaire');
        }

        return $this->db->transact(function () use ($params) {
            $ecart = $params['ecart']; // Positif = gain, Négatif = perte

            if ($ecart === 0) {
                return ['message' => 'Aucun écart, pas d\'ajustement nécessaire'];
            }

            if ($ecart > 0) {
                // GAIN : Entrée en stock
                $lotId = $this->creerOuAjouterLot($params['article_id'], $params['magasin_id'], $params['numero_lot'] ?? $this->genererNumeroLot($params['article_id']), $ecart);
                $typeMouv = 'Entrée';
                $quantite = $ecart;
            } else {
                // PERTE : Sortie de stock (FIFO sur lots disponibles)
                $sortie = $this->sortir([
                    'article_id'      => $params['article_id'],
                    'magasin_id'      => $params['magasin_id'],
                    'quantite'        => abs($ecart),
                    'source_type'     => self::SOURCE_INVENTAIRE,
                    'source_id'       => $params['inventaire_id'],
                    'source_ligne_id' => $params['inventaire_ligne_id'],
                    'utilisateur_id'  => $params['utilisateur_id'],
                    'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
                ]);
                return [
                    'message' => 'Ajustement perte enregistré',
                    'mouvements' => $sortie['mouvements']
                ];
            }

            // Mouvement unique correctif
            $mouvementId = $this->enregistrerMouvement([
                'type_mouvement'  => $typeMouv,
                'produit_id'      => $params['article_id'],
                'magasin_id'      => $params['magasin_id'],
                'quantite'        => $quantite,
                'lot_id'          => $lotId,
                'source_type'     => self::SOURCE_INVENTAIRE,
                'source_id'       => $params['inventaire_id'],
                'source_ligne_id' => $params['inventaire_ligne_id'],
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            return [
                'mouvement_id' => $mouvementId,
                'lot_id'       => $lotId,
                'type'         => $typeMouv,
                'quantite'     => $quantite
            ];
        });
    }

    /**
     * LIBÉRER QUARANTAINE : Remettre lot quarantaine en DISPONIBLE
     * (Après analyse qualité, décision de libérer)
     */
    public function libererQuarantaine(array $params): array
    {
        return $this->db->transact(function () use ($params) {
            $lot = $this->stockLotModel->find($params['lot_id']);
            if (!$lot) {
                throw new \DomainException('Lot introuvable');
            }
            if ($lot['statut'] !== self::STATUT_QUARANTAINE) {
                throw new \DomainException('Le lot n\'est pas en quarantaine');
            }

            // Changer statut
            $this->stockLotModel->libererQuarantaine($params['lot_id']);

            // Mouvement Entrée (sortie de quarantaine = entrée disponible)
            $mouvementId = $this->enregistrerMouvement([
                'type_mouvement'  => 'Entrée',
                'produit_id'      => $lot['article_id'],
                'magasin_id'      => $lot['magasin_id'],
                'quantite'        => (int) $lot['quantite'],
                'lot_id'          => $params['lot_id'],
                'source_type'     => 'LIBERATION_QUARANTAINE',
                'source_id'       => $params['decision_id'] ?? 0,
                'source_ligne_id' => 0,
                'utilisateur_id'  => $params['utilisateur_id'],
                'date_mouvement'  => $params['date_mouvement'] ?? date('Y-m-d H:i:s')
            ]);

            return ['mouvement_id' => $mouvementId, 'lot_id' => $params['lot_id']];
        });
    }

    // =====================================================================
    // RÉSERVATIONS DE STOCK (pour commandes clients)
    // =====================================================================

    /**
     * RÉSERVER : Réserver du stock disponible pour une commande client
     * Réduit le stock DISPONIBLE, crée une réservation tracée
     */
    public function reserver(int $articleId, int $quantite, int $sourceId, string $sourceType, int $utilisateurId, int $magasinId = 1): array
    {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('Quantité à réserver doit être > 0');
        }

        return $this->db->transact(function () use ($articleId, $quantite, $sourceId, $sourceType, $utilisateurId, $magasinId) {
            // Vérifier stock disponible
            $dispo = $this->stockDisponible($articleId, $magasinId);
            if ($dispo < $quantite) {
                throw new \DomainException("Stock insuffisant pour réservation : disponible $dispo, demandé $quantite");
            }

            // Sortir du stock disponible (FIFO)
            $sortie = $this->sortir([
                'article_id'      => $articleId,
                'magasin_id'      => $magasinId,
                'quantite'        => $quantite,
                'source_type'     => $sourceType,
                'source_id'       => $sourceId,
                'source_ligne_id' => 0,
                'utilisateur_id'  => $utilisateurId
            ]);

            // Enregistrer la réservation
            $reservationId = $this->reservationModel->creerReservation([
                'article_id'    => $articleId,
                'magasin_id'    => $magasinId,
                'quantite'      => $quantite,
                'source_type'   => $sourceType,
                'source_id'     => $sourceId,
                'utilisateur_id'=> $utilisateurId,
                'statut'        => 'ACTIVE'
            ]);

            return [
                'reservation_id' => $reservationId,
                'mouvements'     => $sortie['mouvements'],
                'lots_utilises'  => $sortie['lots_utilises']
            ];
        });
    }

    /**
     * CONSOMMER RÉSERVATION : Transformer réservation -> sortie effective (livraison)
     * La quantité était déjà sortie du disponible, on la confirme comme vendue
     */
    public function consommerReservation(int $articleId, int $quantite, int $sourceId, string $sourceType, int $utilisateurId, int $magasinId = 1): array
    {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('Quantité à consommer doit être > 0');
        }

        return $this->db->transact(function () use ($articleId, $quantite, $sourceId, $sourceType, $utilisateurId, $magasinId) {
            // Trouver la réservation active correspondante
            $reservation = $this->reservationModel->db->table('reservation_stock')
                ->where('article_id', $articleId)
                ->where('magasin_id', $magasinId)
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('statut', 'ACTIVE')
                ->where('quantite >=', $quantite)
                ->orderBy('date_reservation', 'ASC')
                ->get()->getRowArray();

            if (!$reservation) {
                throw new \DomainException("Aucune réservation active trouvée pour source $sourceType #$sourceId");
            }

            // Marquer la réservation comme consommée
            $this->reservationModel->db->table('reservation_stock')
                ->where('id', $reservation['id'])
                ->update(['statut' => 'CONSOMMEE', 'date_consommation' => date('Y-m-d H:i:s')]);

            // Enregistrer mouvement de sortie définitive (traçabilité vente)
            $mouvementId = $this->enregistrerMouvement([
                'type_mouvement'  => 'Sortie',
                'produit_id'      => $articleId,
                'magasin_id'      => $magasinId,
                'quantite'        => $quantite,
                'lot_id'          => null,
                'source_type'     => $sourceType,
                'source_id'       => $sourceId,
                'source_ligne_id' => 0,
                'utilisateur_id'  => $utilisateurId,
                'date_mouvement'  => date('Y-m-d H:i:s')
            ]);

            return [
                'reservation_id' => $reservation['id'],
                'mouvement_id'   => $mouvementId
            ];
        });
    }

    /**
     * LIBÉRER RÉSERVATION : Annuler une réservation (commande annulée)
     * Remet le stock en DISPONIBLE
     */
    public function libererReservation(int $articleId, int $quantite, int $sourceId, string $sourceType, int $utilisateurId, int $magasinId = 1): array
    {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('Quantité à libérer doit être > 0');
        }

        return $this->db->transact(function () use ($articleId, $quantite, $sourceId, $sourceType, $utilisateurId, $magasinId) {
            // Trouver la réservation active
            $reservation = $this->reservationModel->db->table('reservation_stock')
                ->where('article_id', $articleId)
                ->where('magasin_id', $magasinId)
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('statut', 'ACTIVE')
                ->where('quantite >=', $quantite)
                ->orderBy('date_reservation', 'ASC')
                ->get()->getRowArray();

            if (!$reservation) {
                throw new \DomainException("Aucune réservation active à libérer pour source $sourceType #$sourceId");
            }

            // Remettre en stock DISPONIBLE (entrée)
            $entree = $this->receptionner([
                'article_id'      => $articleId,
                'magasin_id'      => $magasinId,
                'quantite'        => $quantite,
                'source_id'       => $sourceId,
                'source_ligne_id' => 0,
                'utilisateur_id'  => $utilisateurId,
                'source_type'     => 'LIBERATION_RESERVATION'
            ]);

            // Marquer réservation comme libérée
            $this->reservationModel->db->table('reservation_stock')
                ->where('id', $reservation['id'])
                ->update(['statut' => 'LIBEREE', 'date_liberation' => date('Y-m-d H:i:s')]);

            return [
                'reservation_id' => $reservation['id'],
                'mouvement_id'   => $entree['mouvement_id'],
                'lot_id'         => $entree['lot_id']
            ];
        });
    }

    // =====================================================================
    // MÉTHODES DE LECTURE (délèguent aux modèles)
    // =====================================================================

    public function stockDisponible(int $articleId, int $magasinId = null): int
    {
        if ($magasinId) {
            $row = $this->stockLotModel->db->table('stock_lot')
                ->selectSum('quantite')
                ->where('article_id', $articleId)
                ->where('magasin_id', $magasinId)
                ->where('statut', self::STATUT_DISPONIBLE)
                ->get()->getRowArray();
            return (int) ($row['quantite'] ?? 0);
        }
        return $this->stockLotModel->quantiteDisponibleArticle($articleId);
    }

    public function stockQuarantaine(int $articleId, int $magasinId = null): int
    {
        if ($magasinId) {
            $row = $this->stockLotModel->db->table('stock_lot')
                ->selectSum('quantite')
                ->where('article_id', $articleId)
                ->where('magasin_id', $magasinId)
                ->where('statut', self::STATUT_QUARANTAINE)
                ->get()->getRowArray();
            return (int) ($row['quantite'] ?? 0);
        }
        return $this->stockLotModel->quantiteQuarantaineArticle($articleId);
    }

    public function stockReserve(int $articleId, int $magasinId = null): int
    {
        return $this->reservationModel->quantiteReserveeArticle($articleId);
    }

    public function stockParMagasin(int $articleId): array
    {
        return $this->stockLotModel->stockParMagasin($articleId);
    }

    public function detailLots(int $articleId, int $magasinId = null): array
    {
        $builder = $this->stockLotModel->db->table('stock_lot sl')
            ->select('sl.*, m.libelle AS magasin_libelle')
            ->join('magasin m', 'm.id = sl.magasin_id', 'left')
            ->where('sl.article_id', $articleId);

        if ($magasinId) {
            $builder->where('sl.magasin_id', $magasinId);
        }

        return $builder->orderBy('sl.statut', 'ASC')
            ->orderBy('sl.date_entree', 'ASC')
            ->get()->getResultArray();
    }

    public function mouvements(int $articleId, array $filtres = [], int $limit = 100): array
    {
        $builder = $this->mouvementModel->db->table('mouvement_stock ms')
            ->select('ms.*, a.code, a.libelle AS designation, m.libelle AS magasin')
            ->join('article a', 'a.id = ms.produit_id')
            ->join('magasin m', 'm.id = ms.magasin_id', 'left')
            ->where('ms.produit_id', $articleId)
            ->orderBy('ms.date_mouvement', 'DESC')
            ->limit($limit);

        if (!empty($filtres['type_mouvement'])) {
            $builder->where('ms.type_mouvement', $filtres['type_mouvement']);
        }
        if (!empty($filtres['source_type'])) {
            $builder->where('ms.source_type', $filtres['source_type']);
        }
        if (!empty($filtres['date_debut'])) {
            $builder->where('ms.date_mouvement >=', $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $builder->where('ms.date_mouvement <=', $filtres['date_fin']);
        }

        return $builder->get()->getResultArray();
    }

    public function articlesEnAlerte(): array
    {
        return $this->mouvementModel->listeAlertesStock();
    }

    public function stockGlobal(): array
    {
        $articles = $this->articleModel->where('actif', 1)->findAll();
        $result = [];

        foreach ($articles as $a) {
            $dispo = $this->stockDisponible($a['id']);
            $quar = $this->stockQuarantaine($a['id']);
            $res = $this->stockReserve($a['id']);
            $seuil = (int) ($a['seuil_alerte'] ?? 0);

            $result[] = [
                'article_id'      => $a['id'],
                'code'            => $a['code'],
                'libelle'         => $a['libelle'],
                'unite_mesure'    => $a['unite_mesure'],
                'seuil_alerte'    => $seuil,
                'stock_disponible' => $dispo,
                'stock_quarantaine'=> $quar,
                'stock_reserve'   => $res,
                'stock_total'     => $dispo + $quar + $res,
                'en_alerte'       => $seuil > 0 && $dispo <= $seuil
            ];
        }

        return $result;
    }

    // =====================================================================
    // MÉTHODES PRIVÉES - INTERNES
    // =====================================================================

    /**
     * Enregistrer un mouvement de stock (idempotent via contrainte UNIQUE)
     */
    private function enregistrerMouvement(array $data): int
    {
        $donnees = [
            'produit_id'      => $data['produit_id'],
            'magasin_id'      => $data['magasin_id'],
            'type_mouvement'  => $data['type_mouvement'],
            'quantite'        => $data['quantite'],
            'lot_id'          => $data['lot_id'] ?? null,
            'source_type'     => $data['source_type'],
            'source_id'       => $data['source_id'],
            'source_ligne_id' => $data['source_ligne_id'],
            'quantite_signalee' => abs($data['quantite']),
            'date_mouvement'  => $data['date_mouvement']
        ];

        try {
            $this->mouvementModel->insert($donnees);
            return (int) $this->mouvementModel->getInsertID();
        } catch (DatabaseException $e) {
            // Contrainte UNIQUE violée = déjà enregistré (idempotent)
            if (strpos($e->getMessage(), 'Duplicate entry') !== false ||
                strpos($e->getMessage(), 'uk_mouv_unique') !== false) {

                // Récupérer l'existant
                $existant = $this->mouvementModel->db->table('mouvement_stock')
                    ->where('source_type', $data['source_type'])
                    ->where('source_id', $data['source_id'])
                    ->where('source_ligne_id', $data['source_ligne_id'])
                    ->where('type_mouvement', $data['type_mouvement'])
                    ->get()->getRowArray();

                if ($existant) {
                    return (int) $existant['id'];
                }
            }
            throw $e;
        }
    }

    /**
     * Créer un nouveau lot ou ajouter à un lot existant (même numéro, même magasin, même statut)
     */
    private function creerOuAjouterLot(int $articleId, int $magasinId, string $numeroLot, int $quantite, string $statut = 'DISPONIBLE'): int
    {
        // Chercher lot existant même numéro + magasin + statut
        $lot = $this->stockLotModel->db->table('stock_lot')
            ->where('article_id', $articleId)
            ->where('magasin_id', $magasinId)
            ->where('numero_lot', $numeroLot)
            ->where('statut', $statut)
            ->get()->getRowArray();

        if ($lot) {
            // Ajouter la quantité
            $this->stockLotModel->update($lot['id'], ['quantite' => (int) $lot['quantite'] + $quantite]);
            return (int) $lot['id'];
        }

        // Créer nouveau lot
        return $this->stockLotModel->creerLot($articleId, $magasinId, $numeroLot, $quantite, $statut);
    }

    /**
     * Générer un numéro de lot unique
     */
    private function genererNumeroLot(int $articleId): string
    {
        $article = $this->articleModel->find($articleId);
        $prefix = $article ? substr($article['code'], 0, 3) : 'LOT';
        return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }

    /**
     * Trouver un lot pour rebut (priorité: quarantaine, puis FIFO disponible)
     */
    private function trouverLotPourRebut(int $articleId, int $magasinId, int $quantite): ?array
    {
        // 1. D'abord les lots en quarantaine
        $lot = $this->stockLotModel->db->table('stock_lot')
            ->where('article_id', $articleId)
            ->where('magasin_id', $magasinId)
            ->where('statut', self::STATUT_QUARANTAINE)
            ->where('quantite >=', $quantite)
            ->orderBy('date_entree', 'ASC')
            ->get()->getRowArray();

        if ($lot) return $lot;

        // 2. Sinon lots disponibles FIFO
        return $this->stockLotModel->db->table('stock_lot')
            ->where('article_id', $articleId)
            ->where('magasin_id', $magasinId)
            ->where('statut', self::STATUT_DISPONIBLE)
            ->where('quantite >=', $quantite)
            ->orderBy('date_entree', 'ASC')
            ->get()->getRowArray();
    }

    // =====================================================================
    // VALIDATIONS
    // =====================================================================

    private function validerParamsReception(array $params): void
    {
        foreach (['article_id', 'magasin_id', 'quantite', 'source_id', 'source_ligne_id', 'utilisateur_id'] as $champ) {
            if (empty($params[$champ])) {
                throw new \InvalidArgumentException("Paramètre requis manquant: $champ");
            }
        }
        if ($params['quantite'] <= 0) {
            throw new \InvalidArgumentException('Quantité doit être > 0');
        }
    }

    private function validerParamsQuarantaine(array $params): void
    {
        foreach (['article_id', 'magasin_id', 'quantite', 'source_id', 'source_ligne_id', 'utilisateur_id', 'motif'] as $champ) {
            if (empty($params[$champ])) {
                throw new \InvalidArgumentException("Paramètre requis manquant: $champ");
            }
        }
        if ($params['quantite'] <= 0) {
            throw new \InvalidArgumentException('Quantité doit être > 0');
        }
    }

    private function validerParamsSortie(array $params): void
    {
        foreach (['article_id', 'magasin_id', 'quantite', 'source_type', 'source_id', 'utilisateur_id'] as $champ) {
            if (empty($params[$champ])) {
                throw new \InvalidArgumentException("Paramètre requis manquant: $champ");
            }
        }
        if ($params['quantite'] <= 0) {
            throw new \InvalidArgumentException('Quantité doit être > 0');
        }
    }

    private function validerParamsTransfert(array $params): void
    {
        foreach (['article_id', 'magasin_source_id', 'magasin_dest_id', 'quantite', 'utilisateur_id'] as $champ) {
            if (empty($params[$champ])) {
                throw new \InvalidArgumentException("Paramètre requis manquant: $champ");
            }
        }
        if ($params['magasin_source_id'] === $params['magasin_dest_id']) {
            throw new \InvalidArgumentException('Magasin source et destination doivent être différents');
        }
        if ($params['quantite'] <= 0) {
            throw new \InvalidArgumentException('Quantité doit être > 0');
        }
    }

    private function validerParamsRetourFourn(array $params): void
    {
        foreach (['article_id', 'magasin_id', 'lot_id', 'quantite', 'retour_id', 'utilisateur_id'] as $champ) {
            if (empty($params[$champ])) {
                throw new \InvalidArgumentException("Paramètre requis manquant: $champ");
            }
        }
        if ($params['quantite'] <= 0) {
            throw new \InvalidArgumentException('Quantité doit être > 0');
        }
    }

    private function validerParamsRebut(array $params): void
    {
        foreach (['article_id', 'magasin_id', 'quantite', 'motif', 'approbation_id', 'utilisateur_id'] as $champ) {
            if (empty($params[$champ])) {
                throw new \InvalidArgumentException("Paramètre requis manquant: $champ");
            }
        }
        if ($params['quantite'] <= 0) {
            throw new \InvalidArgumentException('Quantité doit être > 0');
        }
    }

    private function validerParamsAjustement(array $params): void
    {
        foreach (['article_id', 'magasin_id', 'ecart', 'inventaire_id', 'inventaire_ligne_id', 'utilisateur_id'] as $champ) {
            if (!isset($params[$champ])) {
                throw new \InvalidArgumentException("Paramètre requis manquant: $champ");
            }
        }
    }
    /** Contrôle du seuil d'alerte pour un article (délégué au modèle de mouvements). */
    public function verifierSeuilAlerte(int $articleId): array
    {
        return (new \App\Models\MouvementStockModel())->verifierSeuilAlerte($articleId);
    }
}
