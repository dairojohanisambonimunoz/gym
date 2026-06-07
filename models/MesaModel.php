<?php

class MesaModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    /**
     * Obtiene todas las mesas activas con información de pedidos pendientes
     */
    public function getAllWithOrders() {
        $query = "SELECT rt.*,
                         s.id AS sale_id,
                         s.total AS order_total,
                         s.created_at AS order_started,
                         (SELECT COUNT(*) FROM sale_details sd WHERE sd.sale_id = s.id) AS items_count
                  FROM restaurant_tables rt
                  LEFT JOIN sales s ON s.table_id = rt.id AND s.status = 'pending'
                  WHERE rt.active = 1
                  ORDER BY rt.location ASC, rt.number ASC";

        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $mesas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($mesas as &$mesa) {
            $mesa['display_status'] = $this->resolveDisplayStatus($mesa);
            $mesa['status_label'] = $this->getStatusLabel($mesa['display_status']);
        }
        unset($mesa);

        return $mesas;
    }

    public function getById($id) {
        $query = "SELECT rt.*,
                         s.id AS sale_id,
                         s.total AS order_total
                  FROM restaurant_tables rt
                  LEFT JOIN sales s ON s.table_id = rt.id AND s.status = 'pending'
                  WHERE rt.id = :id AND rt.active = 1
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $mesa = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($mesa) {
            $mesa['display_status'] = $this->resolveDisplayStatus($mesa);
            $mesa['status_label'] = $this->getStatusLabel($mesa['display_status']);
        }

        return $mesa;
    }

    public function updateStatus($id, $status) {
        $allowed = ['available', 'occupied', 'reserved'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }

        $query = "UPDATE restaurant_tables SET status = :status WHERE id = :id AND active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Sincroniza el estado de la mesa según pedidos pendientes
     */
    public function syncStatusFromOrders($tableId) {
        $query = "SELECT COUNT(*) AS total
                  FROM sales
                  WHERE table_id = :table_id AND status = 'pending'";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $newStatus = ((int) ($result['total'] ?? 0) > 0) ? 'occupied' : 'available';

        return $this->updateStatus($tableId, $newStatus);
    }

    public function getLocations() {
        $query = "SELECT DISTINCT location FROM restaurant_tables WHERE active = 1 ORDER BY location ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getAll() {
        $query = "SELECT * FROM restaurant_tables WHERE active = 1 ORDER BY number ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $query = "INSERT INTO restaurant_tables (number, capacity, location, status, active)
                  VALUES (:number, :capacity, :location, 'available', 1)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':number', $data['number'], PDO::PARAM_STR);
        $stmt->bindParam(':capacity', $data['capacity'], PDO::PARAM_INT);
        $stmt->bindParam(':location', $data['location'], PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $query = "UPDATE restaurant_tables SET number = :number, capacity = :capacity, location = :location
                  WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':number', $data['number'], PDO::PARAM_STR);
        $stmt->bindParam(':capacity', $data['capacity'], PDO::PARAM_INT);
        $stmt->bindParam(':location', $data['location'], PDO::PARAM_STR);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function delete($id) {
        // Soft delete
        $query = "UPDATE restaurant_tables SET active = 0 WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    private function resolveDisplayStatus(array $mesa) {
        if (!empty($mesa['sale_id'])) {
            return 'occupied';
        }

        if ($mesa['status'] === 'reserved') {
            return 'reserved';
        }

        if ($mesa['status'] === 'occupied') {
            return 'occupied';
        }

        return 'available';
    }

    private function getStatusLabel($status) {
        $labels = [
            'available' => 'Libre',
            'occupied'  => 'Ocupada',
            'reserved'  => 'Reservada'
        ];

        return $labels[$status] ?? 'Libre';
    }
}
