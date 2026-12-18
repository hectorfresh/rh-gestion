<?php namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ArticleModel;
use App\Models\MagasinModel;

class ArticleController extends BaseController
{
    protected $model;
    protected $magasinModel;
    protected $userId;

    protected function init()
    {
        $this->model = new ArticleModel();
        $this->magasinModel = new MagasinModel();
        $this->userId = (session()->get('user')['id'] ?? null);
    }

    public function index()
    {
        $this->init();

        $articles = $this->model->where('actif', 1)
            ->orderBy('code')
            ->findAll();

        $data = [
            'titre'       => 'Gestion des articles',
            'active'      => 'articles',
            'articles'    => $articles,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('article/index', $data);
    }

    public function create()
    {
        $this->init();

        $magasins = $this->magasinModel->where('actif', 1)->orderBy('libelle')->findAll();

        $data = [
            'titre'       => 'Nouvel article',
            'active'      => 'articles',
            'magasins'    => $magasins,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('article/create', $data);
    }

    public function store()
    {
        $this->init();

        $rules = [
            'code'        => 'required|alpha_numeric|max_length[50]|is_unique[article.code]',
            'libelle'     => 'required|max_length[100]',
            'type_matiere'=> 'in_list[matiere_premiere,consommable,produit_fini]',
            'unite_mesure'=> 'required|max_length[20]',
            'seuil_alerte'=> 'integer|greater_than_equal_to[0]',
            'prix_reference'=> 'decimal|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $data = [
            'code'        => $this->request->getVar('code'),
            'libelle'     => $this->request->getVar('libelle'),
            'type'        => $this->request->getVar('type_matiere'),
            'unite_mesure'=> $this->request->getVar('unite_mesure'),
            'seuil_mini'  => (int) $this->request->getVar('seuil_alerte'),
            'prix_reference'=> (float) $this->request->getVar('prix_reference'),
            'actif'       => $this->request->getVar('actif') ? 1 : 0,
            'created_at'  => date('Y-m-d H:i:s')
        ];

        $this->model->insert($data);

        return $this->respond([
            'status' => 'success',
            'message' => 'Article créé avec succès.',
            'article_code' => $data['code']
        ], 201);
    }

    public function edit($code)
    {
        $this->init();

        $article = $this->model->where('code', $code)->first() ?? $this->model->find((int) $code);
        if (!$article) {
            return $this->respond(['status' => 'error', 'message' => 'Article introuvable.'], 404);
        }

        $magasins = $this->magasinModel->where('actif', 1)->orderBy('libelle')->findAll();

        $data = [
            'titre'       => 'Modifier article',
            'active'      => 'articles',
            'article'     => $article,
            'magasins'    => $magasins,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('article/edit', $data);
    }

    public function update($code)
    {
        $this->init();

        $rules = [
            'libelle'     => 'required|max_length[100]',
            'type_matiere'=> 'in_list[matiere_premiere,consommable,produit_fini]',
            'unite_mesure'=> 'required|max_length[20]',
            'seuil_alerte'=> 'integer|greater_than_equal_to[0]',
            'prix_reference'=> 'decimal|greater_than_equal_to[0]',
            'actif'       => 'integer|in_list[0,1]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => 'error',
                'message' => $this->validator->getErrors()
            ], 422);
        }

        $data = [
            'libelle'     => $this->request->getVar('libelle'),
            'type'        => $this->request->getVar('type_matiere'),
            'unite_mesure'=> $this->request->getVar('unite_mesure'),
            'seuil_mini'  => (int) $this->request->getVar('seuil_alerte'),
            'prix_reference'=> (float) $this->request->getVar('prix_reference'),
            'actif'       => (int) $this->request->getVar('actif'),
            'updated_at'  => date('Y-m-d H:i:s')
        ];

        $this->model->where('code', $code)->update($data);

        return $this->respond([
            'status' => 'success',
            'message' => 'Article mis à jour avec succès.'
        ]);
    }

    public function delete($code)
    {
        $this->init();

        $article = $this->model->where('code', $code)->first() ?? $this->model->find((int) $code);
        if (!$article) {
            return $this->respond(['status' => 'error', 'message' => 'Article introuvable.'], 404);
        }

        $this->model->where('code', $code)->delete();

        return $this->respond([
            'status' => 'success',
            'message' => 'Article supprimé avec succès.'
        ]);
    }

    public function detail($code)
    {
        $this->init();

        $article = $this->model->where('code', $code)->first() ?? $this->model->find((int) $code);
        if (!$article) {
            return $this->respond(['status' => 'error', 'message' => 'Article introuvable.'], 404);
        }

        $stockDisponible = (new \App\Services\StockService())->stockDisponible($article['id']);
        $stockQuarantaine = (new \App\Services\StockService())->stockQuarantaine($article['id']);
        $stockParMagasin = (new \App\Services\StockService())->stockParMagasin($article['id']);

        $data = [
            'titre'       => 'Détail article ' . $article['code'],
            'active'      => 'articles',
            'article'     => $article,
            'stock_disponible' => $stockDisponible,
            'stock_quarantaine' => $stockQuarantaine,
            'stock_par_magasin' => $stockParMagasin,
            'currentUser' => ['id' => $this->userId, 'role' => (session()->get('user')['role'] ?? null)]
        ];

        return $this->vue('article/detail', $data);
    }
}