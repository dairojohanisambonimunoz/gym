<?php

class RolesController extends Controller {
    protected ?string $module = 'usuarios';

    private RoleModel $roleModel;
    private PermissionModel $permissionModel;

    public function __construct() {
        parent::__construct();
        $this->roleModel = $this->model('RoleModel');
        $this->permissionModel = $this->model('PermissionModel');
    }

    public function index() {
        $this->view('usuarios/roles/index', [
            'title' => 'Roles - ' . APP_NAME,
            'roles' => $this->roleModel->getAll(),
        ]);
    }

    public function crear() {
        $this->view('usuarios/roles/form', [
            'title'         => 'Nuevo rol',
            'role'          => $this->emptyRole(),
            'permissions'   => $this->permissionModel->getAllPermissions(),
            'permissionMap' => [],
            'isEdit'        => false,
        ]);
    }

    public function guardar() {
        $this->handleSave(false);
    }

    public function editar($id = null) {
        $role = $this->roleModel->getById((int) $id);
        if (!$role) {
            $this->redirect('roles', 'error', 'Rol no encontrado.');
        }

        $this->view('usuarios/roles/form', [
            'title'         => 'Editar rol',
            'role'          => $role,
            'permissions'   => $this->permissionModel->getAllPermissions(),
            'permissionMap' => $this->permissionModel->getRolePermissionMap((int) $role['id']),
            'isEdit'        => true,
        ]);
    }

    public function actualizar($id = null) {
        $this->handleSave(true, (int) $id);
    }

    public function eliminar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('roles');
        }
        $result = $this->roleModel->delete((int) $id);
        $this->redirect('roles', $result['success'] ? 'success' : 'error', $result['message']);
    }

    private function handleSave(bool $isUpdate, int $id = 0): void {
        if (!$this->isPost()) {
            $this->redirect('roles');
        }

        $errors = $this->roleModel->validateInput($_POST, $isUpdate, $isUpdate ? $id : null);
        if (!empty($errors)) {
            $this->redirect(
                $isUpdate ? 'roles/editar/' . $id : 'roles/crear',
                'error',
                implode(' ', $errors)
            );
        }

        $data = $this->roleModel->sanitizeInput($_POST);
        $result = $isUpdate
            ? $this->roleModel->update($id, $data)
            : $this->roleModel->create($data);

        $this->redirect('roles', $result['success'] ? 'success' : 'error', $result['message']);
    }

    private function emptyRole(): array {
        return [
            'id'          => 0,
            'name'        => '',
            'slug'        => '',
            'description' => '',
            'status'      => 1,
            'is_system'   => 0,
            'is_custom'   => 1,
        ];
    }
}
