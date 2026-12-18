<?php namespace App\Models;

use CodeIgniter\Model;

class ReservationStockModel extends Model
{
    protected $table            = 'reservation_stock';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'stock_lot_id',
        'demande_achat_ligne_id',
        'quantite_reservee',
        'date_reservation',
        'date_expiration_reservation',
        'utilisateur_id',
        'statut'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Créer une réservation sur un lot DISPONIBLE
     * Doit être appelé dans une transaction avec StockLotModel::reserver()
     */
    public function creerReservation(int $stockLotId, int $quantite, int $utilisateurId, int $demandeAchatLigneId = null, string $dateExpiration = null): int
    {
        $lotModel = new \App\Models\StockLotModel();
        $lot = $lotModel->find($stockLotId);

        if (!$lot) {
            throw new \DomainException('Lot introuvable');
        }
        if ($lot['statut'] !== 'DISPONIBLE') {
            throw new \DomainException('Seuls les lots DISPONIBLES peuvent être réservés');
        }
        if ((int) $lot['quantite'] < $quantite) {
            throw new \DomainException('Quantité insuffisante dans le lot (disponible: ' . $lot['quantite'] . ')');
        }

        // Décrémenter le lot
        $lotModel->reserver($stockLotId, $quantite);

        // Créer la réservation
        $this->insert([
            'stock_lot_id'              => $stockLotId,
            'demande_achat_ligne_id'    => $demandeAchatLigneId,
            'quantite_reservee'         => $quantite,
            'date_reservation'          => date('Y-m-d H:i:s'),
            'date_expiration_reservation' => $dateExpiration,
            'utilisateur_id'            => $utilisateurId,
            'statut'                    => 'ACTIVE'
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * Libérer une réservation (remet la quantité dans le lot)
     */
    public function liberer(int $reservationId): bool
    {
        $reservation = $this->find($reservationId);
        if (!$reservation) {
            throw new \DomainException('Réservation introuvable');
        }
        if ($reservation['statut'] !== 'ACTIVE') {
            throw new \DomainException('Seules les réservations ACTIVE peuvent être libérées');
        }

        $lotModel = new \App\Models\StockLotModel();
        $lotModel->libererReservation($reservation['stock_lot_id'], $reservation['quantite_reservee']);

        return $this->update($reservationId, ['statut' => 'LIBEREE']);
    }

    /**
     * Consommer une réservation (sortie effective du stock)
     * Appelé lors de la livraison/consommation
     */
    public function consommer(int $reservationId): bool
    {
        $reservation = $this->find($reservationId);
        if (!$reservation) {
            throw new \DomainException('Réservation introuvable');
        }
        if ($reservation['statut'] !== 'ACTIVE') {
            throw new \DomainException('Seules les réservations ACTIVE peuvent être consommées');
        }

        $lotModel = new \App\Models\StockLotModel();
        $lotModel->sortir($reservation['stock_lot_id'], $reservation['quantite_reservee']);

        return $this->update($reservationId, ['statut' => 'CONSOMMEE']);
    }

    /**
     * Expirer les réservations périmées (cron/tâche planifiée)
     */
    public function expirerReservationsPerimees(): int
    {
        $expirees = $this->db->table('reservation_stock')
            ->where('statut', 'ACTIVE')
            ->where('date_expiration_reservation IS NOT NULL')
            ->where('date_expiration_reservation <', date('Y-m-d'))
            ->get()->getResultArray();

        $count = 0;
        foreach ($expirees as $r) {
            try {
                $this->liberer($r['id']);
                $count++;
            } catch (\Throwable $e) {
                log_message('error', 'Erreur expiration réservation ' . $r['id'] . ': ' . $e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Réservations actives pour un article
     */
    public function activesParArticle(int $articleId): array
    {
        return $this->db->table('reservation_stock rs')
            ->select('rs.*, sl.numero_lot, sl.magasin_id, m.libelle AS magasin_libelle')
            ->join('stock_lot sl', 'sl.id = rs.stock_lot_id')
            ->join('magasin m', 'm.id = sl.magasin_id', 'left')
            ->where('sl.article_id', $articleId)
            ->where('rs.statut', 'ACTIVE')
            ->where('(rs.date_expiration_reservation IS NULL OR rs.date_expiration_reservation >= CURDATE())', null, false)
            ->orderBy('rs.date_reservation')
            ->findAll();
    }

    /**
     * Quantité totale réservée active pour un article
     */
    public function quantiteReserveeArticle(int $articleId): int
    {
        $row = $this->db->table('reservation_stock rs')
            ->selectSum('rs.quantite_reservee')
            ->join('stock_lot sl', 'sl.id = rs.stock_lot_id')
            ->where('sl.article_id', $articleId)
            ->where('rs.statut', 'ACTIVE')
            ->where('(rs.date_expiration_reservation IS NULL OR rs.date_expiration_reservation >= CURDATE())', null, false)
            ->get()->getRowArray();

        return (int) ($row['quantite_reservee'] ?? 0);
    }
}