<?php

class PermissionModel {
    private PDO $db;
    private static ?bool $tablesReady = null;

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    public function tablesExist(): bool {
        if (self::$tablesReady !== null) {
            return self::$tablesReady;
        }
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'permissions'");
            self::$tablesReady = (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            self::$tablesReady = false;
        }
        return self::$tablesReady;
    }

    public function getAllPermissions(): array {
        if (!$this->tablesExist()) {
            return $this->permissionsFromConfig();
        }

        $query = "SELECT id, slug, name, description, icon, sort_order, show_in_menu
                  FROM permissions
                  WHERE status = 1 AND show_in_menu = 1
                  ORDER BY sort_order ASC, name ASC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: $this->permissionsFromConfig();
    }

    public function getAllPermissionsWithIds(): array {
        if (!$this->tablesExist()) {
            return $this->permissionsFromConfig();
        }

        $query = "SELECT id, slug, name, description, icon, sort_order, show_in_menu
                  FROM permissions WHERE status = 1 ORDER BY sort_order ASC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getGrantedSlugsForUser(int $userId, int $roleId): array {
        if (!$this->tablesExist()) {
            return $this->fallbackSlugsForRole($roleId);
        }

        $query = "SELECT p.slug, up.is_granted
                  FROM user_permissions up
                  INNER JOIN permissions p ON p.id = up.permission_id
                  WHERE up.user_id = :user_id AND p.status = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return $this->getGrantedSlugsForRole($roleId);
        }

        $granted = [];
        foreach ($rows as $row) {
            if ((int) $row['is_granted'] === 1) {
                $granted[] = $row['slug'];
            }
        }

        $this->appendDerivedSlugs($granted);
        return array_values(array_unique($granted));
    }

    public function getGrantedSlugsForRole(int $roleId): array {
        if (!$this->tablesExist()) {
            return $this->fallbackSlugsForRole($roleId);
        }

        $query = "SELECT p.slug
                  FROM role_permissions rp
                  INNER JOIN permissions p ON p.id = rp.permission_id
                  WHERE rp.role_id = :role_id AND rp.is_granted = 1 AND p.status = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':role_id', $roleId, PDO::PARAM_INT);
        $stmt->execute();
        $granted = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $this->appendDerivedSlugs($granted);
        return array_values(array_unique($granted));
    }

    public function getUserPermissionMap(int $userId, int $roleId): array {
        $permissions = $this->getMenuPermissionsForForm();
        $roleDefaults = $this->getRolePermissionMap($roleId);
        $userOverrides = $this->getUserOverridesMap($userId);

        $map = [];
        foreach ($permissions as $perm) {
            $slug = $perm['slug'];
            if (array_key_exists($slug, $userOverrides)) {
                $map[$slug] = $userOverrides[$slug];
            } else {
                $map[$slug] = $roleDefaults[$slug] ?? false;
            }
        }
        return $map;
    }

    public function getRolePermissionMap(int $roleId): array {
        $permissions = $this->getMenuPermissionsForForm();
        $granted = [];

        if ($this->tablesExist()) {
            $query = "SELECT p.slug, rp.is_granted
                      FROM role_permissions rp
                      INNER JOIN permissions p ON p.id = rp.permission_id
                      WHERE rp.role_id = :role_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':role_id', $roleId, PDO::PARAM_INT);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $granted[$row['slug']] = (int) $row['is_granted'] === 1;
            }
        }

        $map = [];
        foreach ($permissions as $perm) {
            $map[$perm['slug']] = $granted[$perm['slug']] ?? $this->defaultForRoleSlug($roleId, $perm['slug']);
        }
        return $map;
    }

    public function syncUserPermissions(int $userId, array $permissionSlugs, int $changedByUserId): bool {
        if (!$this->tablesExist()) {
            return true;
        }

        $all = $this->getMenuPermissionsForForm();
        $slugToId = [];
        foreach ($all as $p) {
            $slugToId[$p['slug']] = (int) $p['id'];
        }

        $oldMap = $this->getUserOverridesMap($userId);
        if (empty($oldMap)) {
            $roleId = $this->getUserRoleId($userId);
            $oldMap = $this->getRolePermissionMap($roleId);
        }

        try {
            $this->db->beginTransaction();

            $delete = $this->db->prepare('DELETE FROM user_permissions WHERE user_id = :user_id');
            $delete->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $delete->execute();

            $insert = $this->db->prepare(
                'INSERT INTO user_permissions (user_id, permission_id, is_granted) VALUES (:user_id, :permission_id, :is_granted)'
            );

            foreach ($slugToId as $slug => $permissionId) {
                $granted = !empty($permissionSlugs[$slug]) ? 1 : 0;
                $insert->bindParam(':user_id', $userId, PDO::PARAM_INT);
                $insert->bindParam(':permission_id', $permissionId, PDO::PARAM_INT);
                $insert->bindParam(':is_granted', $granted, PDO::PARAM_INT);
                $insert->execute();

                $oldGranted = !empty($oldMap[$slug]);
                $newGranted = (bool) $granted;
                if ($oldGranted !== $newGranted) {
                    $this->logAudit($userId, $changedByUserId, $permissionId, 'permission_toggle', [
                        'slug'    => $slug,
                        'before'  => $oldGranted ? 'on' : 'off',
                        'after'   => $newGranted ? 'on' : 'off',
                    ]);
                }
            }

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PermissionModel::syncUserPermissions: ' . $e->getMessage());
            return false;
        }
    }

    public function copyRolePermissionsToUser(int $userId, int $roleId): void {
        if (!$this->tablesExist()) {
            return;
        }

        $query = "INSERT INTO user_permissions (user_id, permission_id, is_granted)
                  SELECT :user_id, permission_id, is_granted
                  FROM role_permissions WHERE role_id = :role_id
                  ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':role_id', $roleId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function syncRolePermissions(int $roleId, array $permissionSlugs): bool {
        if (!$this->tablesExist()) {
            return true;
        }

        $all = $this->getMenuPermissionsForForm();
        try {
            $this->db->beginTransaction();

            $del = $this->db->prepare('DELETE FROM role_permissions WHERE role_id = :role_id');
            $del->bindParam(':role_id', $roleId, PDO::PARAM_INT);
            $del->execute();

            $insert = $this->db->prepare(
                'INSERT INTO role_permissions (role_id, permission_id, is_granted) VALUES (:role_id, :permission_id, :is_granted)'
            );

            foreach ($all as $perm) {
                $granted = !empty($permissionSlugs[$perm['slug']]) ? 1 : 0;
                $insert->bindParam(':role_id', $roleId, PDO::PARAM_INT);
                $insert->bindParam(':permission_id', $perm['id'], PDO::PARAM_INT);
                $insert->bindParam(':is_granted', $granted, PDO::PARAM_INT);
                $insert->execute();
            }

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PermissionModel::syncRolePermissions: ' . $e->getMessage());
            return false;
        }
    }

    public function logAudit(int $targetUserId, int $changedByUserId, ?int $permissionId, string $action, array $details = []): void {
        if (!$this->tablesExist()) {
            return;
        }

        $query = "INSERT INTO permission_audit_log (target_user_id, changed_by_user_id, permission_id, action, details)
                  VALUES (:target_user_id, :changed_by_user_id, :permission_id, :action, :details)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':target_user_id', $targetUserId, PDO::PARAM_INT);
        $stmt->bindParam(':changed_by_user_id', $changedByUserId, PDO::PARAM_INT);
        $stmt->bindValue(':permission_id', $permissionId, $permissionId ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindParam(':action', $action, PDO::PARAM_STR);
        $stmt->bindValue(':details', json_encode($details, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
        $stmt->execute();
    }

    private function getUserOverridesMap(int $userId): array {
        if (!$this->tablesExist()) {
            return [];
        }

        $query = "SELECT p.slug, up.is_granted
                  FROM user_permissions up
                  INNER JOIN permissions p ON p.id = up.permission_id
                  WHERE up.user_id = :user_id AND p.show_in_menu = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[$row['slug']] = (int) $row['is_granted'] === 1;
        }
        return $map;
    }

    private function getUserRoleId(int $userId): int {
        $stmt = $this->db->prepare('SELECT role_id FROM users WHERE id = :id LIMIT 1');
        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    private function getMenuPermissionsForForm(): array {
        $rows = $this->getAllPermissionsWithIds();
        return array_values(array_filter($rows, fn($r) => (int) ($r['show_in_menu'] ?? 1) === 1));
    }

    private function permissionsFromConfig(): array {
        $modules = PermissionService::getMenuModules();
        $list = [];
        $i = 1;
        foreach ($modules as $slug => $meta) {
            $list[] = [
                'id'          => $i++,
                'slug'        => $slug,
                'name'        => $meta['name'],
                'description' => $meta['description'] ?? '',
                'icon'        => $meta['icon'] ?? 'circle',
                'sort_order'  => $meta['sort'] ?? 0,
                'show_in_menu'=> 1,
            ];
        }
        return $list;
    }

    private function fallbackSlugsForRole(int $roleId): array {
        $stmt = $this->db->prepare('SELECT name FROM roles WHERE id = :id LIMIT 1');
        $stmt->bindParam(':id', $roleId, PDO::PARAM_INT);
        $stmt->execute();
        $roleName = $stmt->fetchColumn() ?: '';

        $allowed = PermissionService::fallbackFromConfigFile((string) $roleName);
        if (in_array('*', $allowed, true)) {
            return array_keys(PermissionService::getMenuModules());
        }

        $granted = $allowed;
        $this->appendDerivedSlugs($granted);
        return array_values(array_unique($granted));
    }

    private function defaultForRoleSlug(int $roleId, string $slug): bool {
        return in_array($slug, $this->fallbackSlugsForRole($roleId), true);
    }

    private function appendDerivedSlugs(array &$granted): void {
        if (in_array('pos', $granted, true) || in_array('mesas', $granted, true)) {
            if (!in_array('factura', $granted, true)) {
                $granted[] = 'factura';
            }
        }
    }
}
