<?php

class LoginController extends Controller {
    private UserModel $userModel;

    public function __construct() {
        parent::__construct(false);
        $this->userModel = $this->model('UserModel');
    }

    public function index() {
        if (Auth::check()) {
            $this->redirect(Auth::defaultRoute());
        }

        $this->view('login/index', [
            'title' => 'Iniciar Sesión - ' . APP_NAME
        ]);
    }

    public function auth() {
        if (!$this->isPost()) {
            $this->redirect('login');
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $this->redirect('login', 'error', 'Complete todos los campos.');
        }

        $user = $this->userModel->getUserByUsername($username);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role_id'] = (int) $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];
            $_SESSION['role_slug'] = $user['role_slug'] ?? strtolower($user['role_name']);

            PermissionService::loadSessionForUser((int) $user['id'], (int) $user['role_id']);

            $this->userModel->updateLastLogin((int) $user['id']);

            $this->redirect(Auth::defaultRoute());
        }

        $this->redirect('login', 'error', 'Usuario o contraseña incorrectos.');
    }

    public function logout() {
        PermissionService::clearSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        $this->redirect('login');
    }
}
