<?php

class RoleModel {
    private PDO $db;

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    public function getAll(bool $activeOnly = false): array {
        try {
            $query = "SELECT id, name, slug, description, status, is_system, is_custom, created_at
                      FROM roles";
            if ($activeOnly) {
                $query .= " WHERE status = 1";
            }
            $query .= " ORDER BY is_system DESC, name ASC";
            $stmt = $this->db->query($query);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $stmt = $this->db->query("SELECT id, name, description, status FROM roles ORDER BY name ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$row) {
                $row['slug'] = $this->normalizeSlug($row['name']);
                $row['is_system'] = in_array($row['slug'], ['administrador', 'cajero', 'mesero'], true) ? 1 : 0;
                $row['is_custom'] = 0;
            }
        }

        foreach ($rows as &$row) {
            if (empty($row['slug'])) {
                $row['slug'] = $this->normalizeSlug($row['name']);
            }
        }
        return $rows;
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT id, name, slug, description, status, is_system, is_custom, created_at
             FROM roles WHERE id = :id LIMIT 1"
        );
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getBySlug(string $slug): ?array {
        $stmt = $this->db->prepare('SELECT * FROM roles WHERE slug = :slug LIMIT 1');
        $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $data): array {
        if ($this->slugExists($data['slug'])) {
            return ['success' => false, 'message' => 'El identificador del rol ya existe.'];
        }

        $query = "INSERT INTO roles (name, slug, description, status, is_system, is_custom)
                  VALUES (:name, :slug, :description, :status, 0, 1)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindParam(':slug', $data['slug'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'] ?: null, $data['description'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindParam(':status', $data['status'], PDO::PARAM_INT);

        if (!$stmt->execute()) {
            return ['success' => false, 'message' => 'No se pudo crear el rol.'];
        }

        $roleId = (int) $this->db->lastInsertId();
        $permModel = new PermissionModel();
        $permModel->syncRolePermissions($roleId, $data['permissions'] ?? []);

        return ['success' => true, 'message' => 'Rol creado correctamente.', 'id' => $roleId];
    }

    public function update(int $id, array $data): array {
        $role = $this->getById($id);
        if (!$role) {
            return ['success' => false, 'message' => 'Rol no encontrado.'];
        }

        if ($this->slugExists($data['slug'], $id)) {
            return ['success' => false, 'message' => 'El identificador del rol ya está en uso.'];
        }

        $slug = (int) $role['is_system'] === 1 ? $role['slug'] : $data['slug'];

        $query = "UPDATE roles SET name = :name, slug = :slug, description = :description, status = :status
                  WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'] ?: null, $data['description'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindParam(':status', $data['status'], PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if (!$stmt->execute()) {
            return ['success' => false, 'message' => 'No se pudo actualizar el rol.'];
        }

        $permModel = new PermissionModel();
        $permModel->syncRolePermissions($id, $data['permissions'] ?? []);

        return ['success' => true, 'message' => 'Rol actualizado correctamente.'];
    }

    public function delete(int $id): array {
        $role = $this->getById($id);
        if (!$role) {
            return ['success' => false, 'message' => 'Rol no encontrado.'];
        }
        if ((int) $role['is_system'] === 1) {
            return ['success' => false, 'message' => 'Los roles del sistema no se pueden eliminar.'];
        }

        $check = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role_id = :id');
        $check->bindParam(':id', $id, PDO::PARAM_INT);
        $check->execute();
        if ((int) $check->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'No se puede eliminar: hay usuarios asignados a este rol.'];
        }

        $stmt = $this->db->prepare('DELETE FROM roles WHERE id = :id AND is_system = 0');
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        if ($stmt->execute() && $stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Rol eliminado correctamente.'];
        }

        return ['success' => false, 'message' => 'No se pudo eliminar el rol.'];
    }

    public function validateInput(array $input, bool $isUpdate = false, ?int $roleId = null): array {
        $errors = [];
        if (trim($input['name'] ?? '') === '') {
            $errors[] = 'El nombre del rol es obligatorio.';
        }
        $slug = $this->normalizeSlug($input['slug'] ?? $input['name'] ?? '');
        if ($slug === '') {
            $errors[] = 'El identificador del rol es obligatorio.';
        }
        if (!$isUpdate && $this->isReservedSlug($slug)) {
            // custom roles cannot take system slugs on create - actually reserved slugs ok for system only
        }
        return $errors;
    }

    public function sanitizeInput(array $input): array {
        $slug = $this->normalizeSlug($input['slug'] ?? $input['name'] ?? '');
        $permissions = [];
        foreach ($input['permissions'] ?? [] as $slugKey => $value) {
            $permissions[$slugKey] = !empty($value);
        }

        return [
            'name'        => trim($input['name'] ?? ''),
            'slug'        => $slug,
            'description' => trim($input['description'] ?? ''),
            'status'      => !empty($input['status']) ? 1 : 0,
            'permissions' => $permissions,
        ];
    }

    public function normalizeSlug(string $value): string {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-');
    }

    private function slugExists(string $slug, ?int $exceptId = null): bool {
        $query = 'SELECT id FROM roles WHERE slug = :slug';
        if ($exceptId) {
            $query .= ' AND id != :id';
        }
        $query .= ' LIMIT 1';
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
        if ($exceptId) {
            $stmt->bindParam(':id', $exceptId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (bool) $stmt->fetch();
    }

    private function isReservedSlug(string $slug): bool {
        return in_array($slug, ['administrador', 'cajero', 'mesero'], true);
    }
}
