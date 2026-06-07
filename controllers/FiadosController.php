<?php

class FiadosController extends Controller {
    protected ?string $module = 'fiados';

    private FiadosModel $fiadosModel;

    public function __construct() {
        parent::__construct();
        $this->fiadosModel = $this->model('FiadosModel');
    }

    public function index() {
        $filters = [
            'q' => trim($_GET['q'] ?? '')
        ];

        $data = [
            'title'   => 'Fiados (Cuentas por Cobrar) - ' . APP_NAME,
            'debts'   => $this->fiadosModel->getPendingDebts($filters),
            'filters' => $filters
        ];

        $this->view('fiados/index', $data);
    }

    public function cobrar() {
        if (!$this->isPost()) {
            $this->redirect('fiados');
        }

        $saleId = (int) ($_POST['sale_id'] ?? 0);
        $paymentData = [
            'method'    => $_POST['payment_method'] ?? 'cash',
            'received'  => (float) ($_POST['amount_received'] ?? 0),
            'reference' => trim($_POST['transaction_reference'] ?? '')
        ];

        $result = $this->fiadosModel->markAsPaid($saleId, $paymentData, (int) Auth::userId());

        $this->redirect('fiados', $result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Obtiene los detalles de una venta vía AJAX
     */
    public function detalles($id = null) {
        if (!$this->isAjax()) {
            $this->redirect('fiados');
        }

        $id = (int) $id;
        if ($id <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'ID no válido.'], 400);
        }

        $items = $this->fiadosModel->getSaleDetails($id);
        $this->jsonResponse([
            'success' => true,
            'items'   => $items
        ]);
    }
}
