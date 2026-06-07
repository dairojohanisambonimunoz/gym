<?php

/**
 * Servicio de permisos — control de acceso por usuario (con respaldo de rol)
 */
class PermissionService {
    private static ?array $moduleConfig = null;

    public static function getModuleConfig(): array {
        if (self::$moduleConfig === null) {
            self::$moduleConfig = require dirname(__DIR__) . '/config/modules.php';
        }
        return self::$moduleConfig;
    }

    public static function getMenuModules(): array {
        $config = self::getModuleConfig();
        uasort($config, fn($a, $b) => ($a['sort'] ?? 0) <=> ($b['sort'] ?? 0));
        return $config;
    }

    /**
     * Carga permisos concedidos en sesión (llamar tras login o al actualizar usuario actual)
     */
    public static function loadSessionForUser(int $userId, int $roleId): void {
        $model = new PermissionModel();
        $granted = $model->getGrantedSlugsForUser($userId, $roleId);
        $_SESSION['permissions'] = $granted;
        $_SESSION['permissions_loaded'] = true;
    }

    public static function clearSession(): void {
        unset($_SESSION['permissions'], $_SESSION['permissions_loaded']);
    }

    public static function getSessionPermissions(): array {
        return $_SESSION['permissions'] ?? [];
    }

    public static function canAccess(string $module): bool {
        if (!Auth::check()) {
            return false;
        }

        $module = strtolower(trim($module));

        if ($module === 'login') {
            return true;
        }

        if ($module === 'factura') {
            return self::hasSlug('pos') || self::hasSlug('mesas');
        }

        return self::hasSlug($module);
    }

    public static function hasSlug(string $slug): bool {
        $slug = strtolower(trim($slug));
        $permissions = self::getSessionPermissions();

        if (in_array('*', $permissions, true)) {
            return true;
        }

        return in_array($slug, $permissions, true);
    }

    public static function requireAccess(string $module): void {
        Auth::requireLogin();

        if (!self::canAccess($module)) {
            $_SESSION['error'] = 'No tiene permisos para acceder a esta sección.';
            header('Location: ' . URL . Auth::defaultRoute());
            exit;
        }
    }

    public static function defaultRoute(): string {
        $order = ['home', 'mesas', 'caja', 'pos', 'inventario', 'reportes', 'usuarios', 'configuracion'];
        foreach ($order as $slug) {
            if (self::hasSlug($slug)) {
                $modules = self::getModuleConfig();
                return $modules[$slug]['url'] ?? $slug;
            }
        }
        return 'login/logout';
    }

    public static function getNavItems(): array {
        $items = [];
        foreach (self::getMenuModules() as $slug => $meta) {
            if (empty($meta['menu'])) {
                continue;
            }
            if (!self::hasSlug($slug)) {
                continue;
            }
            $items[] = [
                'module' => $slug,
                'label'  => $meta['name'],
                'icon'   => $meta['icon'],
                'url'    => $meta['url'] ?? $slug,
            ];
        }
        return $items;
    }

    /**
     * Respaldo si la BD aún no tiene tablas de permisos
     */
    public static function fallbackFromConfigFile(string $roleName): array {
        $permissions = require dirname(__DIR__) . '/config/permissions.php';
        $role = strtolower(trim($roleName));
        return $permissions[$role] ?? [];
    }
}
