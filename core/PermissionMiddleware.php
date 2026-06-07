<?php

/**
 * Middleware de permisos — validación backend por módulo
 */
class PermissionMiddleware {
    public static function handle(string $module): void {
        PermissionService::requireAccess($module);
    }

    public static function handleAny(array $modules): void {
        Auth::requireLogin();
        foreach ($modules as $module) {
            if (PermissionService::canAccess($module)) {
                return;
            }
        }
        $_SESSION['error'] = 'No tiene permisos para acceder a esta sección.';
        header('Location: ' . URL . Auth::defaultRoute());
        exit;
    }
}
