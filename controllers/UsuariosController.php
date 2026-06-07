<?php

class UsuariosController extends Controller {
    protected ?string $module = 'usuarios';

    private UserModel $userModel;
    private PermissionModel $permissionModel;

    public function __construct() {
        parent::__construct();
        $this->userModel = $this->model('UserModel');
        $this->permissionModel = $this->model('PermissionModel');
    }

    public function index() {
        $filters = [
            'q'       => trim($_GET['q'] ?? ''),
            'role_id' => $_GET['role_id'] ?? '',
            'status'  => $_GET['status'] ?? '',
        ];

        $this->view('usuarios/index', [
            'title'  => 'Usuarios - ' . APP_NAME,
            'users'  => $this->userModel->getAll($filters),
            'roles'  => $this->userModel->getRoles(),
            'filters'=> $filters,
        ]);
    }

    public function crear() {
        $roles = $this->userModel->getRoles();
        $defaultRoleId = !empty($roles) ? (int) $roles[0]['id'] : 0;

        $this->view('usuarios/form', [
            'title'           => 'Nuevo usuario',
            'user'            => $this->emptyUser($defaultRoleId),
            'roles'           => $roles,
            'permissions'     => $this->permissionModel->getAllPermissions(),
            'permissionMap'   => $defaultRoleId ? $this->permissionModel->getRolePermissionMap($defaultRoleId) : [],
            'isEdit'          => false,
        ]);
    }

    public function guardar() {
        $this->handleSave(false);
    }

    public function editar($id = null) {
        $user = $this->userModel->getById((int) $id);
        if (!$user) {
            $this->redirect('usuarios', 'error', 'Usuario no encontrado.');
        }

        $this->view('usuarios/form', [
            'title'         => 'Editar usuario',
            'user'          => $user,
            'roles'         => $this->userModel->getRoles(),
            'permissions'   => $this->permissionModel->getAllPermissions(),
            'permissionMap' => $this->permissionModel->getUserPermissionMap((int) $user['id'], (int) $user['role_id']),
            'isEdit'        => true,
        ]);
    }

    public function actualizar($id = null) {
        $this->handleSave(true, (int) $id);
    }

    public function eliminar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('usuarios');
        }
        $result = $this->userModel->deactivate((int) $id, (int) Auth::userId());
        $this->redirect('usuarios', $result['success'] ? 'success' : 'error', $result['message']);
    }

    public function activar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('usuarios');
        }
        $result = $this->userModel->activate((int) $id, (int) Auth::userId());
        $this->redirect('usuarios', $result['success'] ? 'success' : 'error', $result['message']);
    }

    public function restablecerClave($id = null) {
        if (!$this->isPost()) {
            $this->redirect('usuarios');
        }

        $password = trim($_POST['new_password'] ?? '');
        if ($password === '') {
            $password = $this->generateTempPassword();
        }

        $result = $this->userModel->resetPassword((int) $id, $password, (int) Auth::userId());
        $msg = $result['message'];
        if ($result['success']) {
            $msg .= ' Nueva clave: ' . $password;
        }
        $this->redirect('usuarios', $result['success'] ? 'success' : 'error', $msg);
    }

    public function permisosRol() {
        if (!$this->isAjax()) {
            $this->jsonResponse(['success' => false, 'message' => 'Solicitud no válida.'], 400);
        }

        $roleId = (int) ($_GET['role_id'] ?? 0);
        if ($roleId <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Rol no válido.'], 400);
        }

        $this->jsonResponse([
            'success'     => true,
            'permissions' => $this->permissionModel->getRolePermissionMap($roleId),
        ]);
    }

    private function handleSave(bool $isUpdate, int $id = 0): void {
        if (!$this->isPost()) {
            $this->redirect('usuarios');
        }

        $errors = $this->userModel->validateInput($_POST, $isUpdate);
        if (!empty($errors)) {
            $this->redirect(
                $isUpdate ? 'usuarios/editar/' . $id : 'usuarios/crear',
                'error',
                implode(' ', $errors)
            );
        }

        $data = $this->userModel->sanitizeInput($_POST);
        $permissions = $data['permissions'];
        $changedBy = (int) Auth::userId();

        $result = $isUpdate
            ? $this->userModel->update($id, $data, $permissions, $changedBy)
            : $this->userModel->create($data, $permissions, $changedBy);

        $this->redirect('usuarios', $result['success'] ? 'success' : 'error', $result['message']);
    }

    private function emptyUser(int $defaultRoleId = 0): array {
        return [
            'id'            => 0,
            'role_id'       => $defaultRoleId,
            'username'      => '',
            'full_name'     => '',
            'document'      => '',
            'email'         => '',
            'phone'         => '',
            'status'        => 1,
            'created_at'    => null,
            'last_login_at' => null,
        ];
    }

    private function generateTempPassword(): string {
        return 'Mk' . random_int(100000, 999999);
    }
}
