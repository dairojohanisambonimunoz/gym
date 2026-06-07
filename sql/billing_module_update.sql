-- Módulo de facturación POS - Actualización de métodos de pago
-- Ejecutar en mokana_pos si ya tiene la base instalada

USE mokana_pos;

ALTER TABLE payments
MODIFY COLUMN payment_method ENUM(
    'cash',
    'nequi',
    'daviplata',
    'transfer',
    'card'
) NOT NULL DEFAULT 'cash';

ALTER TABLE payments
ADD COLUMN amount_received DECIMAL(10,2) NULL AFTER amount;

ALTER TABLE payments
ADD COLUMN change_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER amount_received;
