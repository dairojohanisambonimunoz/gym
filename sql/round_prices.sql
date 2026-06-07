-- Redondear precios existentes a enteros (ejecutar una vez en phpMyAdmin)
USE mokana_pos;

UPDATE products
SET sale_price = ROUND(sale_price),
    purchase_price = ROUND(purchase_price);
