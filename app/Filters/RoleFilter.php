<?php
// app/Filters/RoleFilter.php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $rolesAutorises = $arguments ? (array) $arguments : [];

        $roleId = session()->get('user')['role_id'] ?? 0;

        if (empty($rolesAutorises)) {
            return;
        }

        $authorised = false;
        foreach ($rolesAutorises as $role) {
            if ((int) $role === $roleId) {
                $authorised = true;
                break;
            }
        }

        if (!$authorised) {
            $session = session();
            $session->setFlashdata('error', 'Vous n\'avez pas le droit d\'accéder à cette page.');
            return redirect()->to('/');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}