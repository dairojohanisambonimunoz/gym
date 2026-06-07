-- MOKANA POS BACKUP
-- Fecha: 2026-06-04 21:56:03

SET FOREIGN_KEY_CHECKS = 0;



CREATE TABLE `cash_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('opening','closing','income','expense') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `cash_movements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cash_movements VALUES("1","1","opening","2000.00","Apertura de caja","2026-06-03 15:06:38");


CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO categories VALUES("1","Entradas",NULL,"1","2026-06-03 14:08:41","2026-06-03 14:08:41");
INSERT INTO categories VALUES("2","Platos Fuertes",NULL,"1","2026-06-03 14:08:41","2026-06-03 14:08:41");
INSERT INTO categories VALUES("3","Bebidas",NULL,"1","2026-06-03 14:08:41","2026-06-03 14:08:41");
INSERT INTO categories VALUES("4","Postres",NULL,"1","2026-06-03 14:08:41","2026-06-03 14:08:41");


CREATE TABLE `configuration` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(150) NOT NULL,
  `tax_id` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `currency_symbol` varchar(5) DEFAULT '$',
  `tax_percentage` decimal(5,2) DEFAULT 0.00,
  `tax_name` varchar(50) DEFAULT 'IVA',
  `tax_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `logo` varchar(255) DEFAULT NULL,
  `thermal_printer_name` varchar(100) DEFAULT NULL,
  `thermal_printer_type` enum('none','network','usb','windows') NOT NULL DEFAULT 'none',
  `thermal_printer_address` varchar(255) DEFAULT NULL,
  `paper_width_mm` int(11) NOT NULL DEFAULT 80,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO configuration VALUES("1","MOKANA RESTAURANTE","123456789","Calle Principal #123","555-0123","contacto@mokana.com","$","0.00","IVA","0",NULL,NULL,"none",NULL,"80","1","2026-06-04 21:31:00","2026-06-03 14:57:31");


CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `document_type` enum('DNI','RUC','Passport','Other') DEFAULT 'DNI',
  `document_number` varchar(20) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `max_credit` decimal(10,2) DEFAULT 0.00,
  `current_debt` decimal(10,2) DEFAULT 0.00,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_number` (`document_number`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO customers VALUES("1","DNI","12345678","Cliente de Confianza",NULL,"555-1111",NULL,"0.00","1000.00","1","2026-06-03 19:09:46","2026-06-04 21:30:12");
INSERT INTO customers VALUES("2","DNI","900800700-1","Empresa Aliada SAS",NULL,"555-2222",NULL,"0.00","0.00","1","2026-06-03 19:09:46","2026-06-03 19:09:46");
INSERT INTO customers VALUES("3","DNI","10203040","Juan Pérez",NULL,"555-3333",NULL,"0.00","0.00","1","2026-06-03 19:09:46","2026-06-04 21:26:29");
INSERT INTO customers VALUES("4","DNI","1082779951","Dairo Johani Samboni",NULL,"3167088972",NULL,"0.00","17000.00","1","2026-06-04 21:42:14","2026-06-04 21:42:19");


CREATE TABLE `inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `min_stock` int(11) DEFAULT 5,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_id` (`product_id`),
  CONSTRAINT `inventory_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO inventory VALUES("1","1","99","10","2026-06-03 18:58:48");
INSERT INTO inventory VALUES("2","2","100","10","2026-06-03 14:27:16");
INSERT INTO inventory VALUES("3","3","100","10","2026-06-03 14:27:16");
INSERT INTO inventory VALUES("4","4","100","10","2026-06-03 14:27:16");
INSERT INTO inventory VALUES("5","5","99","10","2026-06-03 18:58:48");
INSERT INTO inventory VALUES("6","6","100","10","2026-06-03 14:27:16");
INSERT INTO inventory VALUES("7","7","100","10","2026-06-03 14:27:16");
INSERT INTO inventory VALUES("8","8","98","10","2026-06-03 15:07:15");
INSERT INTO inventory VALUES("9","9","100","10","2026-06-03 14:27:16");
INSERT INTO inventory VALUES("10","10","100","10","2026-06-03 14:27:16");


CREATE TABLE `inventory_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `movement_type` enum('entry','exit','adjustment','sale') NOT NULL,
  `quantity` int(11) NOT NULL COMMENT 'Cantidad del movimiento (siempre positiva)',
  `stock_before` int(11) NOT NULL,
  `stock_after` int(11) NOT NULL,
  `reference_type` varchar(30) DEFAULT NULL COMMENT 'sale, manual',
  `reference_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_movements_product` (`product_id`),
  KEY `idx_movements_type` (`movement_type`),
  KEY `idx_movements_created` (`created_at`),
  KEY `idx_movements_sale` (`reference_type`,`reference_id`),
  CONSTRAINT `inventory_movements_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `inventory_movements_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO inventory_movements VALUES("1","8","1","sale","2","100","98","sale","2","Venta #2","2026-06-03 15:07:15");
INSERT INTO inventory_movements VALUES("2","5","1","sale","1","100","99","sale","6","Venta #6","2026-06-03 18:58:48");
INSERT INTO inventory_movements VALUES("3","1","1","sale","1","100","99","sale","6","Venta #6","2026-06-03 18:58:48");


CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `payment_method` enum('cash','nequi','daviplata','transfer','card') NOT NULL DEFAULT 'cash',
  `amount` decimal(10,2) NOT NULL,
  `amount_received` decimal(10,2) DEFAULT NULL,
  `change_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `transaction_reference` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `sale_id` (`sale_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO payments VALUES("1","2","cash","9.28","10.00","0.72",NULL,"2026-06-03 15:07:15");
INSERT INTO payments VALUES("2","6","nequi","30160.00","30160.00","0.00",NULL,"2026-06-03 18:58:48");
INSERT INTO payments VALUES("3","7","cash","12760.00","10000.00","-2760.00","","2026-06-04 21:26:29");
INSERT INTO payments VALUES("4","8","cash","18720.00","18720.00","0.00","","2026-06-04 21:30:12");


CREATE TABLE `permission_audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `target_user_id` int(11) NOT NULL,
  `changed_by_user_id` int(11) NOT NULL,
  `permission_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_pal_changed_by` (`changed_by_user_id`),
  KEY `fk_pal_permission` (`permission_id`),
  KEY `idx_pal_target` (`target_user_id`),
  KEY `idx_pal_created` (`created_at`),
  CONSTRAINT `fk_pal_changed_by` FOREIGN KEY (`changed_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pal_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pal_target` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO permission_audit_log VALUES("1","2","1",NULL,"user_created","{\"username\":\"isa\",\"role_id\":1}","2026-06-03 18:26:40");
INSERT INTO permission_audit_log VALUES("2","3","1","4","permission_toggle","{\"slug\":\"pos\",\"before\":\"off\",\"after\":\"on\"}","2026-06-03 18:29:03");
INSERT INTO permission_audit_log VALUES("3","3","1",NULL,"user_created","{\"username\":\"Dairo\",\"role_id\":3}","2026-06-03 18:29:03");


CREATE TABLE `permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'circle',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `show_in_menu` tinyint(1) NOT NULL DEFAULT 1,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO permissions VALUES("1","home","Dashboard","Panel principal y estadísticas","home","10","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("2","usuarios","Usuarios","Gestión de usuarios, roles y permisos","users-cog","20","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("3","mesas","Mesas","Mesas y pedidos del restaurante","chair","30","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("4","pos","POS","Punto de venta y cobros rápidos","cash-register","40","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("5","caja","Caja","Apertura, cierre y movimientos de caja","wallet","50","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("6","inventario","Inventario","Productos, stock y kardex","boxes","60","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("7","reportes","Reportes","Reportes y exportaciones","chart-bar","70","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("8","configuracion","Configuración","Datos del negocio y facturación","cog","80","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("9","factura","Facturación","Impresión de comprobantes","file-invoice","90","0","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO permissions VALUES("10","fiados","Fiados","Gestión de cuentas por cobrar","hand-holding-usd","75","1","1","2026-06-04 14:32:47","2026-06-04 14:32:47");


CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `purchase_price` decimal(10,2) DEFAULT 0.00,
  `sale_price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO products VALUES("1","1","ENT001","Nachos con queso","Nachos crujientes con queso fundido","0.00","9000.00",NULL,"1","2026-06-03 14:27:15","2026-06-03 15:23:23");
INSERT INTO products VALUES("2","1","ENT002","Ensalada César","Lechuga romana, crutones y aderezo","0.00","7000.00",NULL,"1","2026-06-03 14:27:16","2026-06-03 15:23:14");
INSERT INTO products VALUES("3","2","PF001","Pasta Alfredo","Pasta cremosa con pollo","0.00","12.50",NULL,"1","2026-06-03 14:27:16","2026-06-03 14:27:16");
INSERT INTO products VALUES("4","2","PF002","Pollo a la plancha","Pollo con arroz y ensalada","0.00","14.00",NULL,"1","2026-06-03 14:27:16","2026-06-03 14:27:16");
INSERT INTO products VALUES("5","2","PF003","Bistec a la parrilla","Corte de res con papas","0.00","17000.00",NULL,"1","2026-06-03 14:27:16","2026-06-03 15:23:36");
INSERT INTO products VALUES("6","3","BEB001","Agua mineral","Botella 500ml","0.00","4000.00",NULL,"1","2026-06-03 14:27:16","2026-06-03 15:16:35");
INSERT INTO products VALUES("7","3","BEB002","Refresco","Lata 350ml","0.00","4000.00",NULL,"1","2026-06-03 14:27:16","2026-06-03 15:23:08");
INSERT INTO products VALUES("8","3","BEB003","Jugo natural","Vaso 400ml","0.00","4000.00",NULL,"1","2026-06-03 14:27:16","2026-06-03 15:23:02");
INSERT INTO products VALUES("9","4","POS001","Flan casero","Postre tradicional","0.00","5.00",NULL,"1","2026-06-03 14:27:16","2026-06-03 14:27:16");
INSERT INTO products VALUES("10","4","POS002","Brownie","Con helado de vainilla","0.00","6.50",NULL,"1","2026-06-03 14:27:16","2026-06-03 14:27:16");


CREATE TABLE `restaurant_tables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `number` varchar(10) NOT NULL,
  `capacity` int(11) DEFAULT 4,
  `location` varchar(50) DEFAULT NULL COMMENT 'Terraza, Salon Principal, etc',
  `status` enum('available','occupied','reserved','maintenance') DEFAULT 'available',
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `number` (`number`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO restaurant_tables VALUES("1","Mesa 1","2","Salón","available","1","2026-06-03 14:08:41","2026-06-03 15:06:15");
INSERT INTO restaurant_tables VALUES("2","Mesa 2","4","Salón","available","1","2026-06-03 14:08:41","2026-06-03 18:15:24");
INSERT INTO restaurant_tables VALUES("3","Mesa 3","6","Terraza","occupied","1","2026-06-03 14:08:41","2026-06-03 15:36:05");
INSERT INTO restaurant_tables VALUES("4","Mesa 4","4","Terraza","available","1","2026-06-03 14:08:41","2026-06-03 14:08:41");
INSERT INTO restaurant_tables VALUES("5","Barra1","4","Pasillo","available","1","2026-06-03 18:48:57","2026-06-03 18:48:57");


CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `is_granted` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `fk_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO role_permissions VALUES("1","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","2","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","3","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","4","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","5","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","6","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","7","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","8","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","9","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("1","10","1","2026-06-04 14:32:47","2026-06-04 14:32:47");
INSERT INTO role_permissions VALUES("2","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("2","3","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("2","4","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("2","5","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("2","6","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("2","7","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("2","9","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("3","1","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("3","3","1","2026-06-03 15:49:58","2026-06-03 15:49:58");
INSERT INTO role_permissions VALUES("3","9","1","2026-06-03 15:49:58","2026-06-03 15:49:58");


CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1 COMMENT '1: Activo, 0: Inactivo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_system` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1: rol del sistema, no eliminable',
  `is_custom` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1: rol creado por el usuario',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `uk_roles_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO roles VALUES("1","Administrador","administrador","Control total del sistema","1","2026-06-03 14:08:41","2026-06-03 15:49:58","1","0");
INSERT INTO roles VALUES("2","Cajero","cajero","Gestión de cobros y caja","1","2026-06-03 14:08:41","2026-06-03 15:49:58","1","0");
INSERT INTO roles VALUES("3","Mesero","mesero","Gestión de pedidos y mesas","1","2026-06-03 14:08:41","2026-06-03 15:49:58","1","0");


CREATE TABLE `sale_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL COMMENT 'Precio al momento de la venta',
  `total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_id` (`sale_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `sale_details_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_details_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO sale_details VALUES("1","1","6","1","2.00","2.00");
INSERT INTO sale_details VALUES("2","1","8","1","4.00","4.00");
INSERT INTO sale_details VALUES("3","2","8","2","4.00","8.00");
INSERT INTO sale_details VALUES("4","3","6","2","4000.00","8000.00");
INSERT INTO sale_details VALUES("5","3","5","2","17000.00","34000.00");
INSERT INTO sale_details VALUES("6","6","5","1","17000.00","17000.00");
INSERT INTO sale_details VALUES("7","6","1","1","9000.00","9000.00");
INSERT INTO sale_details VALUES("8","7","2","1","7000.00","7000.00");
INSERT INTO sale_details VALUES("9","7","7","1","4000.00","4000.00");
INSERT INTO sale_details VALUES("10","8","5","1","17000.00","17000.00");
INSERT INTO sale_details VALUES("11","9","5","1","17000.00","17000.00");


CREATE TABLE `sales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'Vendedor/Mesero',
  `customer_id` int(11) DEFAULT NULL,
  `table_id` int(11) DEFAULT NULL,
  `invoice_number` varchar(20) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `status` enum('pending','paid','cancelled','partially_paid','credit') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `user_id` (`user_id`),
  KEY `customer_id` (`customer_id`),
  KEY `table_id` (`table_id`),
  CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_ibfk_3` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO sales VALUES("1","1",NULL,"1",NULL,"6.00","0.96","6.96","cancelled",NULL,"2026-06-03 15:05:45","2026-06-03 15:06:15");
INSERT INTO sales VALUES("2","1",NULL,"2","FAC-20260603-0001","8.00","1.28","9.28","paid",NULL,"2026-06-03 15:05:58","2026-06-03 15:07:15");
INSERT INTO sales VALUES("3","1",NULL,"2",NULL,"42000.00","6720.00","48720.00","cancelled",NULL,"2026-06-03 15:31:38","2026-06-03 18:15:24");
INSERT INTO sales VALUES("4","1",NULL,"3",NULL,"0.00","0.00","0.00","cancelled",NULL,"2026-06-03 15:32:22","2026-06-03 15:32:32");
INSERT INTO sales VALUES("5","1",NULL,"3",NULL,"0.00","0.00","0.00","pending",NULL,"2026-06-03 15:36:05","2026-06-03 15:36:05");
INSERT INTO sales VALUES("6","1",NULL,NULL,"FAC-20260603-0002","26000.00","4160.00","30160.00","paid","","2026-06-03 18:58:48","2026-06-03 18:58:48");
INSERT INTO sales VALUES("7","1","3",NULL,"POS-20260604-0001","11000.00","1760.00","12760.00","paid","prueba 1","2026-06-04 14:37:28","2026-06-04 21:26:29");
INSERT INTO sales VALUES("8","1","1",NULL,"POS-20260604-0002","17000.00","2720.00","19720.00","partially_paid","","2026-06-04 21:29:34","2026-06-04 21:30:11");
INSERT INTO sales VALUES("9","1","4",NULL,"POS-20260604-0003","17000.00","0.00","17000.00","credit","","2026-06-04 21:42:19","2026-06-04 21:42:19");


CREATE TABLE `user_permissions` (
  `user_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL,
  `is_granted` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`,`permission_id`),
  KEY `fk_up_permission` (`permission_id`),
  CONSTRAINT `fk_up_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_up_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO user_permissions VALUES("1","1","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","2","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","3","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","4","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","5","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","6","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","7","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","8","1","2026-06-03 18:26:58","2026-06-03 18:26:58");
INSERT INTO user_permissions VALUES("1","10","1","2026-06-04 14:32:47","2026-06-04 14:32:47");
INSERT INTO user_permissions VALUES("2","1","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","2","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","3","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","4","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","5","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","6","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","7","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","8","1","2026-06-03 18:26:40","2026-06-03 18:26:40");
INSERT INTO user_permissions VALUES("2","10","1","2026-06-04 14:32:47","2026-06-04 14:32:47");
INSERT INTO user_permissions VALUES("3","1","1","2026-06-03 18:35:36","2026-06-03 18:35:36");
INSERT INTO user_permissions VALUES("3","2","0","2026-06-03 18:35:36","2026-06-03 18:35:36");
INSERT INTO user_permissions VALUES("3","3","1","2026-06-03 18:35:36","2026-06-03 18:35:36");
INSERT INTO user_permissions VALUES("3","4","1","2026-06-03 18:35:36","2026-06-03 18:35:36");
INSERT INTO user_permissions VALUES("3","5","0","2026-06-03 18:35:36","2026-06-03 18:35:36");
INSERT INTO user_permissions VALUES("3","6","0","2026-06-03 18:35:36","2026-06-03 18:35:36");
INSERT INTO user_permissions VALUES("3","7","0","2026-06-03 18:35:36","2026-06-03 18:35:36");
INSERT INTO user_permissions VALUES("3","8","0","2026-06-03 18:35:36","2026-06-03 18:35:36");


CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `document` varchar(30) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1 COMMENT '1: Activo, 0: Inactivo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO users VALUES("1","1","admin","$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi","Administrador Sistema",NULL,"admin@mokanapos.com",NULL,"1","2026-06-03 14:08:41","2026-06-04 21:24:55","2026-06-04 21:24:55");
INSERT INTO users VALUES("2","1","isa","$2y$10$ScZHJ3o/QoJgB/o0vnFquOUM5RkZtMSULA8x6ceno6yTIZYyETA2.","Isabella Muñoz","100888888","dairojohanisambonimunoz@gmail.com","3167088972","1","2026-06-03 18:26:40","2026-06-03 18:26:40",NULL);
INSERT INTO users VALUES("3","3","Dairo","$2y$10$Rs2Ec7mOGe0Mcfuj3nRjqObm3Fc20FLSPluyi8R.tFTFcmy0NX0/i","Dairo Johani Samboni Muñoz","1082779951",NULL,NULL,"1","2026-06-03 18:29:03","2026-06-03 18:35:49","2026-06-03 18:35:49");

SET FOREIGN_KEY_CHECKS = 1;