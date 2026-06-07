-- Módulo de inventario - Kardex y movimientos
USE mokana_pos;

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
    INDEX idx_movements_created (created_at),
    INDEX idx_movements_sale (reference_type, reference_id)
) ENGINE=InnoDB;
