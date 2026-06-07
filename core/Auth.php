<?php



class Auth {

    public static function check(): bool {

        return isset($_SESSION['user_id']);

    }



    public static function userId(): ?int {

        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

    }



    public static function role(): string {

        return strtolower(trim($_SESSION['role_slug'] ?? $_SESSION['role_name'] ?? ''));

    }



    public static function roleSlug(): string {

        return strtolower(trim($_SESSION['role_slug'] ?? ''));

    }



    public static function isAdmin(): bool {

        return self::roleSlug() === 'administrador' || self::role() === 'administrador';

    }



    public static function requireLogin(): void {

        if (!self::check()) {

            header('Location: ' . URL . 'login');

            exit;

        }

    }



    public static function canAccess(string $module): bool {

        return PermissionService::canAccess($module);

    }



    public static function requireAccess(string $module): void {

        PermissionService::requireAccess($module);

    }



    public static function defaultRoute(): string {

        return PermissionService::defaultRoute();

    }



    public static function moduleFromController(string $controllerClass): string {

        $name = str_replace('Controller', '', $controllerClass);

        return strtolower($name);

    }



    public static function getNavItems(): array {

        return PermissionService::getNavItems();

    }



    public static function currentModule(): string {

        $url = $_GET['url'] ?? 'home';

        $parts = explode('/', trim($url, '/'));

        return $parts[0] !== '' ? strtolower($parts[0]) : 'home';

    }



    public static function reloadPermissions(): void {

        if (!self::check()) {

            return;

        }

        PermissionService::loadSessionForUser(

            (int) $_SESSION['user_id'],

            (int) ($_SESSION['role_id'] ?? 0)

        );

    }

}

