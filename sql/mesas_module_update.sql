-- Actualización para módulo de mesas (ejecutar si ya importó database.sql antes)
USE mokana_pos;

-- Productos de ejemplo (omitir si ya existen)
INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 1, 'ENT001', 'Nachos con queso', 'Nachos crujientes con queso fundido', 8.50
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'ENT001');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 1, 'ENT002', 'Ensalada César', 'Lechuga romana, crutones y aderezo', 7.00
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'ENT002');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 2, 'PF001', 'Pasta Alfredo', 'Pasta cremosa con pollo', 12.50
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'PF001');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 2, 'PF002', 'Pollo a la plancha', 'Pollo con arroz y ensalada', 14.00
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'PF002');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 2, 'PF003', 'Bistec a la parrilla', 'Corte de res con papas', 16.50
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'PF003');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 3, 'BEB001', 'Agua mineral', 'Botella 500ml', 2.00
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'BEB001');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 3, 'BEB002', 'Refresco', 'Lata 350ml', 3.50
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'BEB002');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 3, 'BEB003', 'Jugo natural', 'Vaso 400ml', 4.00
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'BEB003');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 4, 'POS001', 'Flan casero', 'Postre tradicional', 5.00
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'POS001');

INSERT INTO products (category_id, sku, name, description, sale_price)
SELECT 4, 'POS002', 'Brownie', 'Con helado de vainilla', 6.50
WHERE NOT EXISTS (SELECT 1 FROM products WHERE sku = 'POS002');

INSERT INTO inventory (product_id, stock_qty, min_stock)
SELECT p.id, 100, 10
FROM products p
LEFT JOIN inventory i ON i.product_id = p.id
WHERE i.id IS NULL;

-- Ejemplo de mesa reservada
UPDATE restaurant_tables SET status = 'reserved' WHERE number = 'Mesa 3' AND status = 'available';
