<?php namespace App\Controllers;

use App\Controllers\BaseController;

class StockController extends BaseController
{
    protected $stockService;
    protected $userId;
    protected $userRole;

    protected function init()
    {
        $this->stockService = new \App\Services\StockService();
        $this->userId = (session()->get('user')['id'] ?? null);
        $this->userRole = (session()->get('user')['role'] ?? null) ?? 'employee';
    }

    /**
     * Vue d'ensemble du stock (tous articles)
     */
    public function index()
    {
        $this->init();

        $stockGlobal = $this->stockService->stockGlobal();

        $data = [
            'titre'        => 'État des stocks',
            'active'       => 'stock',
            'stockGlobal'  => $stockGlobal,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('stock/index', $data);
    }

    /**
     * Détail stock pour un article (par magasin + lots)
     */
    public function article($articleId)
    {
        $this->init();

        $article = $this->stockService->articleModel->find($articleId);
        if (!$article) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Article introuvable');
        }

        $magasins = $this->stockService->stockParMagasin($articleId);
        $lots = $this->stockService->detailLots($articleId);
        $mouvements = $this->stockService->mouvements($articleId, [], 50);
        $alertes = $this->stockService->verifierSeuilAlerte($articleId);

        $data = [
            'titre'         => 'Stock - ' . $article['libelle'],
            'active'        => 'stock',
            'article'       => $article,
            'magasins'      => $magasins,
            'lots'          => $lots,
            'mouvements'    => $mouvements,
            'alertes'       => $alertes,
            'currentUser'   => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('stock/article', $data);
    }

    /**
     * Mouvements filtrés pour un article
     */
    public function mouvements($articleId)
    {
        $this->init();

        $article = $this->stockService->articleModel->find($articleId);
        if (!$article) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Article introuvable');
        }

        $filtres = [
            'type_mouvement' => $this->request->getGet('type_mouvement'),
            'source_type'    => $this->request->getGet('source_type'),
            'date_debut'     => $this->request->getGet('date_debut'),
            'date_fin'       => $this->request->getGet('date_fin')
        ];

        $mouvements = $this->stockService->mouvements($articleId, $filtres, 200);

        // Types pour filtres
        $typesMouvement = ['Entrée', 'Sortie', 'Ajustement', 'Transfert'];
        $sources = [
            'RECEPTION', 'BON_COMMANDE', 'DEMANDE_ACHAT', 'INVENTAIRE',
            'RETOUR_FOURNISSEUR', 'RETOUR_CLIENT', 'TRANSFERT', 'AJUSTEMENT', 'REBUT'
        ];

        $data = [
            'titre'          => 'Mouvements - ' . $article['libelle'],
            'active'         => 'stock',
            'article'        => $article,
            'mouvements'     => $mouvements,
            'filtres'        => $filtres,
            'typesMouvement' => $typesMouvement,
            'sources'        => $sources,
            'currentUser'    => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('stock/mouvements', $data);
    }

    /**
     * Alertes stock sous seuil
     */
    public function alertes()
    {
        $this->init();

        $alertes = $this->stockService->articlesEnAlerte();

        $data = [
            'titre'        => 'Alertes stock (sous seuil)',
            'active'       => 'stock',
            'alertes'      => $alertes,
            'currentUser'  => ['id' => $this->userId, 'role' => $this->userRole]
        ];

        return $this->vue('stock/alertes', $data);
    }
}