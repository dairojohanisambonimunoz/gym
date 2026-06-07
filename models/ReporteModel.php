<?php

class ReporteModel {
    public const REPORT_TYPES = [
        'ventas_dia'     => 'Ventas por día',
        'ventas_mes'     => 'Ventas por mes',
        'productos'      => 'Productos más vendidos',
        'usuarios'       => 'Ventas por usuario',
        'caja'           => 'Movimientos de caja',
        'inventario'     => 'Inventario'
    ];

    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function isValidType($type) {
        return isset(self::REPORT_TYPES[$type]);
    }

    public function getTypeLabel($type) {
        return self::REPORT_TYPES[$type] ?? $type;
    }

    public function getConfiguration() {
        $query = "SELECT company_name, currency_symbol FROM configuration ORDER BY id ASC LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $config = $stmt->fetch(PDO::FETCH_ASSOC);

        return $config ?: ['company_name' => APP_NAME, 'currency_symbol' => '$'];
    }

    public function getUsers() {
        $query = "SELECT id, full_name FROM users WHERE status = 1 ORDER BY full_name ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{rows: array, summary: array, columns: array}
     */
    public function getReportData($type, array $filters) {
        switch ($type) {
            case 'ventas_dia':
                return $this->buildVentasPorDia($filters);
            case 'ventas_mes':
                return $this->buildVentasPorMes($filters);
            case 'productos':
                return $this->buildProductosMasVendidos($filters);
            case 'usuarios':
                return $this->buildVentasPorUsuario($filters);
            case 'caja':
                return $this->buildMovimientosCaja($filters);
            case 'inventario':
                return $this->buildInventario($filters);
            default:
                return ['rows' => [], 'summary' => [], 'columns' => []];
        }
    }

    private function buildVentasPorDia(array $filters) {
        $from = $filters['date_from'];
        $to = $filters['date_to'];

        $query = "SELECT DATE(p.created_at) AS fecha,
                         COUNT(DISTINCT p.sale_id) AS num_ventas,
                         COALESCE(SUM(p.amount * (s.subtotal / s.total)), 0) AS subtotal,
                         COALESCE(SUM(p.amount * (s.tax / s.total)), 0) AS impuesto,
                         COALESCE(SUM(p.amount), 0) AS total
                  FROM payments p
                  INNER JOIN sales s ON s.id = p.sale_id
                  WHERE DATE(p.created_at) BETWEEN :date_from AND :date_to
                  GROUP BY DATE(p.created_at)
                  ORDER BY fecha ASC";

        $rows = $this->fetchAll($query, [':date_from' => $from, ':date_to' => $to]);

        $summary = $this->sumSalesRows($rows);

        return [
            'columns' => [
                ['key' => 'fecha', 'label' => 'Fecha', 'format' => 'date'],
                ['key' => 'num_ventas', 'label' => 'Ventas', 'format' => 'int'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'format' => 'money'],
                ['key' => 'impuesto', 'label' => 'Impuesto', 'format' => 'money'],
                ['key' => 'total', 'label' => 'Total', 'format' => 'money']
            ],
            'rows'    => $rows,
            'summary' => $summary
        ];
    }

    private function buildVentasPorMes(array $filters) {
        $year = (int) ($filters['year'] ?? date('Y'));

        $query = "SELECT YEAR(p.created_at) AS anio,
                         MONTH(p.created_at) AS mes_num,
                         DATE_FORMAT(p.created_at, '%Y-%m') AS periodo,
                         DATE_FORMAT(p.created_at, '%M %Y') AS mes_nombre,
                         COUNT(DISTINCT p.sale_id) AS num_ventas,
                         COALESCE(SUM(p.amount * (s.subtotal / s.total)), 0) AS subtotal,
                         COALESCE(SUM(p.amount * (s.tax / s.total)), 0) AS impuesto,
                         COALESCE(SUM(p.amount), 0) AS total
                  FROM payments p
                  INNER JOIN sales s ON s.id = p.sale_id
                  WHERE YEAR(p.created_at) = :year
                  GROUP BY YEAR(p.created_at), MONTH(p.created_at)
                  ORDER BY mes_num ASC";

        $rows = $this->fetchAll($query, [':year' => $year]);

        foreach ($rows as &$row) {
            $row['mes_nombre'] = $this->spanishMonth((int) $row['mes_num']) . ' ' . $row['anio'];
        }

        return [
            'columns' => [
                ['key' => 'mes_nombre', 'label' => 'Mes', 'format' => 'text'],
                ['key' => 'num_ventas', 'label' => 'Ventas', 'format' => 'int'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'format' => 'money'],
                ['key' => 'impuesto', 'label' => 'Impuesto', 'format' => 'money'],
                ['key' => 'total', 'label' => 'Total', 'format' => 'money']
            ],
            'rows'    => $rows,
            'summary' => $this->sumSalesRows($rows)
        ];
    }

    private function buildProductosMasVendidos(array $filters) {
        $from = $filters['date_from'];
        $to = $filters['date_to'];
        $limit = (int) ($filters['limit'] ?? 50);

        $query = "SELECT p.sku, p.name AS producto, c.name AS categoria,
                         SUM(sd.quantity) AS cantidad,
                         COALESCE(SUM(sd.total), 0) AS total_vendido
                  FROM sale_details sd
                  INNER JOIN sales s ON s.id = sd.sale_id
                  INNER JOIN products p ON p.id = sd.product_id
                  INNER JOIN categories c ON c.id = p.category_id
                  WHERE s.status = 'paid'
                  AND DATE(s.created_at) BETWEEN :date_from AND :date_to
                  GROUP BY sd.product_id
                  ORDER BY cantidad DESC
                  LIMIT " . max(1, min($limit, 200));

        $rows = $this->fetchAll($query, [':date_from' => $from, ':date_to' => $to]);

        $totalQty = 0;
        $totalAmount = 0;
        foreach ($rows as $row) {
            $totalQty += (int) $row['cantidad'];
            $totalAmount += (float) $row['total_vendido'];
        }

        return [
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU', 'format' => 'text'],
                ['key' => 'producto', 'label' => 'Producto', 'format' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'format' => 'text'],
                ['key' => 'cantidad', 'label' => 'Cantidad', 'format' => 'int'],
                ['key' => 'total_vendido', 'label' => 'Total vendido', 'format' => 'money']
            ],
            'rows'    => $rows,
            'summary' => [
                'total_registros' => count($rows),
                'total_cantidad'  => $totalQty,
                'total_monto'     => round_money($totalAmount)
            ]
        ];
    }

    private function buildVentasPorUsuario(array $filters) {
        $from = $filters['date_from'];
        $to = $filters['date_to'];
        $params = [':date_from' => $from, ':date_to' => $to];

        $query = "SELECT u.full_name AS usuario,
                         COUNT(DISTINCT p.sale_id) AS num_ventas,
                         COALESCE(SUM(p.amount * (s.subtotal / s.total)), 0) AS subtotal,
                         COALESCE(SUM(p.amount * (s.tax / s.total)), 0) AS impuesto,
                         COALESCE(SUM(p.amount), 0) AS total
                  FROM payments p
                  INNER JOIN sales s ON s.id = p.sale_id
                  INNER JOIN users u ON u.id = s.user_id
                  WHERE DATE(p.created_at) BETWEEN :date_from AND :date_to";

        if (!empty($filters['user_id'])) {
            $query .= " AND s.user_id = :user_id";
            $params[':user_id'] = (int) $filters['user_id'];
        }

        $query .= " GROUP BY s.user_id ORDER BY total DESC";

        $rows = $this->fetchAll($query, $params);

        return [
            'columns' => [
                ['key' => 'usuario', 'label' => 'Usuario', 'format' => 'text'],
                ['key' => 'num_ventas', 'label' => 'Ventas', 'format' => 'int'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'format' => 'money'],
                ['key' => 'impuesto', 'label' => 'Impuesto', 'format' => 'money'],
                ['key' => 'total', 'label' => 'Total', 'format' => 'money']
            ],
            'rows'    => $rows,
            'summary' => $this->sumSalesRows($rows)
        ];
    }

    private function buildMovimientosCaja(array $filters) {
        $from = $filters['date_from'];
        $to = $filters['date_to'];

        $query = "SELECT cm.created_at AS fecha,
                         u.full_name AS usuario,
                         cm.type AS tipo,
                         cm.amount AS monto,
                         cm.description AS descripcion
                  FROM cash_movements cm
                  INNER JOIN users u ON u.id = cm.user_id
                  WHERE DATE(cm.created_at) BETWEEN :date_from AND :date_to
                  ORDER BY cm.created_at DESC";

        $rows = $this->fetchAll($query, [':date_from' => $from, ':date_to' => $to]);

        $labels = [
            'opening' => 'Apertura',
            'closing' => 'Cierre',
            'income'  => 'Ingreso',
            'expense' => 'Egreso'
        ];

        $totals = ['opening' => 0, 'closing' => 0, 'income' => 0, 'expense' => 0];

        foreach ($rows as &$row) {
            $row['tipo_label'] = $labels[$row['tipo']] ?? $row['tipo'];
            $tipo = $row['tipo'];
            if (isset($totals[$tipo])) {
                $totals[$tipo] += (float) $row['monto'];
            }
        }

        return [
            'columns' => [
                ['key' => 'fecha', 'label' => 'Fecha', 'format' => 'datetime'],
                ['key' => 'usuario', 'label' => 'Usuario', 'format' => 'text'],
                ['key' => 'tipo_label', 'label' => 'Tipo', 'format' => 'text'],
                ['key' => 'monto', 'label' => 'Monto', 'format' => 'money'],
                ['key' => 'descripcion', 'label' => 'Descripción', 'format' => 'text']
            ],
            'rows'    => $rows,
            'summary' => [
                'total_movimientos' => count($rows),
                'total_aperturas'   => round_money($totals['opening']),
                'total_cierres'     => round_money($totals['closing']),
                'total_ingresos'    => round_money($totals['income']),
                'total_egresos'     => round_money($totals['expense'])
            ]
        ];
    }

    private function buildInventario(array $filters) {
        $search = trim($filters['q'] ?? '');
        $onlyLow = !empty($filters['solo_bajo']);

        $query = "SELECT p.sku, p.name AS producto, c.name AS categoria,
                         COALESCE(i.stock_qty, 0) AS stock,
                         COALESCE(i.min_stock, 5) AS stock_minimo,
                         CASE WHEN COALESCE(i.stock_qty, 0) <= COALESCE(i.min_stock, 5)
                              THEN 'Bajo' ELSE 'OK' END AS estado
                  FROM products p
                  INNER JOIN categories c ON c.id = p.category_id
                  LEFT JOIN inventory i ON i.product_id = p.id
                  WHERE p.status = 1";

        $params = [];

        if ($search !== '') {
            $query .= " AND (p.name LIKE :search OR p.sku LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($onlyLow) {
            $query .= " AND COALESCE(i.stock_qty, 0) <= COALESCE(i.min_stock, 5)";
        }

        $query .= " ORDER BY c.name ASC, p.name ASC";

        $rows = $this->fetchAll($query, $params);

        $lowCount = 0;
        $totalStock = 0;
        foreach ($rows as $row) {
            $totalStock += (int) $row['stock'];
            if ($row['estado'] === 'Bajo') {
                $lowCount++;
            }
        }

        return [
            'columns' => [
                ['key' => 'sku', 'label' => 'SKU', 'format' => 'text'],
                ['key' => 'producto', 'label' => 'Producto', 'format' => 'text'],
                ['key' => 'categoria', 'label' => 'Categoría', 'format' => 'text'],
                ['key' => 'stock', 'label' => 'Stock', 'format' => 'int'],
                ['key' => 'stock_minimo', 'label' => 'Mínimo', 'format' => 'int'],
                ['key' => 'estado', 'label' => 'Estado', 'format' => 'text']
            ],
            'rows'    => $rows,
            'summary' => [
                'total_productos' => count($rows),
                'stock_bajo'      => $lowCount,
                'unidades_totales' => $totalStock
            ]
        ];
    }

    public function getDefaultFilters($type) {
        $today = date('Y-m-d');
        $firstDayMonth = date('Y-m-01');

        $filters = [
            'date_from' => $firstDayMonth,
            'date_to'   => $today,
            'year'      => (int) date('Y'),
            'user_id'   => '',
            'limit'     => 20,
            'q'         => '',
            'solo_bajo' => ''
        ];

        if ($type === 'ventas_mes') {
            $filters['date_from'] = date('Y-01-01');
            $filters['date_to'] = date('Y-12-31');
        }

        if ($type === 'inventario') {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        return $filters;
    }

    public function parseFilters($type, array $input) {
        $defaults = $this->getDefaultFilters($type);
        $filters = array_merge($defaults, $input);

        if ($type !== 'inventario' && $type !== 'ventas_mes') {
            if (!empty($filters['date_from']) && !empty($filters['date_to'])
                && $filters['date_from'] > $filters['date_to']) {
                $tmp = $filters['date_from'];
                $filters['date_from'] = $filters['date_to'];
                $filters['date_to'] = $tmp;
            }
        }

        $filters['year'] = (int) ($filters['year'] ?? date('Y'));
        $filters['limit'] = max(5, min(200, (int) ($filters['limit'] ?? 20)));

        return $filters;
    }

    private function sumSalesRows(array $rows) {
        $summary = [
            'total_registros' => count($rows),
            'total_ventas'    => 0,
            'subtotal'        => 0,
            'impuesto'        => 0,
            'total'           => 0
        ];

        foreach ($rows as $row) {
            $summary['total_ventas'] += (int) ($row['num_ventas'] ?? 0);
            $summary['subtotal'] += (float) ($row['subtotal'] ?? 0);
            $summary['impuesto'] += (float) ($row['impuesto'] ?? 0);
            $summary['total'] += (float) ($row['total'] ?? 0);
        }

        $summary['subtotal'] = round_money($summary['subtotal']);
        $summary['impuesto'] = round_money($summary['impuesto']);
        $summary['total'] = round_money($summary['total']);

        return $summary;
    }

    private function fetchAll($query, array $params) {
        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function spanishMonth($month) {
        $months = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];
        return $months[$month] ?? '';
    }
}
