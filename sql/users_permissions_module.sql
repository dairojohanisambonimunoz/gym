-- ============================================================
-- MOKANA POS — Módulo de usuarios, roles y permisos avanzados
-- Ejecutar en phpMyAdmin sobre la base mokana_pos
-- ============================================================

USE mokana_pos;

-- ----------------------------------------------------------
-- 1. Ampliar tabla roles (roles personalizados futuros)
-- ----------------------------------------------------------
ALTER TABLE roles
    ADD COLUMN slug VARCHAR(50) NULL AFTER name,
    ADD COLUMN is_system TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: rol del sistema, no eliminable',
    ADD COLUMN is_custom TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: rol creado por el usuario';

UPDATE roles SET slug = 'administrador', is_system = 1 WHERE LOWER(name) = 'administrador' AND (slug IS NULL OR slug = '');
UPDATE roles SET slug = 'cajero', is_system = 1 WHERE LOWER(name) = 'cajero' AND (slug IS NULL OR slug = '');
UPDATE roles SET slug = 'mesero', is_system = 1 WHERE LOWER(name) = 'mesero' AND (slug IS NULL OR slug = '');

ALTER TABLE roles
    MODIFY COLUMN slug VARCHAR(50) NOT NULL,
    ADD UNIQUE KEY uk_roles_slug (slug);

-- ----------------------------------------------------------
-- 2. Ampliar tabla users (documento, último acceso)
-- ----------------------------------------------------------
ALTER TABLE users
    ADD COLUMN document VARCHAR(30) NULL AFTER full_name,
    ADD COLUMN last_login_at DATETIME NULL AFTER updated_at;

-- ----------------------------------------------------------
-- 3. Tabla permisos (catálogo de módulos)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    icon VARCHAR(50) DEFAULT 'circle',
    sort_order INT NOT NULL DEFAULT 0,
    show_in_menu TINYINT(1) NOT NULL DEFAULT 1,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 4. Permisos por rol (plantilla al crear usuario)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    is_granted TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 5. Permisos por usuario (control efectivo de acceso)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_permissions (
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    is_granted TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, permission_id),
    CONSTRAINT fk_up_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_up_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 6. Auditoría de cambios de permisos
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS permission_audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    target_user_id INT NOT NULL,
    changed_by_user_id INT NOT NULL,
    permission_id INT NULL,
    action VARCHAR(50) NOT NULL,
    details TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pal_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pal_changed_by FOREIGN KEY (changed_by_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pal_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE SET NULL,
    INDEX idx_pal_target (target_user_id),
    INDEX idx_pal_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 7. Catálogo de permisos (módulos del menú)
-- ----------------------------------------------------------
INSERT INTO permissions (slug, name, description, icon, sort_order, show_in_menu) VALUES
('home', 'Dashboard', 'Panel principal y estadísticas', 'home', 10, 1),
('usuarios', 'Usuarios', 'Gestión de usuarios, roles y permisos', 'users-cog', 20, 1),
('mesas', 'Mesas', 'Mesas y pedidos del restaurante', 'chair', 30, 1),
('pos', 'POS', 'Punto de venta y cobros rápidos', 'cash-register', 40, 1),
('caja', 'Caja', 'Apertura, cierre y movimientos de caja', 'wallet', 50, 1),
('inventario', 'Inventario', 'Productos, stock y kardex', 'boxes', 60, 1),
('reportes', 'Reportes', 'Reportes y exportaciones', 'chart-bar', 70, 1),
('configuracion', 'Configuración', 'Datos del negocio y facturación', 'cog', 80, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order);

-- Permiso auxiliar: facturación (no aparece en toggles; se deriva de mesas/pos)
INSERT INTO permissions (slug, name, description, icon, sort_order, show_in_menu) VALUES
('factura', 'Facturación', 'Impresión de comprobantes', 'file-invoice', 90, 0)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ----------------------------------------------------------
-- 8. Permisos por rol (según política anterior del sistema)
-- ----------------------------------------------------------
INSERT INTO role_permissions (role_id, permission_id, is_granted)
SELECT r.id, p.id, 1
FROM roles r
CROSS JOIN permissions p
WHERE r.slug = 'administrador'
ON DUPLICATE KEY UPDATE is_granted = 1;

INSERT INTO role_permissions (role_id, permission_id, is_granted)
SELECT r.id, p.id, 1
FROM roles r
INNER JOIN permissions p ON p.slug IN ('home', 'mesas', 'caja', 'pos', 'factura', 'inventario', 'reportes')
WHERE r.slug = 'cajero'
ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted);

INSERT INTO role_permissions (role_id, permission_id, is_granted)
SELECT r.id, p.id, 1
FROM roles r
INNER JOIN permissions p ON p.slug IN ('home', 'mesas', 'factura')
WHERE r.slug = 'mesero'
ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted);

-- ----------------------------------------------------------
-- 9. Sincronizar permisos efectivos de usuarios existentes
-- ----------------------------------------------------------
INSERT INTO user_permissions (user_id, permission_id, is_granted)
SELECT u.id, rp.permission_id, rp.is_granted
FROM users u
INNER JOIN role_permissions rp ON rp.role_id = u.role_id
ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted);

-- Migrar último acceso desde updated_at si aplica
UPDATE users SET last_login_at = updated_at WHERE last_login_at IS NULL AND updated_at IS NOT NULL;
