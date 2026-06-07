<?php

class MesasController extends Controller {
    protected ?string $module = 'mesas';

    private MesaModel $mesaModel;
    private PedidoModel $pedidoModel;
    private ProductModel $productModel;
    private FacturacionModel $facturacionModel;
    private CajaModel $cajaModel;

    public function __construct() {
        parent::__construct();
        $this->mesaModel = $this->model('MesaModel');
        $this->pedidoModel = $this->model('PedidoModel');
        $this->productModel = $this->model('ProductModel');
        $this->facturacionModel = $this->model('FacturacionModel');
        $this->cajaModel = $this->model('CajaModel');
    }

    /**
     * Vista principal: mapa de mesas en tarjetas
     */
    public function index() {
        $mesas = $this->mesaModel->getAllWithOrders();
        $locations = $this->mesaModel->getLocations();

        $stats = [
            'libre'     => 0,
            'ocupada'   => 0,
            'reservada' => 0
        ];

        foreach ($mesas as $mesa) {
            switch ($mesa['display_status']) {
                case 'occupied':
                    $stats['ocupada']++;
                    break;
                case 'reserved':
                    $stats['reservada']++;
                    break;
                default:
                    $stats['libre']++;
                    break;
            }
        }

        $data = [
            'title'     => 'Mesas - MOKANA POS',
            'mesas'     => $mesas,
            'locations' => $locations,
            'stats'     => $stats
        ];

        $this->view('mesas/index', $data);
    }

    /**
     * Abre el pedido activo de una mesa o crea uno nuevo
     */
    public function pedido($tableId = null) {
        $tableId = (int) $tableId;

        if ($tableId <= 0) {
            $this->redirect('mesas', 'error', 'Mesa no válida.');
        }

        $mesa = $this->mesaModel->getById($tableId);

        if (!$mesa) {
            $this->redirect('mesas', 'error', 'La mesa no existe o está inactiva.');
        }

        $pedido = $this->pedidoModel->getPendingByTableId($tableId);

        if (!$pedido) {
            $saleId = $this->pedidoModel->createForTable($tableId, Auth::userId());

            if (!$saleId) {
                $this->redirect('mesas', 'error', 'No se pudo crear el pedido.');
            }

            $pedido = $this->pedidoModel->getById($saleId);
        }

        $this->renderPedidoView($mesa, $pedido);
    }

    /**
     * Agrega un producto al pedido (POST / AJAX)
     */
    public function agregarProducto() {
        if (!$this->isPost()) {
            $this->jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        $saleId = (int) ($_POST['sale_id'] ?? 0);
        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 1);
        $tableId = (int) ($_POST['table_id'] ?? 0);

        $pedido = $this->pedidoModel->getById($saleId);

        if (!$pedido || $pedido['status'] !== 'pending') {
            $this->jsonResponse(['success' => false, 'message' => 'Pedido no válido.'], 400);
        }

        $result = $this->pedidoModel->addProduct($saleId, $productId, $quantity);
        $result['totals'] = $this->pedidoModel->getTotals($saleId);
        $result['details'] = $this->pedidoModel->getDetails($saleId);

        if ($tableId > 0) {
            $this->mesaModel->updateStatus($tableId, 'occupied');
        }

        if ($this->isAjax()) {
            $this->jsonResponse($result);
        }

        $this->redirect('mesas/pedido/' . (int) $pedido['table_id'], 'success', $result['message']);
    }

    /**
     * Actualiza cantidad de un ítem del pedido
     */
    public function actualizarCantidad() {
        if (!$this->isPost()) {
            $this->jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        $detailId = (int) ($_POST['detail_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 1);
        $saleId = (int) ($_POST['sale_id'] ?? 0);

        $result = $this->pedidoModel->updateItemQuantity($detailId, $quantity);

        if ($result['success'] && $saleId > 0) {
            $result['totals'] = $this->pedidoModel->getTotals($saleId);
            $result['details'] = $this->pedidoModel->getDetails($saleId);
        }

        if ($this->isAjax()) {
            $this->jsonResponse($result);
        }

        $this->redirect('mesas', $result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Elimina un ítem del pedido
     */
    public function eliminarProducto() {
        if (!$this->isPost()) {
            $this->jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        $detailId = (int) ($_POST['detail_id'] ?? 0);
        $saleId = (int) ($_POST['sale_id'] ?? 0);
        $tableId = (int) ($_POST['table_id'] ?? 0);

        $result = $this->pedidoModel->removeItem($detailId);

        if ($result['success'] && $saleId > 0) {
            $result['totals'] = $this->pedidoModel->getTotals($saleId);
            $result['details'] = $this->pedidoModel->getDetails($saleId);

            if ($tableId > 0) {
                $this->mesaModel->syncStatusFromOrders($tableId);
            }
        }

        if ($this->isAjax()) {
            $this->jsonResponse($result);
        }

        $this->redirect('mesas/pedido/' . $tableId, 'success', $result['message']);
    }

    /**
     * Guarda notas del pedido
     */
    public function guardarNotas() {
        if (!$this->isPost()) {
            $this->redirect('mesas');
        }

        $saleId = (int) ($_POST['sale_id'] ?? 0);
        $tableId = (int) ($_POST['table_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        $this->pedidoModel->updateNotes($saleId, $notes);

        if ($this->isAjax()) {
            $this->jsonResponse(['success' => true, 'message' => 'Notas guardadas.']);
        }

        $this->redirect('mesas/pedido/' . $tableId, 'success', 'Notas del pedido guardadas.');
    }

    /**
     * Cobrar pedido de mesa (POST / AJAX)
     */
    public function cobrarPedido() {
        if (!$this->isPost()) {
            $this->jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        if (!$this->cajaModel->isOpen()) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'La caja está cerrada. Debe abrir la caja antes de cobrar.',
                'caja_cerrada' => true
            ], 403);
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $saleId = (int) ($payload['sale_id'] ?? 0);
        $paymentData = [
            'payment_method'         => $payload['payment_method'] ?? '',
            'amount_received'        => $payload['amount_received'] ?? null,
            'transaction_reference'  => $payload['transaction_reference'] ?? ''
        ];

        $result = $this->facturacionModel->finalizePendingSale($saleId, $paymentData);
        $this->jsonResponse($result, $result['success'] ? 200 : 500);
    }

    /**
     * Cancela pedido pendiente y libera la mesa
     */
    public function cancelarPedido() {
        if (!$this->isPost()) {
            $this->redirect('mesas');
        }

        $saleId = (int) ($_POST['sale_id'] ?? 0);

        if ($this->pedidoModel->cancel($saleId)) {
            $this->redirect('mesas', 'success', 'Pedido cancelado. La mesa quedó libre.');
        } else {
            $this->redirect('mesas', 'error', 'No se pudo cancelar el pedido.');
        }
    }

    /**
     * Cambia estado manual de mesa (libre / reservada) sin pedido activo
     */
    public function cambiarEstado() {
        if (!$this->isPost()) {
            $this->redirect('mesas');
        }

        $tableId = (int) ($_POST['table_id'] ?? 0);
        $status = $_POST['status'] ?? '';

        $mesa = $this->mesaModel->getById($tableId);

        if (!$mesa) {
            $this->redirect('mesas', 'error', 'Mesa no encontrada.');
        }

        if (!empty($mesa['sale_id'])) {
            $this->redirect('mesas', 'error', 'No se puede cambiar el estado: la mesa tiene un pedido pendiente.');
        }

        $allowed = ['available', 'reserved'];
        if (!in_array($status, $allowed, true)) {
            $this->redirect('mesas', 'error', 'Estado no válido.');
        }

        $this->mesaModel->updateStatus($tableId, $status);

        $labels = [
            'available' => 'libre',
            'reserved'  => 'reservada'
        ];

        $this->redirect('mesas', 'success', 'Mesa marcada como ' . ($labels[$status] ?? $status) . '.');
    }

    private function renderPedidoView(array $mesa, array $pedido) {
        $categories = $this->productModel->getCategories();
        $products = $this->productModel->getActiveProducts();
        $details = $this->pedidoModel->getDetails((int) $pedido['id']);
        $totals = $this->pedidoModel->getTotals((int) $pedido['id']);

        $data = [
            'title'      => 'Pedido ' . $mesa['number'] . ' - MOKANA POS',
            'mesa'       => $mesa,
            'pedido'     => $pedido,
            'categories' => $categories,
            'products'   => $products,
            'details'    => $details,
            'totals'     => $totals,
            'cajaAbierta' => $this->cajaModel->isOpen()
        ];

        $this->view('mesas/pedido', $data);
    }

}
