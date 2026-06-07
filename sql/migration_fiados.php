<?php
/**
 * Migración para el módulo de Fiados (Cuentas por Cobrar)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $db = (new Database())->connect();
    
    // 1. Agregar estado 'credit' a la tabla sales
    try { $db->exec("ALTER TABLE sales MODIFY COLUMN status ENUM('pending', 'paid', 'cancelled', 'partially_paid', 'credit') DEFAULT 'pending'"); } catch(Exception $e) {}
    
    // 2. Asegurar que existe la tabla de clientes (ya debería existir según database.sql)
    try { $db->exec("ALTER TABLE customers ADD COLUMN max_credit DECIMAL(10,2) DEFAULT 0.00 AFTER address"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE customers ADD COLUMN current_debt DECIMAL(10,2) DEFAULT 0.00 AFTER max_credit"); } catch(Exception $e) {}

    // 3. Agregar el permiso 'fiados' a la tabla permissions
    try {
        $db->exec("INSERT INTO permissions (slug, name, description, icon, sort_order, show_in_menu) 
                   VALUES ('fiados', 'Fiados', 'Gestión de cuentas por cobrar', 'hand-holding-usd', 75, 1)
                   ON DUPLICATE KEY UPDATE name = VALUES(name)");
        
        // Asignar permiso al administrador
        $db->exec("INSERT INTO role_permissions (role_id, permission_id, is_granted)
                   SELECT r.id, p.id, 1
                   FROM roles r, permissions p
                   WHERE r.slug = 'administrador' AND p.slug = 'fiados'
                   ON DUPLICATE KEY UPDATE is_granted = 1");
                   
        // Asignar permiso a usuarios administradores existentes
        $db->exec("INSERT INTO user_permissions (user_id, permission_id, is_granted)
                   SELECT u.id, p.id, 1
                   FROM users u, permissions p
                   WHERE u.role_id = (SELECT id FROM roles WHERE slug = 'administrador') AND p.slug = 'fiados'
                   ON DUPLICATE KEY UPDATE is_granted = 1");
    } catch(Exception $e) {}

    // 4. Insertar algunos clientes de prueba si no hay ninguno
    $count = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    if ($count == 0) {
        $db->exec("INSERT INTO customers (name, document_number, phone, status) VALUES 
            ('Cliente de Confianza', '12345678', '555-1111', 1),
            ('Empresa Aliada SAS', '900800700-1', '555-2222', 1),
            ('Juan Pérez', '10203040', '555-3333', 1)");
    }

    echo "Migración completada con éxito.\n";
} catch (Exception $e) {
    echo "Error en la migración: " . $e->getMessage() . "\n";
}
