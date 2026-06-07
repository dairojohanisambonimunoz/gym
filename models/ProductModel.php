<?php

class ProductModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getCategories() {
        $query = "SELECT id, name FROM categories WHERE status = 1 ORDER BY name ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveProducts($categoryId = null) {
        $query = "SELECT p.*, c.name AS category_name
                  FROM products p
                  INNER JOIN categories c ON c.id = p.category_id
                  WHERE p.status = 1";

        if ($categoryId) {
            $query .= " AND p.category_id = :category_id";
        }

        $query .= " ORDER BY c.name ASC, p.name ASC";

        $stmt = $this->db->prepare($query);

        if ($categoryId) {
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Listado para CRUD (activos e inactivos)
     */
    public function getAllForManage($search = '', $categoryId = null) {
        $query = "SELECT p.id, p.sku, p.name, p.description, p.purchase_price, p.sale_price,
                         p.status, p.category_id, c.name AS category_name,
                         COALESCE(i.stock_qty, 0) AS stock_qty,
                         COALESCE(i.min_stock, 5) AS min_stock
                  FROM products p
                  INNER JOIN categories c ON c.id = p.category_id
                  LEFT JOIN inventory i ON i.product_id = p.id
                  WHERE 1=1";

        $params = [];

        if ($search !== '') {
            $query .= " AND (p.name LIKE :search OR p.sku LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($categoryId) {
            $query .= " AND p.category_id = :category_id";
            $params[':category_id'] = $categoryId;
        }

        $query .= " ORDER BY p.status DESC, c.name ASC, p.name ASC";

        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $query = "SELECT * FROM products WHERE id = :id AND status = 1 LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByIdForEdit(int $id) {
        $query = "SELECT p.*, c.name AS category_name,
                         COALESCE(i.stock_qty, 0) AS stock_qty,
                         COALESCE(i.min_stock, 5) AS min_stock
                  FROM products p
                  INNER JOIN categories c ON c.id = p.category_id
                  LEFT JOIN inventory i ON i.product_id = p.id
                  WHERE p.id = :id
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data) {
        if ($this->skuExists($data['sku'])) {
            return ['success' => false, 'message' => 'El SKU ya está registrado.'];
        }

        try {
            $this->db->beginTransaction();

            $query = "INSERT INTO products (category_id, sku, name, description, purchase_price, sale_price, status)
                      VALUES (:category_id, :sku, :name, :description, :purchase_price, :sale_price, :status)";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':sku', $data['sku'] ?: null, $data['sku'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(':name', $data['name'], PDO::PARAM_STR);
            $stmt->bindValue(':description', $data['description'] ?: null, $data['description'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(':purchase_price', $data['purchase_price']);
            $stmt->bindParam(':sale_price', $data['sale_price']);
            $stmt->bindParam(':status', $data['status'], PDO::PARAM_INT);
            $stmt->execute();

            $productId = (int) $this->db->lastInsertId();

            $invQuery = "INSERT INTO inventory (product_id, stock_qty, min_stock)
                         VALUES (:product_id, :stock_qty, :min_stock)";
            $invStmt = $this->db->prepare($invQuery);
            $invStmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
            $invStmt->bindParam(':stock_qty', $data['stock_qty'], PDO::PARAM_INT);
            $invStmt->bindParam(':min_stock', $data['min_stock'], PDO::PARAM_INT);
            $invStmt->execute();

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Producto creado correctamente.',
                'id'      => $productId
            ];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ProductModel::create: ' . $e->getMessage());
            return ['success' => false, 'message' => 'No se pudo crear el producto.'];
        }
    }

    public function update(int $id, array $data) {
        $existing = $this->getByIdForEdit($id);
        if (!$existing) {
            return ['success' => false, 'message' => 'Producto no encontrado.'];
        }

        if ($this->skuExists($data['sku'], $id)) {
            return ['success' => false, 'message' => 'El SKU ya está en uso por otro producto.'];
        }

        try {
            $this->db->beginTransaction();

            $query = "UPDATE products SET
                        category_id = :category_id,
                        sku = :sku,
                        name = :name,
                        description = :description,
                        purchase_price = :purchase_price,
                        sale_price = :sale_price,
                        status = :status
                      WHERE id = :id";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':category_id', $data['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':sku', $data['sku'] ?: null, $data['sku'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(':name', $data['name'], PDO::PARAM_STR);
            $stmt->bindValue(':description', $data['description'] ?: null, $data['description'] ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(':purchase_price', $data['purchase_price']);
            $stmt->bindParam(':sale_price', $data['sale_price']);
            $stmt->bindParam(':status', $data['status'], PDO::PARAM_INT);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $invCheck = "SELECT id FROM inventory WHERE product_id = :product_id LIMIT 1";
            $checkStmt = $this->db->prepare($invCheck);
            $checkStmt->bindParam(':product_id', $id, PDO::PARAM_INT);
            $checkStmt->execute();

            if ($checkStmt->fetch()) {
                $invUpdate = "UPDATE inventory SET stock_qty = :stock_qty, min_stock = :min_stock
                              WHERE product_id = :product_id";
            } else {
                $invUpdate = "INSERT INTO inventory (product_id, stock_qty, min_stock)
                              VALUES (:product_id, :stock_qty, :min_stock)";
            }

            $invStmt = $this->db->prepare($invUpdate);
            $invStmt->bindParam(':product_id', $id, PDO::PARAM_INT);
            $invStmt->bindParam(':stock_qty', $data['stock_qty'], PDO::PARAM_INT);
            $invStmt->bindParam(':min_stock', $data['min_stock'], PDO::PARAM_INT);
            $invStmt->execute();

            $this->db->commit();

            return ['success' => true, 'message' => 'Producto actualizado correctamente.'];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ProductModel::update: ' . $e->getMessage());
            return ['success' => false, 'message' => 'No se pudo actualizar el producto.'];
        }
    }

    public function delete(int $id) {
        $query = "UPDATE products SET status = 0 WHERE id = :id AND status = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        if ($stmt->execute() && $stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Producto desactivado. Ya no aparecerá en el POS.'];
        }

        return ['success' => false, 'message' => 'No se pudo desactivar el producto.'];
    }

    public function validateInput(array $input, bool $isUpdate = false): array {
        $errors = [];

        if (trim($input['name'] ?? '') === '') {
            $errors[] = 'El nombre del producto es obligatorio.';
        }

        if ((int) ($input['category_id'] ?? 0) <= 0) {
            $errors[] = 'Seleccione una categoría.';
        }

        $salePrice = (float) ($input['sale_price'] ?? -1);
        if ($salePrice < 0) {
            $errors[] = 'El precio de venta debe ser mayor o igual a cero.';
        }

        $purchasePrice = (float) ($input['purchase_price'] ?? 0);
        if ($purchasePrice < 0) {
            $errors[] = 'El precio de compra no puede ser negativo.';
        }

        $stockQty = (int) ($input['stock_qty'] ?? 0);
        if ($stockQty < 0) {
            $errors[] = 'El stock no puede ser negativo.';
        }

        $minStock = (int) ($input['min_stock'] ?? 0);
        if ($minStock < 0) {
            $errors[] = 'El stock mínimo no puede ser negativo.';
        }

        return $errors;
    }

    public function sanitizeInput(array $input): array {
        return [
            'category_id'    => (int) ($input['category_id'] ?? 0),
            'sku'            => trim($input['sku'] ?? ''),
            'name'           => trim($input['name'] ?? ''),
            'description'    => trim($input['description'] ?? ''),
            'purchase_price' => round_money($input['purchase_price'] ?? 0),
            'sale_price'     => round_money($input['sale_price'] ?? 0),
            'stock_qty'      => max(0, (int) ($input['stock_qty'] ?? 0)),
            'min_stock'      => max(0, (int) ($input['min_stock'] ?? 5)),
            'status'         => !empty($input['status']) ? 1 : 0
        ];
    }

    private function skuExists(string $sku, ?int $exceptId = null): bool {
        if ($sku === '') {
            return false;
        }

        $query = "SELECT id FROM products WHERE sku = :sku";
        if ($exceptId) {
            $query .= " AND id != :id";
        }
        $query .= " LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':sku', $sku, PDO::PARAM_STR);
        if ($exceptId) {
            $stmt->bindParam(':id', $exceptId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (bool) $stmt->fetch();
    }
}
