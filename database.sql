-- ======================================================
-- DISEÑO INTEGRAL DE BASE DE DATOS PARA MOKANA POS
-- Versión: 2.0 (Unificada)
-- Fecha: 2026-06-04
-- ======================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Crear base de datos
CREATE DATABASE IF NOT EXISTS mokana_pos;
USE mokana_pos;

-- ----------------------------------------------------------
-- 2. Tabla de Roles
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    slug VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255),
    status TINYINT(1) DEFAULT 1 COMMENT '1: Activo, 0: Inactivo',
    is_system TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: rol del sistema, no eliminable',
    is_custom TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: rol creado por el usuario',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 3. Tabla de Usuarios
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    document VARCHAR(30) NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(20),
    status TINYINT(1) DEFAULT 1 COMMENT '1: Activo, 0: Inactivo',
    last_login_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 4. Tabla de Clientes
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type ENUM('DNI', 'RUC', 'Passport', 'Other') DEFAULT 'DNI',
    document_number VARCHAR(20) UNIQUE,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    max_credit DECIMAL(10,2) DEFAULT 0.00,
    current_debt DECIMAL(10,2) DEFAULT 0.00,
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 5. Tabla de Mesas
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS restaurant_tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(10) NOT NULL UNIQUE,
    capacity INT DEFAULT 4,
    location VARCHAR(50) COMMENT 'Terraza, Salon Principal, etc',
    status ENUM('available', 'occupied', 'reserved', 'maintenance') DEFAULT 'available',
    active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 6. Tabla de Categorías
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    image VARCHAR(255),
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 7. Tabla de Productos
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    sku VARCHAR(50) UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    purchase_price DECIMAL(10,2) DEFAULT 0.00,
    sale_price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 8. Tabla de Inventario (Stock actual)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL UNIQUE,
    stock_qty INT NOT NULL DEFAULT 0,
    min_stock INT DEFAULT 5,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 8b. Movimientos de inventario (Kardex)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS inventory_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    movement_type ENUM('entry', 'exit', 'adjustment', 'sale') NOT NULL,
    quantity INT NOT NULL COMMENT 'Cantidad del movimiento (siempre positiva)',
    stock_before INT NOT NULL,
    stock_after INT NOT NULL,
    reference_type VARCHAR(30) DEFAULT NULL COMMENT 'sale, manual',
    reference_id INT DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_movements_product (product_id),
    INDEX idx_movements_type (movement_type),
    INDEX idx_movements_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 9. Tabla de Ventas (Cabecera)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL COMMENT 'Vendedor/Mesero',
    customer_id INT DEFAULT NULL,
    table_id INT DEFAULT NULL,
    invoice_number VARCHAR(20) UNIQUE,
    subtotal DECIMAL(10,2) NOT NULL,
    tax DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'cancelled', 'partially_paid', 'credit') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 10. Detalle de Ventas
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS sale_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL COMMENT 'Precio al momento de la venta',
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 11. Pagos
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    payment_method ENUM('cash', 'nequi', 'daviplata', 'transfer', 'card') NOT NULL DEFAULT 'cash',
    amount DECIMAL(10,2) NOT NULL,
    amount_received DECIMAL(10,2) NULL,
    change_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    transaction_reference VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 12. Movimientos de Caja
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS cash_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('opening', 'closing', 'income', 'expense') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 13. Configuración del Sistema
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS configuration (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    tax_id VARCHAR(50),
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    currency_symbol VARCHAR(5) DEFAULT '$',
    tax_percentage DECIMAL(5,2) DEFAULT 0.00,
    tax_name VARCHAR(50) DEFAULT 'IVA',
    tax_enabled TINYINT(1) NOT NULL DEFAULT 1,
    logo VARCHAR(255),
    thermal_printer_name VARCHAR(100) DEFAULT NULL,
    thermal_printer_type ENUM('none', 'network', 'usb', 'windows') NOT NULL DEFAULT 'none',
    thermal_printer_address VARCHAR(255) DEFAULT NULL,
    paper_width_mm INT NOT NULL DEFAULT 80,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------
-- 14. Tabla Permisos (Catálogo)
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
-- 15. Permisos por rol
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
-- 16. Permisos por usuario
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
-- 17. Auditoría de cambios de permisos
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

-- ======================================================
-- DATA MAESTRA INICIAL
-- ======================================================

-- Insertar Roles del Sistema
INSERT INTO roles (name, slug, description, is_system) VALUES 
('Administrador', 'administrador', 'Control total del sistema', 1),
('Cajero', 'cajero', 'Gestión de cobros y caja', 1),
('Mesero', 'mesero', 'Gestión de pedidos y mesas', 1)
ON DUPLICATE KEY UPDATE slug = VALUES(slug), is_system = VALUES(is_system);

-- Usuarios iniciales (admin / password)
INSERT INTO users (role_id, username, password, full_name, email) VALUES 
(1, 'admin', '$2y$10$5PmNoQv2mVTEA5oyK0K2buDNPW0POeNEnD0uGlRekasprduqmWz5y', 'Administrador Sistema', 'admin@mokana.com')
ON DUPLICATE KEY UPDATE username = VALUES(username);

-- Insertar Catálogo de Permisos
INSERT INTO permissions (slug, name, description, icon, sort_order, show_in_menu) VALUES
('home', 'Dashboard', 'Panel principal y estadísticas', 'home', 10, 1),
('usuarios', 'Usuarios', 'Gestión de usuarios, roles y permisos', 'users-cog', 20, 1),
('mesas', 'Mesas', 'Mesas y pedidos del restaurante', 'chair', 30, 1),
('pos', 'POS', 'Punto de venta y cobros rápidos', 'cash-register', 40, 1),
('caja', 'Caja', 'Apertura, cierre y movimientos de caja', 'wallet', 50, 1),
('inventario', 'Inventario', 'Productos, stock y kardex', 'boxes', 60, 1),
('reportes', 'Reportes', 'Reportes y exportaciones', 'chart-bar', 70, 1),
('fiados', 'Fiados', 'Gestión de cuentas por cobrar', 'hand-holding-usd', 75, 1),
('configuracion', 'Configuración', 'Datos del negocio y facturación', 'cog', 80, 1),
('factura', 'Facturación', 'Impresión de comprobantes', 'file-invoice', 90, 0)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Asignar Permisos a Roles
-- Admin: Todo
INSERT INTO role_permissions (role_id, permission_id, is_granted)
SELECT r.id, p.id, 1 FROM roles r CROSS JOIN permissions p WHERE r.slug = 'administrador'
ON DUPLICATE KEY UPDATE is_granted = 1;

-- Sincronizar permisos al usuario administrador
INSERT INTO user_permissions (user_id, permission_id, is_granted)
SELECT u.id, rp.permission_id, rp.is_granted FROM users u INNER JOIN role_permissions rp ON rp.role_id = u.role_id
ON DUPLICATE KEY UPDATE is_granted = VALUES(is_granted);

-- Configuración Inicial
INSERT INTO configuration (company_name, tax_id, address, phone, email, currency_symbol, tax_percentage, tax_name, tax_enabled, is_primary) VALUES 
('MOKANA RESTAURANTE', '123456789', 'Calle Principal #123', '555-0123', 'contacto@mokana.com', '$', 16.00, 'IVA', 1, 1)
ON DUPLICATE KEY UPDATE company_name = VALUES(company_name);

SET FOREIGN_KEY_CHECKS = 1;
