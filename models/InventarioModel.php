<?php

class InventarioModel {
    public const MOVEMENT_TYPES = [
        'entry'      => 'Entrada',
        'exit'       => 'Salida',
        'adjustment' => 'Ajuste',
        'sale'       => 'Venta'
    ];

    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    /**
     * Lista productos con stock actual
     */
    public function getStockList($search = '') {
        $query = "SELECT p.id, p.sku, p.name, p.sale_price, c.name AS category_name,
                         COALESCE(i.stock_qty, 0) AS stock_qty,
                         COALESCE(i.min_stock, 5) AS min_stock,
                         i.id AS inventory_id
                  FROM products p
                  INNER JOIN categories c ON c.id = p.category_id
                  LEFT JOIN inventory i ON i.product_id = p.id
                  WHERE p.status = 1";

        if ($search !== '') {
            $query .= " AND (p.name LIKE :search OR p.sku LIKE :search)";
        }

        $query .= " ORDER BY c.name ASC, p.name ASC";

        $stmt = $this->db->prepare($query);

        if ($search !== '') {
            $term = '%' . $search . '%';
            $stmt->bindParam(':search', $term, PDO::PARAM_STR);
        }

        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['stock_qty'] = (int) $row['stock_qty'];
            $row['min_stock'] = (int) $row['min_stock'];
            $row['is_low'] = $row['stock_qty'] <= $row['min_stock'];
            $row['is_out'] = $row['stock_qty'] <= 0;
        }

        return $rows;
    }

    /**
     * Productos con stock en o por debajo del mínimo
     */
    public function getLowStockProducts($limit = 20) {
        $query = "SELECT p.id, p.sku, p.name, c.name AS category_name,
                         i.stock_qty, i.min_stock
                  FROM inventory i
                  INNER JOIN products p ON p.id = i.product_id
                  INNER JOIN categories c ON c.id = p.category_id
                  WHERE p.status = 1 AND i.stock_qty <= i.min_stock
                  ORDER BY i.stock_qty ASC, p.name ASC
                  LIMIT :limit";

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countLowStockProducts() {
        $query = "SELECT COUNT(*) AS total
                  FROM inventory i
                  INNER JOIN products p ON p.id = i.product_id
                  WHERE p.status = 1 AND i.stock_qty <= i.min_stock";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['total'] ?? 0);
    }

    public function getProductStock($productId) {
        $this->ensureInventoryRow($productId);

        $query = "SELECT p.id, p.sku, p.name, c.name AS category_name,
                         i.stock_qty, i.min_stock
                  FROM products p
                  INNER JOIN categories c ON c.id = p.category_id
                  LEFT JOIN inventory i ON i.product_id = p.id
                  WHERE p.id = :id AND p.status = 1
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Entrada de mercancía
     */
    public function registerEntry($productId, $quantity, $userId, $notes = '') {
        return $this->applyMovement($productId, 'entry', (int) $quantity, $userId, $notes, 'manual', null);
    }

    /**
     * Salida manual (merma, consumo interno, etc.)
     */
    public function registerExit($productId, $quantity, $userId, $notes = '') {
        return $this->applyMovement($productId, 'exit', (int) $quantity, $userId, $notes, 'manual', null);
    }

    /**
     * Ajuste por conteo físico (nuevo stock objetivo)
     */
    public function registerAdjustment($productId, $newStock, $userId, $notes = '') {
        $newStock = (int) $newStock;

        if ($newStock < 0) {
            return ['success' => false, 'message' => 'El stock no puede ser negativo.'];
        }

        $this->ensureInventoryRow($productId);
        $current = $this->getCurrentStock($productId);
        $delta = $newStock - $current;

        if ($delta === 0) {
            return ['success' => false, 'message' => 'El stock indicado es igual al actual. No hay ajuste.'];
        }

        try {
            $this->db->beginTransaction();

            $stockBefore = $current;
            $this->setStock($productId, $newStock);
            $this->recordMovement(
                $productId,
                'adjustment',
                abs($delta),
                $stockBefore,
                $newStock,
                $userId,
                $notes !== '' ? $notes : 'Ajuste: ' . $current . ' → ' . $newStock,
                'manual',
                null
            );

            $this->db->commit();

            return [
                'success'     => true,
                'message'     => 'Ajuste registrado correctamente.',
                'stock_after' => $newStock
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('InventarioModel::registerAdjustment: ' . $e->getMessage());
            return ['success' => false, 'message' => 'No se pudo registrar el ajuste.'];
        }
    }

    /**
     * Descuenta stock por venta cobrada (dentro de transacción externa si se pasa $pdo)
     */
    public function deductForSale($saleId, $userId, ?PDO $externalDb = null) {
        $db = $externalDb ?? $this->db;
        $ownTransaction = $externalDb === null;

        $query = "SELECT product_id, quantity FROM sale_details WHERE sale_id = :sale_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);
        $stmt->execute();
        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($details)) {
            return true;
        }

        try {
            if ($ownTransaction) {
                $db->beginTransaction();
            }

            foreach ($details as $detail) {
                $productId = (int) $detail['product_id'];
                $qty = (int) $detail['quantity'];

                $this->ensureInventoryRow($productId, $db);
                $stockBefore = $this->getCurrentStock($productId, $db);
                $stockAfter = $stockBefore - $qty;

                $this->setStock($productId, $stockAfter, $db);
                $this->recordMovement(
                    $productId,
                    'sale',
                    $qty,
                    $stockBefore,
                    $stockAfter,
                    $userId,
                    'Venta #' . $saleId,
                    'sale',
                    $saleId,
                    $db
                );
            }

            if ($ownTransaction) {
                $db->commit();
            }

            return true;
        } catch (Exception $e) {
            if ($ownTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('InventarioModel::deductForSale: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Kardex: historial de movimientos
     */
    public function getKardex(array $filters = []) {
        $query = "SELECT im.*, p.name AS product_name, p.sku, u.full_name AS user_name
                  FROM inventory_movements im
                  INNER JOIN products p ON p.id = im.product_id
                  INNER JOIN users u ON u.id = im.user_id
                  WHERE 1=1";

        $params = [];

        if (!empty($filters['product_id'])) {
            $query .= " AND im.product_id = :product_id";
            $params[':product_id'] = (int) $filters['product_id'];
        }

        if (!empty($filters['movement_type'])) {
            $query .= " AND im.movement_type = :movement_type";
            $params[':movement_type'] = $filters['movement_type'];
        }

        if (!empty($filters['date_from'])) {
            $query .= " AND DATE(im.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $query .= " AND DATE(im.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $query .= " ORDER BY im.created_at DESC, im.id DESC LIMIT 200";

        $stmt = $this->db->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMovementTypeLabel($type) {
        return self::MOVEMENT_TYPES[$type] ?? $type;
    }

    private function applyMovement($productId, $type, $quantity, $userId, $notes, $referenceType, $referenceId) {
        $quantity = (int) $quantity;

        if ($quantity <= 0) {
            return ['success' => false, 'message' => 'La cantidad debe ser mayor a cero.'];
        }

        if (!isset(self::MOVEMENT_TYPES[$type]) || $type === 'sale') {
            return ['success' => false, 'message' => 'Tipo de movimiento no válido.'];
        }

        $product = $this->getProductStock($productId);
        if (!$product) {
            return ['success' => false, 'message' => 'Producto no encontrado.'];
        }

        try {
            $this->db->beginTransaction();

            $stockBefore = (int) ($product['stock_qty'] ?? 0);

            if ($type === 'entry') {
                $stockAfter = $stockBefore + $quantity;
            } else {
                if ($quantity > $stockBefore) {
                    $this->db->rollBack();
                    return [
                        'success' => false,
                        'message' => 'Stock insuficiente. Disponible: ' . $stockBefore
                    ];
                }
                $stockAfter = $stockBefore - $quantity;
            }

            $this->setStock($productId, $stockAfter);
            $this->recordMovement(
                $productId,
                $type,
                $quantity,
                $stockBefore,
                $stockAfter,
                $userId,
                $notes,
                $referenceType,
                $referenceId
            );

            $this->db->commit();

            return [
                'success'      => true,
                'message'      => self::MOVEMENT_TYPES[$type] . ' registrada correctamente.',
                'stock_before' => $stockBefore,
                'stock_after'  => $stockAfter
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('InventarioModel::applyMovement: ' . $e->getMessage());
            return ['success' => false, 'message' => 'No se pudo registrar el movimiento.'];
        }
    }

    private function ensureInventoryRow($productId, ?PDO $db = null) {
        $db = $db ?? $this->db;

        $check = "SELECT id FROM inventory WHERE product_id = :product_id LIMIT 1";
        $stmt = $db->prepare($check);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->fetch()) {
            return;
        }

        $insert = "INSERT INTO inventory (product_id, stock_qty, min_stock) VALUES (:product_id, 0, 5)";
        $stmt = $db->prepare($insert);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function getCurrentStock($productId, ?PDO $db = null) {
        $db = $db ?? $this->db;
        $query = "SELECT stock_qty FROM inventory WHERE product_id = :product_id LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['stock_qty'] ?? 0);
    }

    private function setStock($productId, $stockQty, ?PDO $db = null) {
        $db = $db ?? $this->db;
        $query = "UPDATE inventory SET stock_qty = :stock_qty WHERE product_id = :product_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':stock_qty', $stockQty, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function recordMovement(
        $productId,
        $type,
        $quantity,
        $stockBefore,
        $stockAfter,
        $userId,
        $notes,
        $referenceType,
        $referenceId,
        ?PDO $db = null
    ) {
        $db = $db ?? $this->db;

        $query = "INSERT INTO inventory_movements
                  (product_id, user_id, movement_type, quantity, stock_before, stock_after,
                   reference_type, reference_id, notes)
                  VALUES
                  (:product_id, :user_id, :movement_type, :quantity, :stock_before, :stock_after,
                   :reference_type, :reference_id, :notes)";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':movement_type', $type, PDO::PARAM_STR);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':stock_before', $stockBefore, PDO::PARAM_INT);
        $stmt->bindParam(':stock_after', $stockAfter, PDO::PARAM_INT);
        $stmt->bindValue(':reference_type', $referenceType, $referenceType === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':reference_id', $referenceId, $referenceId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':notes', $notes !== '' ? $notes : null, $notes !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->execute();
    }
}
