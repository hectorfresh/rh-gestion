<?php namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // arguments = "module,action,portee"
        if (!$arguments) return;

        $parts = explode(',', $arguments);
        $module = $parts[0] ?? '';
        $action = $parts[1] ?? 'lire';
        $portee = $parts[2] ?? 'soi';

        if (!$this->checkPermission($module, $action, $portee)) {
            // Requête AJAX
            if ($request->isAJAX()) {
                return service('response')
                    ->setJSON(['status' => 'error', 'message' => 'Accès refusé : permission insuffisante'])
                    ->setStatusCode(403);
            }

            // Requête normale
            return redirect()->to('/dashboard')
                ->with('error', 'Accès refusé : vous n\'avez pas les permissions nécessaires pour cette action (' . $module . '/' . $action . ')');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Rien à faire après
    }

    private function checkPermission(string $module, string $action, string $portee): bool
    {
        $roleId = session()->get('user')['role_id'] ?? 0;
        if (!$roleId) return false;

        $model = new \App\Models\RolePermissionModel();
        return $model->hasPermission($roleId, $module, $action, $portee);
    }
}