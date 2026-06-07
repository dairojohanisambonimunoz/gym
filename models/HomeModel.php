<?php

class HomeModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    /**
     * Obtiene el total de pagos recibidos el día actual (ventas + cobro de fiados)
     */
    public function getDailySales() {
        $query = "SELECT SUM(amount) as total FROM payments WHERE DATE(created_at) = CURDATE()";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }

    /**
     * Obtiene el total de pagos recibidos en el mes actual
     */
    public function getMonthlySales() {
        $query = "SELECT SUM(amount) as total FROM payments WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }

    /**
     * Obtiene el conteo de mesas por estado (considerando pedidos pendientes)
     */
    public function getTableStats() {
        $query = "SELECT rt.id, rt.status,
                         (SELECT COUNT(*) FROM sales s
                          WHERE s.table_id = rt.id AND s.status = 'pending') AS pending_orders
                  FROM restaurant_tables rt
                  WHERE rt.active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $occupied = 0;
        $available = 0;

        foreach ($rows as $row) {
            if ((int) $row['pending_orders'] > 0 || $row['status'] === 'occupied') {
                $occupied++;
            } elseif ($row['status'] === 'available') {
                $available++;
            }
        }

        return [
            'occupied' => $occupied,
            'available' => $available
        ];
    }

    /**
     * Obtiene los 5 productos más vendidos
     */
    public function getTopProducts() {
        $query = "SELECT p.name, SUM(sd.quantity) as total_sold 
                  FROM sale_details sd
                  JOIN products p ON sd.product_id = p.id
                  GROUP BY sd.product_id
                  ORDER BY total_sold DESC
                  LIMIT 5";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Estado global de la caja (último movimiento del sistema)
     */
    public function getCashStatus($userId = null) {
        $cajaModel = new CajaModel();
        return $cajaModel->getStatusLabel();
    }

    /**
     * Obtiene datos de ventas de los últimos 7 días para el gráfico
     */
    public function getLowStockProducts($limit = 5) {
        $inventarioModel = new InventarioModel();
        return $inventarioModel->getLowStockProducts($limit);
    }

    public function countLowStockProducts() {
        $inventarioModel = new InventarioModel();
        return $inventarioModel->countLowStockProducts();
    }

    public function getSalesLastWeek() {
        $query = "SELECT DATE(created_at) as date, SUM(total) as total 
                  FROM sales 
                  WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND status = 'paid'
                  GROUP BY DATE(created_at) 
                  ORDER BY date ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
