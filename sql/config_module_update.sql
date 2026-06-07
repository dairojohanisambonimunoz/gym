-- Módulo de configuración POS - campos adicionales
USE mokana_pos;

ALTER TABLE configuration
ADD COLUMN tax_name VARCHAR(50) DEFAULT 'IVA' AFTER tax_percentage,
ADD COLUMN tax_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER tax_name,
ADD COLUMN thermal_printer_name VARCHAR(100) DEFAULT NULL AFTER logo,
ADD COLUMN thermal_printer_type ENUM('none', 'network', 'usb', 'windows') NOT NULL DEFAULT 'none' AFTER thermal_printer_name,
ADD COLUMN thermal_printer_address VARCHAR(255) DEFAULT NULL AFTER thermal_printer_type,
ADD COLUMN paper_width_mm INT NOT NULL DEFAULT 80 AFTER thermal_printer_address,
ADD COLUMN is_primary TINYINT(1) NOT NULL DEFAULT 0 AFTER paper_width_mm,
ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER updated_at;

UPDATE configuration SET is_primary = 1 ORDER BY id ASC LIMIT 1;
