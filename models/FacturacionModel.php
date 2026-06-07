<?php



class FacturacionModel {

    public const PAYMENT_METHODS = [

        'cash'       => 'Efectivo',

        'nequi'      => 'Nequi',

        'daviplata'  => 'Daviplata',

        'transfer'   => 'Transferencia',

        'card'       => 'Tarjeta'

    ];



    private $db;



    public function __construct() {

        $database = new Database();

        $this->db = $database->connect();

    }



    public function getConfiguration() {

        $query = "SELECT company_name, tax_id, address, phone, email, currency_symbol,
                         tax_percentage, tax_name, tax_enabled, logo, paper_width_mm
                  FROM configuration ORDER BY is_primary DESC, id ASC LIMIT 1";

        $stmt = $this->db->prepare($query);

        $stmt->execute();

        $config = $stmt->fetch(PDO::FETCH_ASSOC);



        return $config ?: [

            'company_name'    => APP_NAME,

            'tax_id'          => '',

            'address'         => '',

            'phone'           => '',

            'email'           => '',

            'currency_symbol' => '$',

            'tax_percentage'  => 0

        ];

    }



    /**

     * Venta directa desde carrito POS

     */

    public function createAndFinalizeSale($userId, array $items, array $paymentData, $notes = '') {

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



        $paymentValidation = $this->validatePayment($total, $paymentData);

        if (!$paymentValidation['success']) {

            return $paymentValidation;

        }



        try {

            $this->db->beginTransaction();



            $invoiceNumber = $this->generateInvoiceNumber();



            $query = "INSERT INTO sales (user_id, table_id, invoice_number, subtotal, tax, total, status, notes)

                      VALUES (:user_id, NULL, :invoice_number, :subtotal, :tax, :total, 'paid', :notes)";



            $stmt = $this->db->prepare($query);

            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);

            $stmt->bindParam(':invoice_number', $invoiceNumber, PDO::PARAM_STR);

            $stmt->bindParam(':subtotal', $subtotal);

            $stmt->bindParam(':tax', $tax);

            $stmt->bindParam(':total', $total);

            $stmt->bindParam(':notes', $notes, PDO::PARAM_STR);

            $stmt->execute();



            $saleId = (int) $this->db->lastInsertId();

            $this->insertSaleDetails($saleId, $items);

            $this->insertPayment($saleId, $paymentValidation['payment']);

            $inventarioModel = new InventarioModel();
            $inventarioModel->deductForSale($saleId, $userId, $this->db);

            $this->db->commit();

            return $this->buildSuccessResponse(
                $saleId,
                $invoiceNumber,
                $subtotal,
                $tax,
                $total,
                $paymentValidation['payment'],
                null
            );

        } catch (Exception $e) {

            $this->db->rollBack();

            error_log('FacturacionModel::createAndFinalizeSale: ' . $e->getMessage());

            return ['success' => false, 'message' => 'No se pudo registrar la venta.'];

        }

    }



    /**

     * Cobrar pedido pendiente (mesa o venta existente)

     */

    public function finalizePendingSale($saleId, array $paymentData) {

        $sale = $this->getSaleById($saleId);



        if (!$sale) {

            return ['success' => false, 'message' => 'Venta no encontrada.'];

        }



        if ($sale['status'] !== 'pending') {

            return ['success' => false, 'message' => 'Esta venta ya fue cobrada o cancelada.'];

        }



        $details = $this->getSaleDetails($saleId);

        if (empty($details)) {

            return ['success' => false, 'message' => 'No hay productos en el pedido.'];

        }



        $total = round_money((float) $sale['total']);

        $paymentValidation = $this->validatePayment($total, $paymentData);

        if (!$paymentValidation['success']) {

            return $paymentValidation;

        }



        try {

            $this->db->beginTransaction();



            $invoiceNumber = $this->generateInvoiceNumber();



            $query = "UPDATE sales

                      SET invoice_number = :invoice_number, status = 'paid', updated_at = NOW()

                      WHERE id = :id AND status = 'pending'";



            $stmt = $this->db->prepare($query);

            $stmt->bindParam(':invoice_number', $invoiceNumber, PDO::PARAM_STR);

            $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);

            $stmt->execute();



            if ($stmt->rowCount() === 0) {

                $this->db->rollBack();

                return ['success' => false, 'message' => 'No se pudo actualizar la venta.'];

            }



            $this->insertPayment($saleId, $paymentValidation['payment']);



            $tableId = !empty($sale['table_id']) ? (int) $sale['table_id'] : null;

            if ($tableId) {

                $mesaModel = new MesaModel();

                $mesaModel->syncStatusFromOrders($tableId);

            }

            $inventarioModel = new InventarioModel();
            $inventarioModel->deductForSale($saleId, (int) $sale['user_id'], $this->db);

            $this->db->commit();

            return $this->buildSuccessResponse(
                $saleId,
                $invoiceNumber,
                (float) $sale['subtotal'],
                (float) $sale['tax'],
                $total,

                $paymentValidation['payment'],

                $tableId

            );

        } catch (Exception $e) {

            $this->db->rollBack();

            error_log('FacturacionModel::finalizePendingSale: ' . $e->getMessage());

            return ['success' => false, 'message' => 'No se pudo cobrar el pedido.'];

        }

    }

    public function getSaleForInvoice($saleId) {

        $sale = $this->getSaleById($saleId);

        if (!$sale || $sale['status'] !== 'paid') {

            return null;

        }



        $sale['details'] = $this->getSaleDetails($saleId);

        $sale['payments'] = $this->getPayments($saleId);

        $sale['config'] = $this->getConfiguration();

        $sale['cashier_name'] = $this->getCashierName((int) $sale['user_id']);



        return $sale;

    }



    public function getPaymentMethodLabel($method) {

        return self::PAYMENT_METHODS[$method] ?? $method;

    }



    private function validatePayment($total, array $paymentData) {

        $method = $paymentData['payment_method'] ?? '';

        $amountReceived = isset($paymentData['amount_received'])

            ? round_money((float) $paymentData['amount_received'])

            : $total;

        $reference = trim($paymentData['transaction_reference'] ?? '');



        if (!isset(self::PAYMENT_METHODS[$method])) {

            return ['success' => false, 'message' => 'Método de pago no válido.'];

        }



        if ($total <= 0) {

            return ['success' => false, 'message' => 'El total de la venta debe ser mayor a cero.'];

        }



        $change = 0.0;



        if ($method === 'cash') {

            if ($amountReceived < $total) {

                return [

                    'success' => false,

                    'message' => 'El monto recibido es menor al total a pagar.'

                ];

            }

            $change = round_money($amountReceived - $total);

        } else {

            $amountReceived = $total;

        }



        return [

            'success' => true,

            'payment' => [

                'payment_method'         => $method,

                'amount'                 => $total,

                'amount_received'        => $amountReceived,

                'change'                 => $change,

                'transaction_reference'  => $reference !== '' ? $reference : null

            ]

        ];

    }



    private function insertPayment($saleId, array $payment) {

        $query = "INSERT INTO payments (sale_id, payment_method, amount, amount_received, change_amount, transaction_reference)

                  VALUES (:sale_id, :payment_method, :amount, :amount_received, :change_amount, :transaction_reference)";



        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);

        $stmt->bindParam(':payment_method', $payment['payment_method'], PDO::PARAM_STR);

        $stmt->bindParam(':amount', $payment['amount']);

        $stmt->bindParam(':amount_received', $payment['amount_received']);

        $stmt->bindParam(':change_amount', $payment['change']);

        $stmt->bindValue(

            ':transaction_reference',

            $payment['transaction_reference'],

            $payment['transaction_reference'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR

        );

        $stmt->execute();

    }



    private function insertSaleDetails($saleId, array $items) {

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

    }



    private function buildSuccessResponse($saleId, $invoiceNumber, $subtotal, $tax, $total, array $payment, $tableId) {

        return [

            'success'         => true,

            'message'         => 'Venta cobrada correctamente.',

            'sale_id'         => $saleId,

            'invoice_number'  => $invoiceNumber,

            'subtotal'        => $subtotal,

            'tax'             => $tax,

            'total'           => $total,

            'payment_method'  => $payment['payment_method'],

            'payment_label'   => $this->getPaymentMethodLabel($payment['payment_method']),

            'amount_received' => $payment['amount_received'],

            'change'          => $payment['change'],

            'table_released'  => $tableId !== null,

            'invoice_url'     => URL . 'factura/termica/' . $saleId

        ];

    }



    public function generateInvoiceNumber() {

        $prefix = 'FAC-' . date('Ymd') . '-';

        $query = "SELECT COUNT(*) AS total FROM sales

                  WHERE invoice_number IS NOT NULL AND DATE(created_at) = CURDATE()";

        $stmt = $this->db->prepare($query);

        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $sequence = str_pad(((int) ($result['total'] ?? 0)) + 1, 4, '0', STR_PAD_LEFT);



        return $prefix . $sequence;

    }



    private function getSaleById($saleId) {

        $query = "SELECT s.*, rt.number AS table_number

                  FROM sales s

                  LEFT JOIN restaurant_tables rt ON rt.id = s.table_id

                  WHERE s.id = :id LIMIT 1";



        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':id', $saleId, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);

    }



    private function getSaleDetails($saleId) {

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



    private function getPayments($saleId) {

        $query = "SELECT * FROM payments WHERE sale_id = :sale_id ORDER BY id ASC";

        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':sale_id', $saleId, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }



    private function getCashierName($userId) {

        $query = "SELECT full_name FROM users WHERE id = :id LIMIT 1";

        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':id', $userId, PDO::PARAM_INT);

        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);



        return $row['full_name'] ?? 'Cajero';

    }

}

