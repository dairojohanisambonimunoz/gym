<?php
/**
 * Configuración global — MOKANA POS
 * Ajuste URL y credenciales según su entorno XAMPP
 */

define('APP_NAME', 'MOKANA POS');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'local'); // local | production

// URL base (con barra final)
define('URL', 'http://localhost/MOKANA_1/');

// Base de datos MySQL
define('DB_HOST', 'localhost');
define('DB_NAME', 'mokana_pos');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Zona horaria
date_default_timezone_set('America/Bogota');

// Errores (desactivar en producción)
if (APP_ENV === 'local') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
}
