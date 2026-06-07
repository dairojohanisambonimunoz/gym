<?php

class UserModel {
    private PDO $db;

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    public function getUserByUsername(string $username) {
        try {
            $query = "SELECT u.*, r.name AS role_name,
                             COALESCE(r.slug, LOWER(REPLACE(r.name, ' ', ''))) AS role_slug
                      FROM users u
                      INNER JOIN roles r ON r.id = u.role_id
                      WHERE u.username = :username AND u.status = 1
                      LIMIT 1";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('UserModel::getUserByUsername: ' . $e->getMessage());
            return false;
        }
    }

    public function getAll(array $filters = []): array {
        $query = "SELECT u.id, u.username, u.full_name, u.document, u.email, u.phone, u.status,
                         u.created_at, u.last_login_at, r.name AS role_name, r.id AS role_id, r.slug AS role_slug
                  FROM users u
                  INNER JOIN roles r ON r.id = u.role_id
                  WHERE 1=1";

        $params = [];

        if (!empty($filters['q'])) {
            $query .= " AND (u.full_name LIKE :q OR u.username LIKE :q OR u.email LIKE :q OR u.document LIKE :q OR u.phone LIKE :q)";
            $params[':q'] = '%' . $filters['q'] . '%';
        }

        if (isset($filters['role_id']) && (int) $filters['role_id'] > 0) {
            $query .= " AND u.role_id = :role_id";
            $params[':role_id'] = (int) $filters['role_id'];
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query .= " AND u.status = :status";
            $params[':status'] = (int) $filters['status'];
        }

        $query .= " ORDER BY u.full_name ASC";

        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array {
        $query = "SELECT u.*, r.name AS role_name, r.slug AS role_slug
                  FROM users u
                  INNER JOIN roles r ON r.id = u.role_id
                  WHERE u.id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getRoles(bool $activeOnly = true): array {
        try {
            $query = "SELECT id, name, slug, description, is_system, is_custom, status
                      FROM roles";
            if ($activeOnly) {
                $query .= " WHERE status = 1";
            }
            $query .= " ORDER BY is_system DESC, name ASC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $query = "SELECT id, name, description FROM roles WHERE status = 1 ORDER BY name ASC";
            $stmt = $this->db->query($query);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $roleModel = new RoleModel();
        foreach ($rows as &$row) {
            if (empty($row['slug'])) {
                $row['slug'] = $roleModel->normalizeSlug($row['name']);
            }
        }
        return $rows;
    }

    public function create(array $data, array $permissionSlugs, int $changedByUserId): array {
        if ($this->usernameExists($data['username'])) {
            return ['success' => false, 'message' => 'El nombre de usuario ya existe.'];
        }

        if ($this->emailExists($data['email'])) {
            return ['success' => false, 'message' => 'El correo electrónico ya está registrado.'];
        }

        $hash = password_hash($data['password'], PASSWORD_DEFAULT);

        $query = "INSERT INTO users (role_id, username, password, full_name, document, email, phone, status)
                  VALUES (:role_id, :username, :password, :full_name, :document, :email, :phone, :status)";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':role_id', $data['role_id'], PDO::PARAM_INT);
        $stmt->bindParam(':username', $data['username'], PDO::PARAM_STR);
        $stmt->bindParam(':password', $hash, PDO::PARAM_STR);
        $stmt->bindParam(':full_name', $data['full_name'], PDO::PARAM_STR);
        $stmt->bindValue(':document', $data['document'] ?: null, $data['document'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':email', $data['email'] ?: null, $data['email'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':phone', $data['phone'] ?: null, $data['phone'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindParam(':status', $data['status'], PDO::PARAM_INT);

        if (!$stmt->execute()) {
            return ['success' => false, 'message' => 'No se pudo crear el usuario.'];
        }

        $userId = (int) $this->db->lastInsertId();
        $permModel = new PermissionModel();

        if (!empty($permissionSlugs)) {
            $permModel->syncUserPermissions($userId, $permissionSlugs, $changedByUserId);
        } else {
            $permModel->copyRolePermissionsToUser($userId, (int) $data['role_id']);
        }

        $permModel->logAudit($userId, $changedByUserId, null, 'user_created', [
            'username' => $data['username'],
            'role_id'  => $data['role_id'],
        ]);

        return ['success' => true, 'message' => 'Usuario creado correctamente.', 'id' => $userId];
    }

    public function update(int $id, array $data, array $permissionSlugs, int $changedByUserId): array {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'Usuario no encontrado.'];
        }

        if ($this->usernameExists($data['username'], $id)) {
            return ['success' => false, 'message' => 'El nombre de usuario ya está en uso.'];
        }

        if ($this->emailExists($data['email'], $id)) {
            return ['success' => false, 'message' => 'El correo electrónico ya está en uso.'];
        }

        $params = [
            ':role_id'   => $data['role_id'],
            ':username'  => $data['username'],
            ':full_name' => $data['full_name'],
            ':document'  => $data['document'] ?: null,
            ':email'     => $data['email'] ?: null,
            ':phone'     => $data['phone'] ?: null,
            ':status'    => $data['status'],
            ':id'        => $id,
        ];

        $query = "UPDATE users SET
                    role_id = :role_id,
                    username = :username,
                    full_name = :full_name,
                    document = :document,
                    email = :email,
                    phone = :phone,
                    status = :status";

        if (!empty($data['password'])) {
            $query .= ", password = :password";
            $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $query .= " WHERE id = :id";

        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue($key, $value, $type);
        }

        if (!$stmt->execute()) {
            return ['success' => false, 'message' => 'No se pudo actualizar el usuario.'];
        }

        $permModel = new PermissionModel();
        $permModel->syncUserPermissions($id, $permissionSlugs, $changedByUserId);

        if ((int) $existing['role_id'] !== (int) $data['role_id']) {
            $permModel->logAudit($id, $changedByUserId, null, 'role_changed', [
                'from' => $existing['role_id'],
                'to'   => $data['role_id'],
            ]);
        }

        if ((int) $id === Auth::userId()) {
            PermissionService::loadSessionForUser($id, (int) $data['role_id']);
            $_SESSION['role_id'] = (int) $data['role_id'];
            $_SESSION['role_name'] = $this->getRoleNameById((int) $data['role_id']);
            $_SESSION['username'] = $data['username'];
            $_SESSION['full_name'] = $data['full_name'];
            $_SESSION['role_slug'] = $this->getRoleSlugById((int) $data['role_id']);
        }

        return ['success' => true, 'message' => 'Usuario actualizado correctamente.'];
    }

    public function deactivate(int $id, int $changedByUserId): array {
        if ($id === Auth::userId()) {
            return ['success' => false, 'message' => 'No puede desactivar su propio usuario.'];
        }

        $stmt = $this->db->prepare('UPDATE users SET status = 0 WHERE id = :id');
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute() && $stmt->rowCount() > 0) {
            (new PermissionModel())->logAudit($id, $changedByUserId, null, 'user_deactivated', []);
            return ['success' => true, 'message' => 'Usuario desactivado correctamente.'];
        }

        return ['success' => false, 'message' => 'No se pudo desactivar el usuario.'];
    }

    public function activate(int $id, int $changedByUserId): array {
        $stmt = $this->db->prepare('UPDATE users SET status = 1 WHERE id = :id');
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute() && $stmt->rowCount() > 0) {
            (new PermissionModel())->logAudit($id, $changedByUserId, null, 'user_activated', []);
            return ['success' => true, 'message' => 'Usuario activado correctamente.'];
        }

        return ['success' => false, 'message' => 'No se pudo activar el usuario.'];
    }

    public function resetPassword(int $id, string $newPassword, int $changedByUserId): array {
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.'];
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
        $stmt->bindParam(':password', $hash, PDO::PARAM_STR);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute() && $stmt->rowCount() > 0) {
            (new PermissionModel())->logAudit($id, $changedByUserId, null, 'password_reset', []);
            return ['success' => true, 'message' => 'Contraseña restablecida correctamente.'];
        }

        return ['success' => false, 'message' => 'No se pudo restablecer la contraseña.'];
    }

    public function deletePermanent(int $id): array {
        if ($id === Auth::userId()) {
            return ['success' => false, 'message' => 'No puede eliminar su propio usuario.'];
        }

        $user = $this->getById($id);
        if (!$user) {
            return ['success' => false, 'message' => 'Usuario no encontrado.'];
        }

        if ((int) $user['status'] === 1) {
            return ['success' => false, 'message' => 'Desactive el usuario antes de eliminarlo permanentemente.'];
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Usuario eliminado permanentemente.'];
            }
        } catch (PDOException $e) {
            error_log('UserModel::deletePermanent: ' . $e->getMessage());
            return ['success' => false, 'message' => 'No se puede eliminar: el usuario tiene registros asociados.'];
        }

        return ['success' => false, 'message' => 'No se pudo eliminar el usuario.'];
    }

    public function validateInput(array $input, bool $isUpdate = false): array {
        $errors = [];

        if (trim($input['full_name'] ?? '') === '') {
            $errors[] = 'El nombre completo es obligatorio.';
        }
        if (trim($input['username'] ?? '') === '') {
            $errors[] = 'El usuario es obligatorio.';
        }
        if ((int) ($input['role_id'] ?? 0) <= 0) {
            $errors[] = 'Seleccione un rol.';
        }
        if (!$isUpdate && strlen($input['password'] ?? '') < 6) {
            $errors[] = 'La contraseña debe tener al menos 6 caracteres.';
        }
        if ($isUpdate && ($input['password'] ?? '') !== '' && strlen($input['password']) < 6) {
            $errors[] = 'La nueva contraseña debe tener al menos 6 caracteres.';
        }
        if (!empty($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo electrónico no es válido.';
        }

        return $errors;
    }

    public function sanitizeInput(array $input): array {
        $permissions = [];
        foreach ($input['permissions'] ?? [] as $slug => $value) {
            $permissions[$slug] = !empty($value);
        }

        return [
            'role_id'     => (int) ($input['role_id'] ?? 0),
            'username'    => trim($input['username'] ?? ''),
            'password'    => $input['password'] ?? '',
            'full_name'   => trim($input['full_name'] ?? ''),
            'document'    => trim($input['document'] ?? ''),
            'email'       => trim($input['email'] ?? ''),
            'phone'       => trim($input['phone'] ?? ''),
            'status'      => !empty($input['status']) ? 1 : 0,
            'permissions' => $permissions,
        ];
    }

    public function updateLastLogin(int $userId): bool {
        try {
            $query = "UPDATE users SET last_login_at = NOW() WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('UserModel::updateLastLogin: ' . $e->getMessage());
            return false;
        }
    }

    public function parsePermissionInput(array $post): array {
        $map = [];
        $modules = PermissionService::getMenuModules();
        foreach (array_keys($modules) as $slug) {
            $map[$slug] = isset($post['permissions'][$slug]) && $post['permissions'][$slug] === '1';
        }
        return $map;
    }

    private function getRoleNameById(int $roleId): string {
        $stmt = $this->db->prepare('SELECT name FROM roles WHERE id = :id LIMIT 1');
        $stmt->bindParam(':id', $roleId, PDO::PARAM_INT);
        $stmt->execute();
        return (string) ($stmt->fetchColumn() ?: '');
    }

    private function getRoleSlugById(int $roleId): string {
        $stmt = $this->db->prepare('SELECT slug FROM roles WHERE id = :id LIMIT 1');
        $stmt->bindParam(':id', $roleId, PDO::PARAM_INT);
        $stmt->execute();
        return (string) ($stmt->fetchColumn() ?: '');
    }

    private function usernameExists(string $username, ?int $exceptId = null): bool {
        $query = "SELECT id FROM users WHERE username = :username";
        if ($exceptId) {
            $query .= " AND id != :id";
        }
        $query .= " LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        if ($exceptId) {
            $stmt->bindParam(':id', $exceptId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (bool) $stmt->fetch();
    }

    private function emailExists(?string $email, ?int $exceptId = null): bool {
        if ($email === null || $email === '') {
            return false;
        }

        $query = "SELECT id FROM users WHERE email = :email";
        if ($exceptId) {
            $query .= " AND id != :id";
        }
        $query .= " LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        if ($exceptId) {
            $stmt->bindParam(':id', $exceptId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (bool) $stmt->fetch();
    }
}
