<?php

class FiadosModel {
    private PDO $db;

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    /**
     * Obtiene todas las ventas a crédito (fiados) que no han sido pagadas
     */
    public function getPendingDebts(array $filters = []): array {
        $query = "SELECT s.*, c.name AS customer_name, c.phone AS customer_phone, u.full_name AS seller_name,
                         COALESCE((SELECT SUM(amount) FROM payments WHERE sale_id = s.id), 0) AS total_paid
                  FROM sales s
                  INNER JOIN customers c ON c.id = s.customer_id
                  INNER JOIN users u ON u.id = s.user_id
                  WHERE s.status IN ('credit', 'partially_paid')";
        
        $params = [];
        if (!empty($filters['q'])) {
            $query .= " AND (c.name LIKE :q OR s.invoice_number LIKE :q)";
            $params[':q'] = '%' . $filters['q'] . '%';
        }

        $query .= " ORDER BY s.created_at DESC";
        
        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Marca una venta a crédito como pagada
     */
    public function markAsPaid(int $saleId, array $paymentData, int $userId): array {
        try {
            $this->db->beginTransaction();

            // 1. Obtener datos de la venta y total ya pagado
            $stmt = $this->db->prepare("
                SELECT s.total, s.customer_id, 
                       COALESCE((SELECT SUM(amount) FROM payments WHERE sale_id = s.id), 0) AS total_paid
                FROM sales s 
                WHERE s.id = :id AND s.status IN ('credit', 'partially_paid')
            ");
            $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);
            $stmt->execute();
            $sale = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$sale) {
                return ['success' => false, 'message' => 'Venta no encontrada o ya pagada totalmente.'];
            }

            $totalOriginal = (float) $sale['total'];
            $totalPagadoPreviamente = (float) $sale['total_paid'];
            $saldoPendiente = $totalOriginal - $totalPagadoPreviamente;
            
            $montoAbono = (float) ($paymentData['received'] ?? 0);
            
            if ($montoAbono <= 0) {
                return ['success' => false, 'message' => 'El monto del abono debe ser mayor a cero.'];
            }

            if ($montoAbono > $saldoPendiente) {
                $montoAbono = $saldoPendiente; // No permitir abonar más de lo debido
            }

            $nuevoSaldo = $saldoPendiente - $montoAbono;
            $nuevoEstado = ($nuevoSaldo <= 0) ? 'paid' : 'partially_paid';

            // 2. Actualizar estado de la venta
            $update = $this->db->prepare("UPDATE sales SET status = :status, updated_at = NOW() WHERE id = :id");
            $update->bindParam(':status', $nuevoEstado);
            $update->bindParam(':id', $saleId, PDO::PARAM_INT);
            $update->execute();

            // 3. Registrar el pago (abono)
            $payment = $this->db->prepare("INSERT INTO payments (sale_id, payment_method, amount, amount_received, change_amount, transaction_reference) 
                                         VALUES (:sale_id, :method, :amount, :received, :change, :ref)");
            $payment->bindValue(':sale_id', $saleId);
            $payment->bindValue(':method', $paymentData['method'] ?? 'cash');
            $payment->bindValue(':amount', $montoAbono);
            $payment->bindValue(':received', $paymentData['received'] ?? $montoAbono);
            $payment->bindValue(':change', ($paymentData['received'] ?? $montoAbono) - $montoAbono);
            $payment->bindValue(':ref', $paymentData['reference'] ?? '');
            $payment->execute();

            // 4. Actualizar deuda del cliente
            $customerUpdate = $this->db->prepare("UPDATE customers SET current_debt = current_debt - :amount WHERE id = :id");
            $customerUpdate->bindValue(':amount', $montoAbono);
            $customerUpdate->bindValue(':id', $sale['customer_id']);
            $customerUpdate->execute();

            $this->db->commit();
            
            $msg = ($nuevoEstado === 'paid') 
                ? 'Deuda pagada en su totalidad.' 
                : 'Abono registrado correctamente. Saldo pendiente: $' . number_format($nuevoSaldo, 2);
                
            return ['success' => true, 'message' => $msg];

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('FiadosModel::markAsPaid: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar el pago.'];
        }
    }

    /**
     * Registra una venta como fiado desde el POS
     */
    public function createFiado(int $saleId, int $customerId): array {
        try {
            $this->db->beginTransaction();

            // 1. Verificar si la venta existe y está pendiente
            $stmt = $this->db->prepare("SELECT total FROM sales WHERE id = :id AND status = 'pending'");
            $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);
            $stmt->execute();
            $sale = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$sale) {
                return ['success' => false, 'message' => 'Venta no válida para fiar.'];
            }

            // 2. Actualizar venta a estado 'credit' y asignar cliente
            $update = $this->db->prepare("UPDATE sales SET status = 'credit', customer_id = :customer_id WHERE id = :id");
            $update->bindParam(':customer_id', $customerId, PDO::PARAM_INT);
            $update->bindParam(':id', $saleId, PDO::PARAM_INT);
            $update->execute();

            // 3. Incrementar deuda del cliente
            $customerUpdate = $this->db->prepare("UPDATE customers SET current_debt = current_debt + :amount WHERE id = :id");
            $customerUpdate->bindValue(':amount', $sale['total']);
            $customerUpdate->bindValue(':id', $customerId);
            $customerUpdate->execute();

            $this->db->commit();
            return ['success' => true, 'message' => 'Venta guardada como fiado.'];

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('FiadosModel::createFiado: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error al registrar el fiado.'];
        }
    }

    public function getCustomers(): array {
        $stmt = $this->db->query("SELECT id, name, document_number, phone FROM customers WHERE status = 1 ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crea un nuevo cliente de forma rápida
     */
    public function createCustomer(array $data): array {
        try {
            $query = "INSERT INTO customers (name, document_number, phone, status) 
                      VALUES (:name, :document, :phone, 1)";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':name', $data['name']);
            $stmt->bindValue(':document', $data['document'] ?? null);
            $stmt->bindValue(':phone', $data['phone'] ?? null);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Cliente creado correctamente.',
                    'id'      => $this->db->lastInsertId()
                ];
            }
            return ['success' => false, 'message' => 'No se pudo crear el cliente.'];
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                return ['success' => false, 'message' => 'El número de documento ya está registrado.'];
            }
            return ['success' => false, 'message' => 'Error de base de datos.'];
        }
    }

    /**
     * Obtiene los artículos de una venta específica
     */
    public function getSaleDetails(int $saleId): array {
        $query = "SELECT sd.*, p.name AS product_name 
                  FROM sale_details sd
                  INNER JOIN products p ON p.id = sd.product_id
                  WHERE sd.sale_id = :sale_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
