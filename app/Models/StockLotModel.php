<?php namespace App\Models;

use CodeIgniter\Model;

class StockLotModel extends Model
{
    protected $table            = 'stock_lot';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'article_id',
        'magasin_id',
        'numero_lot',
        'statut',
        'quantite',
        'date_entree',
        'dateSortie_prevue',
        'dateExpiration',
        'motif_quarantaine'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Créer un nouveau lot en stock (réception)
     */
    public function creerLot(int $articleId, int $magasinId, string $numeroLot, int $quantite, string $statut = 'DISPONIBLE', string $motifQuarantaine = null): int
    {
        $this->insert([
            'article_id'       => $articleId,
            'magasin_id'       => $magasinId,
            'numero_lot'       => $numeroLot,
            'statut'           => $statut,
            'quantite'         => $quantite,
            'date_entree'       => date('Y-m-d'),
            'motif_quarantaine' => $motifQuarantaine
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * Réserver une quantité sur un lot DISPONIBLE
     */
    public function reserver(int $lotId, int $quantite): bool
    {
        $lot = $this->find($lotId);
        if (!$lot) {
            throw new \DomainException('Lot introuvable');
        }
        if ($lot['statut'] !== 'DISPONIBLE') {
            throw new \DomainException('Seuls les lots DISPONIBLES peuvent être réservés');
        }
        if ((int) $lot['quantite'] < $quantite) {
            throw new \DomainException('Quantité insuffisante dans le lot (disponible: ' . $lot['quantite'] . ')');
        }

        return $this->update($lotId, ['quantite' => (int) $lot['quantite'] - $quantite]);
    }

    /**
     * Libérer une réservation (remet la quantité dans le lot)
     */
    public function libererReservation(int $lotId, int $quantite): bool
    {
        $lot = $this->find($lotId);
        if (!$lot) {
            throw new \DomainException('Lot introuvable');
        }

        return $this->update($lotId, ['quantite' => (int) $lot['quantite'] + $quantite]);
    }

    /**
     * Sortir du stock (consommer une réservation ou sortie directe)
     */
    public function sortir(int $lotId, int $quantite): bool
    {
        $lot = $this->find($lotId);
        if (!$lot) {
            throw new \DomainException('Lot introuvable');
        }
        if ((int) $lot['quantite'] < $quantite) {
            throw new \DomainException('Quantité insuffisante dans le lot');
        }

        return $this->update($lotId, ['quantite' => (int) $lot['quantite'] - $quantite]);
    }

    /**
     * Transférer une quantité vers un autre lot/magasin
     */
    public function transferer(int $lotSourceId, int $lotDestId, int $quantite): bool
    {
        $this->db->transBegin();
        try {
            $lotSource = $this->find($lotSourceId);
            $lotDest = $this->find($lotDestId);

            if (!$lotSource || !$lotDest) {
                throw new \DomainException('Lot source ou destination introuvable');
            }
            if ($lotSource['article_id'] !== $lotDest['article_id']) {
                throw new \DomainException('Les lots doivent concerner le même article');
            }
            if ((int) $lotSource['quantite'] < $quantite) {
                throw new \DomainException('Quantité insuffisante dans le lot source');
            }

            // Décrémenter source
            $this->update($lotSourceId, ['quantite' => (int) $lotSource['quantite'] - $quantite]);

            // Incrémenter destination
            $this->update($lotDestId, ['quantite' => (int) $lotDest['quantite'] + $quantite]);

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Mettre en quarantaine
     */
    public function mettreEnQuarantaine(int $lotId, string $motif): bool
    {
        $lot = $this->find($lotId);
        if (!$lot) {
            throw new \DomainException('Lot introuvable');
        }
        if ($lot['statut'] === 'QUARANTaine') {
            return true; // Déjà en quarantaine
        }

        return $this->update($lotId, [
            'statut' => 'QUARANTaine',
            'motif_quarantaine' => $motif
        ]);
    }

    /**
     * Libérer de la quarantaine (retourne DISPONIBLE)
     */
    public function libererQuarantaine(int $lotId): bool
    {
        $lot = $this->find($lotId);
        if (!$lot) {
            throw new \DomainException('Lot introuvable');
        }
        if ($lot['statut'] !== 'QUARANTaine') {
            return true; // Pas en quarantaine
        }

        return $this->update($lotId, [
            'statut' => 'DISPONIBLE',
            'motif_quarantaine' => null
        ]);
    }

    /**
     * Rebuter (sortir définitivement avec motif)
     */
    public function rebuter(int $lotId, int $quantite, string $motif): bool
    {
        $lot = $this->find($lotId);
        if (!$lot) {
            throw new \DomainException('Lot introuvable');
        }
        if ((int) $lot['quantite'] < $quantite) {
            throw new \DomainException('Quantité insuffisante pour le rebut');
        }

        return $this->update($lotId, ['quantite' => (int) $lot['quantite'] - $quantite]);
    }

    /**
     * Lister les lots DISPONIBLES pour un article (FIFO par date d'entrée)
     */
    public function lotsDisponiblesFIFO(int $articleId): array
    {
        return $this->where('article_id', $articleId)
            ->where('statut', 'DISPONIBLE')
            ->where('quantite >', 0)
            ->orderBy('date_entree', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Quantité totale disponible pour un article (somme lots DISPONIBLES)
     */
    public function quantiteDisponibleArticle(int $articleId): int
    {
        $row = $this->db->table('stock_lot')
            ->selectSum('quantite')
            ->where('article_id', $articleId)
            ->where('statut', 'DISPONIBLE')
            ->get()->getRowArray();

        return (int) ($row['quantite'] ?? 0);
    }

    /**
     * Quantité totale en quarantaine pour un article
     */
    public function quantiteQuarantaineArticle(int $articleId): int
    {
        $row = $this->db->table('stock_lot')
            ->selectSum('quantite')
            ->where('article_id', $articleId)
            ->where('statut', 'QUARANTaine')
            ->get()->getRowArray();

        return (int) ($row['quantite'] ?? 0);
    }
    /**
     * Quantité disponible par magasin pour un article.
     */
    public function stockParMagasin(int $articleId): array
    {
        return $this->db->table('stock_lot sl')
            ->select('m.id AS magasin_id, m.libelle AS magasin, SUM(sl.quantite) AS quantite')
            ->join('magasin m', 'm.id = sl.magasin_id', 'left')
            ->where('sl.article_id', $articleId)
            ->where('sl.statut', 'DISPONIBLE')
            ->groupBy('m.id, m.libelle')
            ->get()->getResultArray();
    }
}
