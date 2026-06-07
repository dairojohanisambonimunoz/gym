<?php
/**
 * MOKANA POS — Front Controller
 * PHP 8+ | MySQL | MVC
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/PermissionService.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/controllers/Controller.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

spl_autoload_register(function (string $className): void {
    $paths = [
        'controllers/' . $className . '.php',
        'models/' . $className . '.php',
        'helpers/' . $className . '.php',
        'core/' . $className . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

$url = isset($_GET['url']) ? trim((string) $_GET['url'], '/') : 'home';
$segments = $url !== '' ? explode('/', $url) : ['home'];

$controllerSegment = $segments[0] !== '' ? $segments[0] : 'home';
$methodName = $segments[1] ?? 'index';
$params = array_slice($segments, 2);

$controllerName = ucfirst($controllerSegment) . 'Controller';
$controllerFile = __DIR__ . '/controllers/' . $controllerName . '.php';

if (!file_exists($controllerFile)) {
    http_response_code(404);
    if (!Auth::check()) {
        header('Location: ' . URL . 'login');
        exit;
    }
    $title = '404 - ' . APP_NAME;
    $message = 'La página solicitada no existe.';
    require_once __DIR__ . '/views/errors/404.php';
    exit;
}

$controller = new $controllerName();

if (!method_exists($controller, $methodName)) {
    http_response_code(404);
    if (!Auth::check()) {
        header('Location: ' . URL . 'login');
        exit;
    }
    $title = '404 - ' . APP_NAME;
    $message = 'El recurso solicitado no existe.';
    require_once __DIR__ . '/views/errors/404.php';
    exit;
}

call_user_func_array([$controller, $methodName], $params);
