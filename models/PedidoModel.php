<?php

class PedidoModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getPendingByTableId($tableId) {
        $query = "SELECT s.*, rt.number AS table_number, rt.location AS table_location
                  FROM sales s
                  INNER JOIN restaurant_tables rt ON rt.id = s.table_id
                  WHERE s.table_id = :table_id AND s.status = 'pending'
                  ORDER BY s.created_at DESC
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getById($saleId) {
        $query = "SELECT s.*, rt.number AS table_number, rt.location AS table_location
                  FROM sales s
                  LEFT JOIN restaurant_tables rt ON rt.id = s.table_id
                  WHERE s.id = :id
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createForTable($tableId, $userId) {
        $existing = $this->getPendingByTableId($tableId);
        if ($existing) {
            return (int) $existing['id'];
        }

        $query = "INSERT INTO sales (user_id, table_id, invoice_number, subtotal, tax, total, status, notes)
                  VALUES (:user_id, :table_id, NULL, 0.00, 0.00, 0.00, 'pending', NULL)";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':table_id', $tableId, PDO::PARAM_INT);

        if (!$stmt->execute()) {
            return false;
        }

        $saleId = (int) $this->db->lastInsertId();

        $mesaModel = new MesaModel();
        $mesaModel->updateStatus($tableId, 'occupied');

        return $saleId;
    }

    public function getDetails($saleId) {
        $query = "SELECT sd.*, p.name AS product_name, p.sku
                  FROM sale_details sd
                  INNER JOIN products p ON p.id = sd.product_id
                  WHERE sd.sale_id = :sale_id
                  ORDER BY sd.id ASC";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addProduct($saleId, $productId, $quantity = 1) {
        $productModel = new ProductModel();
        $product = $productModel->getById($productId);

        if (!$product) {
            return ['success' => false, 'message' => 'Producto no encontrado.'];
        }

        $quantity = max(1, (int) $quantity);

        $query = "SELECT id, quantity FROM sale_details
                  WHERE sale_id = :sale_id AND product_id = :product_id
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $newQty = (int) $existing['quantity'] + $quantity;
            $lineTotal = round_money($newQty * (float) $product['sale_price']);

            $update = "UPDATE sale_details
                       SET quantity = :quantity, price = :price, total = :total
                       WHERE id = :id";

            $stmt = $this->db->prepare($update);
            $stmt->bindParam(':quantity', $newQty, PDO::PARAM_INT);
            $stmt->bindParam(':price', $product['sale_price']);
            $stmt->bindParam(':total', $lineTotal);
            $stmt->bindParam(':id', $existing['id'], PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $lineTotal = round_money($quantity * (float) $product['sale_price']);

            $insert = "INSERT INTO sale_details (sale_id, product_id, quantity, price, total)
                       VALUES (:sale_id, :product_id, :quantity, :price, :total)";

            $stmt = $this->db->prepare($insert);
            $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindParam(':price', $product['sale_price']);
            $stmt->bindParam(':total', $lineTotal);
            $stmt->execute();
        }

        $this->recalculateTotals($saleId);

        return ['success' => true, 'message' => 'Producto agregado al pedido.'];
    }

    public function updateItemQuantity($detailId, $quantity) {
        $detail = $this->getDetailById($detailId);
        if (!$detail) {
            return ['success' => false, 'message' => 'Detalle no encontrado.'];
        }

        $quantity = (int) $quantity;
        if ($quantity <= 0) {
            return $this->removeItem($detailId);
        }

        $lineTotal = round_money($quantity * (float) $detail['price']);

        $query = "UPDATE sale_details SET quantity = :quantity, total = :total WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':total', $lineTotal);
        $stmt->bindParam(':id', $detailId, PDO::PARAM_INT);
        $stmt->execute();

        $this->recalculateTotals((int) $detail['sale_id']);

        return ['success' => true, 'message' => 'Cantidad actualizada.'];
    }

    public function removeItem($detailId) {
        $detail = $this->getDetailById($detailId);
        if (!$detail) {
            return ['success' => false, 'message' => 'Detalle no encontrado.'];
        }

        $query = "DELETE FROM sale_details WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $detailId, PDO::PARAM_INT);
        $stmt->execute();

        $this->recalculateTotals((int) $detail['sale_id']);

        return ['success' => true, 'message' => 'Producto eliminado del pedido.'];
    }

    public function updateNotes($saleId, $notes) {
        $query = "UPDATE sales SET notes = :notes WHERE id = :id AND status = 'pending'";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':notes', $notes, PDO::PARAM_STR);
        $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function cancel($saleId) {
        $pedido = $this->getById($saleId);
        if (!$pedido || $pedido['status'] !== 'pending') {
            return false;
        }

        $query = "UPDATE sales SET status = 'cancelled' WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);
        $stmt->execute();

        if (!empty($pedido['table_id'])) {
            $mesaModel = new MesaModel();
            $mesaModel->syncStatusFromOrders((int) $pedido['table_id']);
        }

        return true;
    }

    public function getConfiguration() {
        $query = "SELECT currency_symbol, tax_percentage, tax_enabled, tax_name
                  FROM configuration ORDER BY is_primary DESC, id ASC LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $config = $stmt->fetch(PDO::FETCH_ASSOC);

        return $config ?: ['currency_symbol' => '$', 'tax_percentage' => 0];
    }

    private function getDetailById($detailId) {
        $query = "SELECT * FROM sale_details WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $detailId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function recalculateTotals($saleId) {
        $query = "SELECT COALESCE(SUM(total), 0) AS subtotal FROM sale_details WHERE sale_id = :sale_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $subtotal = (float) ($result['subtotal'] ?? 0);
        $config = $this->getConfiguration();
        $taxRate = ConfiguracionModel::getEffectiveTaxRate($config);
        $tax = round_money($subtotal * ($taxRate / 100));
        $total = round_money($subtotal + $tax);

        $update = "UPDATE sales SET subtotal = :subtotal, tax = :tax, total = :total WHERE id = :id";
        $stmt = $this->db->prepare($update);
        $stmt->bindParam(':subtotal', $subtotal);
        $stmt->bindParam(':tax', $tax);
        $stmt->bindParam(':total', $total);
        $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'currency_symbol' => $config['currency_symbol'] ?? '$'
        ];
    }

    public function getTotals($saleId) {
        $pedido = $this->getById($saleId);
        $config = $this->getConfiguration();

        return [
            'subtotal' => (float) ($pedido['subtotal'] ?? 0),
            'tax' => (float) ($pedido['tax'] ?? 0),
            'total' => (float) ($pedido['total'] ?? 0),
            'currency_symbol' => $config['currency_symbol'] ?? '$',
            'tax_percentage' => (float) ($config['tax_percentage'] ?? 0)
        ];
    }
}
