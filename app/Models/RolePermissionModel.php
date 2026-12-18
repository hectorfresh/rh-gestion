<?php namespace App\Models;

use CodeIgniter\Model;

class RolePermissionModel extends Model
{
    protected $table            = 'role_permission';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'role_id',
        'module',
        'action',
        'portee',
        'actif'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Modules et actions standards
    const MODULES = [
        'achats'     => ['creer', 'lire', 'modifier', 'supprimer', 'valider', 'approuver', 'suivre'],
        'stock'      => ['creer', 'lire', 'modifier', 'supprimer', 'inventaire', 'reception', 'transfert', 'alerte'],
        'finance'    => ['creer', 'lire', 'modifier', 'supprimer', 'valider', 'approuver', 'paiement', 'avoir', 'rapprochement', 'budget'],
        'ventes'     => ['creer', 'lire', 'modifier', 'supprimer', 'devis', 'commande', 'livraison', 'facture', 'encaissement'],
        'rh'         => ['creer', 'lire', 'modifier', 'supprimer', 'conge', 'paie', 'contrat', 'recrutement'],
        'admin'      => ['creer', 'lire', 'modifier', 'supprimer', 'utilisateur', 'role', 'parametre', 'audit'],
    ];

    const PORTEES = ['tout', 'equipe', 'soi'];

    /**
     * Vérifier si un rôle a une permission
     */
    public function hasPermission(int $roleId, string $module, string $action, string $portee = 'soi'): bool
    {
        // DG a tout
        $roleModel = new \App\Models\RoleModel();
        $role = $roleModel->find($roleId);
        if ($role && strtolower($role['libelle']) === 'dg') {
            return true;
        }

        $perm = $this->where('role_id', $roleId)
            ->where('module', $module)
            ->where('action', $action)
            ->where('actif', 1)
            ->first();

        if (!$perm) return false;

        // Vérifier la portée
        if ($portee !== 'soi') {
            return in_array($perm['portee'], [$portee, 'tout']);
        }
        return true;
    }

    /**
     * Obtenir toutes les permissions d'un rôle groupées par module
     */
    public function getPermissionsByModule(int $roleId): array
    {
        $perms = $this->where('role_id', $roleId)
            ->where('actif', 1)
            ->findAll();

        $result = [];
        foreach ($perms as $p) {
            $result[$p['module']][$p['action']] = $p['portee'];
        }
        return $result;
    }

    /**
     * Initialiser les permissions par défaut pour tous les rôles
     */
    public function initialiserPermissionsDefaut(): void
    {
        $roleModel = new \App\Models\RoleModel();
        $roles = $roleModel->findAll();

        foreach ($roles as $role) {
            $roleId = $role['id'];
            $libelle = strtolower($role['libelle']);

            // Supprimer les existantes
            $this->where('role_id', $roleId)->delete();

            $perms = $this->getDefaultPermissionsForRole($libelle);
            foreach ($perms as $p) {
                $p['role_id'] = $roleId;
                $this->insert($p);
            }
        }
    }

    /**
     * Permissions par défaut selon le rôle
     */
    private function getDefaultPermissionsForRole(string $libelle): array
    {
        $perms = [];

        switch ($libelle) {
            case 'dg':
                // DG = tout sur tous les modules
                foreach (self::MODULES as $module => $actions) {
                    foreach ($actions as $action) {
                        $perms[] = ['module' => $module, 'action' => $action, 'portee' => 'tout', 'actif' => 1];
                    }
                }
                break;

            case 'finance':
                $perms = array_merge(
                    $this->modulePerms('achats', ['lire', 'valider', 'approuver'], 'equipe'),
                    $this->modulePerms('finance', ['creer', 'lire', 'modifier', 'valider', 'approuver', 'paiement', 'avoir', 'rapprochement', 'budget'], 'equipe'),
                    $this->modulePerms('stock', ['lire'], 'equipe'),
                    $this->modulePerms('ventes', ['lire'], 'equipe'),
                );
                break;

            case 'acheteur':
                $perms = array_merge(
                    $this->modulePerms('achats', ['creer', 'lire', 'modifier', 'valider', 'approuver', 'suivre'], 'equipe'),
                    $this->modulePerms('stock', ['lire', 'reception'], 'equipe'),
                );
                break;

            case 'magasinier':
                $perms = array_merge(
                    $this->modulePerms('stock', ['creer', 'lire', 'modifier', 'inventaire', 'reception', 'transfert', 'alerte'], 'equipe'),
                    $this->modulePerms('achats', ['lire', 'reception', 'retour'], 'equipe'),
                );
                break;

            case 'commercial':
                $perms = array_merge(
                    $this->modulePerms('ventes', ['creer', 'lire', 'modifier', 'devis', 'commande', 'livraison', 'facture', 'encaissement'], 'equipe'),
                    $this->modulePerms('client', ['creer', 'lire', 'modifier'], 'equipe'),
                    $this->modulePerms('stock', ['lire'], 'soi'),
                );
                break;

            case 'manager':
            case 'chef_hierarchique':
                $perms = array_merge(
                    $this->modulePerms('achats', ['creer', 'lire', 'modifier', 'valider', 'approuver'], 'equipe'),
                    $this->modulePerms('rh', ['creer', 'lire', 'modifier', 'conge', 'approuver'], 'equipe'),
                );
                break;

            case 'employe':
            case 'employee':
                $perms = array_merge(
                    $this->modulePerms('achats', ['creer', 'lire', 'suivre'], 'soi'),
                    $this->modulePerms('rh', ['creer', 'lire', 'conge'], 'soi'),
                );
                break;

            default:
                $perms = [];
        }

        return $perms;
    }

    private function modulePerms(string $module, array $actions, string $portee): array
    {
        $perms = [];
        foreach ($actions as $action) {
            $perms[] = ['module' => $module, 'action' => $action, 'portee' => $portee, 'actif' => 1];
        }
        return $perms;
    }

    /**
     * Vérifier permission côté serveur (utilisé dans les contrôleurs)
     */
    public static function checkPermission(string $module, string $action, string $portee = 'soi'): bool
    {
        $roleId = session()->get('role_id') ?? 0;
        if (!$roleId) return false;

        $model = new self();
        return $model->hasPermission($roleId, $module, $action, $portee);
    }

    /**
     * Filtrer les actions autorisées pour l'interface
     */
    public function getAllowedActions(int $roleId, string $module): array
    {
        $perms = $this->where('role_id', $roleId)
            ->where('module', $module)
            ->where('actif', 1)
            ->findAll();

        return array_column($perms, 'action', 'action');
    }
}