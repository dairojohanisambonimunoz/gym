<?php

class Controller {
    protected ?string $module = null;

    public function __construct(bool $requireAuth = true) {
        if ($requireAuth) {
            $module = $this->module ?? Auth::moduleFromController(static::class);
            Auth::requireAccess($module);
        }
    }

    protected function view(string $view, array $data = []): void {
        extract($data);
        $currentModule = Auth::currentModule();
        $navItems = Auth::getNavItems();

        $path = 'views/' . $view . '.php';
        if (file_exists($path)) {
            require_once $path;
        } else {
            $this->showError404('La vista solicitada no existe.');
        }
    }

    protected function model(string $model) {
        $path = 'models/' . $model . '.php';
        if (file_exists($path)) {
            require_once $path;
            return new $model();
        }
        die('El modelo ' . htmlspecialchars($model) . ' no existe.');
    }

    protected function jsonResponse(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $path, ?string $flashKey = null, ?string $flashMessage = null): void {
        if ($flashKey && $flashMessage) {
            $_SESSION[$flashKey] = $flashMessage;
        }
        
        // Si ya es una URL completa, no concatenamos el prefijo URL
        $location = (strpos($path, 'http') === 0) ? $path : URL . ltrim($path, '/');
        header('Location: ' . $location);
        exit;
    }

    protected function isPost(): bool {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return false;
        }

        if ($this->isAjax()) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        } else {
            $token = $_POST['csrf_token'] ?? '';
        }

        return hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    protected function isAjax(): bool {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    protected function loadComposer(): void {
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            die('Ejecute <code>composer install</code> en la carpeta del proyecto.');
        }
        require_once $autoload;
    }

    protected function showError404(string $message = 'Página no encontrada'): void {
        http_response_code(404);
        $this->view('errors/404', [
            'title'   => '404 - ' . APP_NAME,
            'message' => $message
        ]);
        exit;
    }
}
