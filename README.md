# MOKANA POS — Sistema integral para restaurante

Sistema de punto de venta (POS) desarrollado en **PHP 8**, **MySQL**, **Bootstrap 5** y arquitectura **MVC**, listo para ejecutar en **XAMPP**.

## Módulos integrados

| Módulo | Ruta | Descripción |
|--------|------|-------------|
| Login | `/login` | Autenticación y sesiones |
| Dashboard | `/home` | Panel con KPIs y accesos rápidos |
| Usuarios | `/usuarios` | CRUD de usuarios y roles (Admin) |
| Mesas | `/mesas` | Mapa de mesas y pedidos |
| POS | `/pos` | Venta directa con carrito |
| Caja | `/caja` | Apertura, cierre, ingresos y egresos |
| Inventario | `/inventario` | Entradas, salidas, ajustes, kardex |
| Facturación | `/factura/termica/{id}` | PDF térmico 58/80 mm (DomPDF) |
| Reportes | `/reportes` | 6 reportes + Excel/PDF |
| Configuración | `/configuracion` | Negocio, impuestos, logo, impresora |

## Requisitos

- PHP 8.0 o superior
- MySQL 5.7+ / MariaDB 10.4+
- Apache con `mod_rewrite`
- Composer
- Extensiones PHP: `pdo_mysql`, `mbstring`, `gd` (recomendado para Excel), `fileinfo`

## Instalación en XAMPP

### 1. Copiar proyecto

Coloque la carpeta en:

```
C:\xampp\htdocs\MOKANA_1\
```

### 2. Base de datos

1. Inicie **Apache** y **MySQL** en el panel de XAMPP.
2. Abra phpMyAdmin: `http://localhost/phpmyadmin`
3. Importe el archivo:

```
database.sql
```

Esto crea la base `mokana_pos`, tablas, datos demo y usuarios.

> Si actualiza una instalación anterior, ejecute también los scripts en `sql/` en orden.

### 3. Dependencias PHP

En la carpeta del proyecto:

```bash
cd C:\xampp\htdocs\MOKANA_1
composer install --ignore-platform-req=ext-gd
```

### 4. Configuración

Edite `config/config.php` si su URL o credenciales difieren:

```php
define('URL', 'http://localhost/MOKANA_1/');
define('DB_HOST', 'localhost');
define('DB_NAME', 'mokana_pos');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 5. Permisos de escritura

La carpeta `uploads/logos/` debe permitir subir el logo del negocio.

### 6. Acceder al sistema

```
http://localhost/MOKANA_1/
```

## Usuarios de prueba

| Usuario | Contraseña | Rol |
|---------|------------|-----|
| admin | admin123 | Administrador (acceso total) |
| cajero | admin123 | Cajero (POS, caja, inventario, reportes) |
| mesero | admin123 | Mesero (mesas, facturas) |

## Arquitectura MVC

```
MOKANA_1/
├── config/          # config.php, database.php, permissions.php
├── core/            # Auth.php (sesiones y roles)
├── controllers/     # Controladores por módulo
├── models/          # Acceso a datos (PDO preparado)
├── views/           # Vistas PHP + Bootstrap 5
├── helpers/         # Exportación Excel/PDF
├── assets/          # CSS y JavaScript
├── uploads/logos/   # Logos subidos
├── sql/             # Migraciones incrementales
├── vendor/          # Composer (DomPDF, PhpSpreadsheet)
├── index.php        # Front controller
└── .htaccess        # URLs amigables
```

## Seguridad

- **PDO** con sentencias preparadas (`ATTR_EMULATE_PREPARES = false`)
- **Sesiones** con cookies `httponly` y regeneración de ID al iniciar sesión
- **Control de roles** centralizado en `core/Auth.php` y `config/permissions.php`
- Validación de entrada en modelos
- Rutas protegidas por módulo (excepto login)

## Flujo operativo típico

1. **Administrador** configura negocio, impuestos e impresora.
2. **Cajero** abre caja → registra ventas en POS o cobra pedidos de mesa.
3. **Mesero** toma pedidos en mesas.
4. Al cobrar: se genera factura PDF térmica, se descuenta inventario y se libera la mesa.
5. **Reportes** exportables a Excel y PDF.

## Impresión térmica

- Configure tipo de impresora y ancho (58 o 80 mm) en **Configuración**.
- Tras cada venta se abre el PDF en `/factura/termica/{id}` para imprimir desde el navegador.

## Soporte

Proyecto educativo/demo — MOKANA POS v1.0.0
