<?php

class PosModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getConfiguration() {
        $query = "SELECT company_name, currency_symbol, tax_percentage, tax_enabled, logo
                  FROM configuration ORDER BY is_primary DESC, id ASC LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $config = $stmt->fetch(PDO::FETCH_ASSOC);

        return $config ?: [
            'company_name'    => APP_NAME,
            'currency_symbol' => '$',
            'tax_percentage'  => 0
        ];
    }

    /**
     * Registra una venta desde el carrito del POS
     */
    public function createSale($userId, array $items, $notes = '', $status = 'paid') {
        if (empty($items)) {
            return ['success' => false, 'message' => 'El carrito está vacío.'];
        }

        $config = $this->getConfiguration();
        $taxRate = ConfiguracionModel::getEffectiveTaxRate($config);
        $subtotal = 0;

        foreach ($items as $item) {
            $subtotal += (float) $item['price'] * (int) $item['quantity'];
        }

        $subtotal = round_money($subtotal);
        $tax = round_money($subtotal * ($taxRate / 100));
        $total = round_money($subtotal + $tax);

        try {
            $this->db->beginTransaction();

            $query = "INSERT INTO sales (user_id, table_id, invoice_number, subtotal, tax, total, status, notes)
                      VALUES (:user_id, NULL, :invoice_number, :subtotal, :tax, :total, :status, :notes)";

            $invoiceNumber = $this->generateInvoiceNumber();

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':invoice_number', $invoiceNumber, PDO::PARAM_STR);
            $stmt->bindParam(':subtotal', $subtotal);
            $stmt->bindParam(':tax', $tax);
            $stmt->bindParam(':total', $total);
            $stmt->bindParam(':status', $status, PDO::PARAM_STR);
            $stmt->bindParam(':notes', $notes, PDO::PARAM_STR);
            $stmt->execute();

            $saleId = (int) $this->db->lastInsertId();

            $detailQuery = "INSERT INTO sale_details (sale_id, product_id, quantity, price, total)
                            VALUES (:sale_id, :product_id, :quantity, :price, :total)";
            $detailStmt = $this->db->prepare($detailQuery);

            foreach ($items as $item) {
                $lineTotal = round_money((float) $item['price'] * (int) $item['quantity']);

                $detailStmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);
                $detailStmt->bindParam(':product_id', $item['product_id'], PDO::PARAM_INT);
                $detailStmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                $detailStmt->bindParam(':price', $item['price']);
                $detailStmt->bindParam(':total', $lineTotal);
                $detailStmt->execute();
            }

            $this->db->commit();

            return [
                'success'        => true,
                'message'        => 'Venta registrada correctamente.',
                'sale_id'        => $saleId,
                'invoice_number' => $invoiceNumber,
                'subtotal'       => $subtotal,
                'tax'            => $tax,
                'total'          => $total
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log('Error en PosModel::createSale: ' . $e->getMessage());
            return ['success' => false, 'message' => 'No se pudo registrar la venta.'];
        }
    }

    private function generateInvoiceNumber() {
        $prefix = 'POS-' . date('Ymd') . '-';
        $query = "SELECT COUNT(*) AS total FROM sales WHERE DATE(created_at) = CURDATE()";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $sequence = str_pad(((int) ($result['total'] ?? 0)) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $sequence;
    }
}
