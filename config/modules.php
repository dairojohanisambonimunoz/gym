<?php
/**
 * Módulos del sistema — menú y permisos ON/OFF
 * slug = primer segmento de URL / clave de permiso
 */
return [
    'home' => [
        'name'        => 'Dashboard',
        'description' => 'Panel principal y estadísticas',
        'icon'        => 'home',
        'url'         => 'home',
        'menu'        => true,
        'sort'        => 10,
    ],
    'usuarios' => [
        'name'        => 'Usuarios',
        'description' => 'Gestión de usuarios, roles y permisos',
        'icon'        => 'users-cog',
        'url'         => 'usuarios',
        'menu'        => true,
        'sort'        => 20,
    ],
    'mesas' => [
        'name'        => 'Mesas',
        'description' => 'Mesas y pedidos del restaurante',
        'icon'        => 'chair',
        'url'         => 'mesas',
        'menu'        => true,
        'sort'        => 30,
    ],
    'pos' => [
        'name'        => 'POS',
        'description' => 'Punto de venta y cobros rápidos',
        'icon'        => 'cash-register',
        'url'         => 'pos',
        'menu'        => true,
        'sort'        => 40,
    ],
    'caja' => [
        'name'        => 'Caja',
        'description' => 'Apertura, cierre y movimientos de caja',
        'icon'        => 'wallet',
        'url'         => 'caja',
        'menu'        => true,
        'sort'        => 50,
    ],
    'inventario' => [
        'name'        => 'Inventario',
        'description' => 'Productos, stock y kardex',
        'icon'        => 'boxes',
        'url'         => 'inventario',
        'menu'        => true,
        'sort'        => 60,
    ],
    'reportes' => [
        'name'        => 'Reportes',
        'description' => 'Reportes y exportaciones',
        'icon'        => 'chart-bar',
        'url'         => 'reportes',
        'menu'        => true,
        'sort'        => 70,
    ],
    'fiados' => [
        'name'        => 'Fiados',
        'description' => 'Gestión de cuentas por cobrar',
        'icon'        => 'hand-holding-usd',
        'url'         => 'fiados',
        'menu'        => true,
        'sort'        => 75,
    ],
    'configuracion' => [
        'name'        => 'Configuración',
        'description' => 'Datos del negocio y facturación',
        'icon'        => 'cog',
        'url'         => 'configuracion',
        'menu'        => true,
        'sort'        => 80,
    ],
];
