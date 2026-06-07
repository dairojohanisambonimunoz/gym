<?php

class CajaModel {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    /**
     * La caja está abierta si el último movimiento global es 'opening'
     */
    public function isOpen() {
        $last = $this->getLastMovement();
        return $last && $last['type'] === 'opening';
    }

    public function getStatusLabel() {
        return $this->isOpen() ? 'Abierta' : 'Cerrada';
    }

    public function getLastMovement() {
        $query = "SELECT cm.*, u.full_name AS user_name
                  FROM cash_movements cm
                  INNER JOIN users u ON u.id = cm.user_id
                  ORDER BY cm.created_at DESC, cm.id DESC
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Obtiene el movimiento de apertura de la sesión actual
     */
    public function getCurrentOpening() {
        if (!$this->isOpen()) {
            return null;
        }

        $query = "SELECT cm.*, u.full_name AS user_name
                  FROM cash_movements cm
                  INNER JOIN users u ON u.id = cm.user_id
                  WHERE cm.type = 'opening'
                  ORDER BY cm.created_at DESC, cm.id DESC
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Resumen financiero de la sesión de caja actual (o última cerrada)
     */
    public function getSessionSummary($opening = null) {
        if ($opening === null) {
            $opening = $this->getCurrentOpening();
        }

        if (!$opening) {
            return $this->getLastClosedSessionSummary();
        }

        return $this->buildSummaryFromOpening($opening);
    }

    /**
     * Resumen de la última sesión cerrada
     */
    public function getLastClosedSessionSummary() {
        $query = "SELECT cm.*, u.full_name AS user_name
                  FROM cash_movements cm
                  INNER JOIN users u ON u.id = cm.user_id
                  WHERE cm.type = 'closing'
                  ORDER BY cm.created_at DESC, cm.id DESC
                  LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $closing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$closing) {
            return null;
        }

        $openingQuery = "SELECT cm.*, u.full_name AS user_name
                         FROM cash_movements cm
                         INNER JOIN users u ON u.id = cm.user_id
                         WHERE cm.type = 'opening' AND cm.created_at < :closing_at
                         ORDER BY cm.created_at DESC, cm.id DESC
                         LIMIT 1";

        $stmt = $this->db->prepare($openingQuery);
        $stmt->bindParam(':closing_at', $closing['created_at'], PDO::PARAM_STR);
        $stmt->execute();
        $opening = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$opening) {
            return null;
        }

        $summary = $this->buildSummaryFromOpening($opening, $closing['created_at']);
        $summary['is_closed'] = true;
        $summary['closed_at'] = $closing['created_at'];
        $summary['closed_by'] = $closing['user_name'];
        $summary['final_balance'] = (float) $closing['amount'];
        $summary['closing_description'] = $closing['description'];

        return $summary;
    }

    private function buildSummaryFromOpening(array $opening, $endDate = null) {
        $since = $opening['created_at'];
        $endDate = $endDate ?: date('Y-m-d H:i:s');

        $openingAmount = (float) $opening['amount'];

        // Ventas: Sumar todos los pagos registrados durante esta sesión
        $paymentsQuery = "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(DISTINCT sale_id) AS count
                          FROM payments
                          WHERE created_at >= :since
                          AND created_at <= :end_date";

        $stmt = $this->db->prepare($paymentsQuery);
        $stmt->bindParam(':since', $since, PDO::PARAM_STR);
        $stmt->bindParam(':end_date', $endDate, PDO::PARAM_STR);
        $stmt->execute();
        $payments = $stmt->fetch(PDO::FETCH_ASSOC);

        $movementsQuery = "SELECT type, COALESCE(SUM(amount), 0) AS total
                           FROM cash_movements
                           WHERE type IN ('income', 'expense')
                           AND created_at > :since
                           AND created_at <= :end_date
                           GROUP BY type";

        $stmt = $this->db->prepare($movementsQuery);
        $stmt->bindParam(':since', $since, PDO::PARAM_STR);
        $stmt->bindParam(':end_date', $endDate, PDO::PARAM_STR);
        $stmt->execute();
        $movementTotals = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $income = 0;
        $expenses = 0;

        foreach ($movementTotals as $row) {
            if ($row['type'] === 'income') {
                $income = (float) $row['total'];
            } elseif ($row['type'] === 'expense') {
                $expenses = (float) $row['total'];
            }
        }

        $salesTotal = (float) ($payments['total'] ?? 0);
        $salesCount = (int) ($payments['count'] ?? 0);
        $expectedBalance = round_money($openingAmount + $salesTotal + $income - $expenses);

        return [
            'is_open'          => $this->isOpen(),
            'is_closed'        => false,
            'opened_at'        => $opening['created_at'],
            'opened_by'        => $opening['user_name'],
            'opening_amount'   => $openingAmount,
            'sales_total'      => $salesTotal,
            'sales_count'      => $salesCount,
            'income_total'     => $income,
            'expenses_total'   => $expenses,
            'expected_balance' => $expectedBalance,
            'final_balance'    => $expectedBalance
        ];
    }

    public function openCaja($userId, $amount, $description = '') {
        if ($this->isOpen()) {
            return ['success' => false, 'message' => 'La caja ya está abierta. Debe cerrarla antes de abrir una nueva sesión.'];
        }

        $amount = round_money($amount);

        if ($amount < 0) {
            return ['success' => false, 'message' => 'El saldo inicial no puede ser negativo.'];
        }

        $query = "INSERT INTO cash_movements (user_id, type, amount, description)
                  VALUES (:user_id, 'opening', :amount, :description)";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':amount', $amount);
        $description = $description ?: 'Apertura de caja';
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Caja abierta correctamente. Ya puede registrar ventas.'];
        }

        return ['success' => false, 'message' => 'No se pudo abrir la caja.'];
    }

    public function closeCaja($userId, $description = '') {
        if (!$this->isOpen()) {
            return ['success' => false, 'message' => 'La caja ya está cerrada.'];
        }

        $summary = $this->getSessionSummary();
        $finalBalance = $summary['expected_balance'];

        $query = "INSERT INTO cash_movements (user_id, type, amount, description)
                  VALUES (:user_id, 'closing', :amount, :description)";

        $closeDescription = $description ?: sprintf(
            'Cierre de caja | Inicial: %s | Ventas: %s | Ingresos: %s | Gastos: %s | Final: %s',
            number_format(round_money($summary['opening_amount']), 0, ',', '.'),
            number_format(round_money($summary['sales_total']), 0, ',', '.'),
            number_format(round_money($summary['income_total']), 0, ',', '.'),
            number_format(round_money($summary['expenses_total']), 0, ',', '.'),
            number_format(round_money($finalBalance), 0, ',', '.')
        );

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':amount', $finalBalance);
        $stmt->bindParam(':description', $closeDescription, PDO::PARAM_STR);

        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'Caja cerrada correctamente.',
                'summary' => array_merge($summary, [
                    'is_closed'     => true,
                    'final_balance' => $finalBalance
                ])
            ];
        }

        return ['success' => false, 'message' => 'No se pudo cerrar la caja.'];
    }

    public function registerIncome($userId, $amount, $description) {
        return $this->registerMovement($userId, 'income', $amount, $description, 'ingreso');
    }

    public function registerExpense($userId, $amount, $description) {
        return $this->registerMovement($userId, 'expense', $amount, $description, 'egreso');
    }

    private function registerMovement($userId, $type, $amount, $description, $label) {
        if (!$this->isOpen()) {
            return ['success' => false, 'message' => 'La caja está cerrada. Debe abrir la caja primero.'];
        }

        $amount = round_money($amount);

        if ($amount <= 0) {
            return ['success' => false, 'message' => 'El monto debe ser mayor a cero.'];
        }

        if (empty(trim($description))) {
            return ['success' => false, 'message' => 'Debe indicar una descripción del ' . $label . '.'];
        }

        $query = "INSERT INTO cash_movements (user_id, type, amount, description)
                  VALUES (:user_id, :type, :amount, :description)";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':type', $type, PDO::PARAM_STR);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $messages = [
                'income'  => 'Ingreso registrado correctamente.',
                'expense' => 'Egreso registrado correctamente.'
            ];
            return ['success' => true, 'message' => $messages[$type]];
        }

        return ['success' => false, 'message' => 'No se pudo registrar el movimiento.'];
    }

    public function getMovementHistory($limit = 50) {
        $query = "SELECT cm.*, u.full_name AS user_name
                  FROM cash_movements cm
                  INNER JOIN users u ON u.id = cm.user_id
                  ORDER BY cm.created_at DESC, cm.id DESC
                  LIMIT :limit";

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        $movements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($movements as &$movement) {
            $movement['type_label'] = $this->getTypeLabel($movement['type']);
            $movement['type_class'] = $this->getTypeClass($movement['type']);
        }
        unset($movement);

        return $movements;
    }

    public function getConfiguration() {
        $query = "SELECT currency_symbol FROM configuration ORDER BY id ASC LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $config = $stmt->fetch(PDO::FETCH_ASSOC);

        return $config ?: ['currency_symbol' => '$'];
    }

    private function getTypeLabel($type) {
        $labels = [
            'opening' => 'Apertura',
            'closing' => 'Cierre',
            'income'  => 'Ingreso',
            'expense' => 'Egreso'
        ];

        return $labels[$type] ?? $type;
    }

    private function getTypeClass($type) {
        $classes = [
            'opening' => 'success',
            'closing' => 'dark',
            'income'  => 'primary',
            'expense' => 'danger'
        ];

        return $classes[$type] ?? 'secondary';
    }
}
