<?php
/**
 * Permisos por rol — MOKANA POS
 * Clave: nombre del módulo (primer segmento de URL)
 * Valor '*' = acceso total
 */
return [
    'administrador' => ['*'],
    'cajero'        => ['home', 'mesas', 'caja', 'pos', 'factura', 'inventario', 'reportes'],
    'mesero'        => ['home', 'mesas', 'factura'],
];
