<?php

class PosController extends Controller {
    protected ?string $module = 'pos';

    private ProductModel $productModel;
    private PosModel $posModel;
    private CajaModel $cajaModel;
    private FacturacionModel $facturacionModel;

    public function __construct() {
        parent::__construct();
        $this->productModel = $this->model('ProductModel');
        $this->posModel = $this->model('PosModel');
        $this->cajaModel = $this->model('CajaModel');
        $this->facturacionModel = $this->model('FacturacionModel');
    }

    /**
     * Pantalla principal del POS
     */
    public function index() {
        $products = $this->productModel->getActiveProducts();
        $categories = $this->productModel->getCategories();
        $config = $this->posModel->getConfiguration();

        $productsForJs = array_map(function ($product) {
            return [
                'id'            => (int) $product['id'],
                'name'          => $product['name'],
                'sku'           => $product['sku'] ?? '',
                'description'   => $product['description'] ?? '',
                'sale_price'    => (float) $product['sale_price'],
                'category_id'   => (int) $product['category_id'],
                'category_name' => $product['category_name']
            ];
        }, $products);

        $cajaAbierta = $this->cajaModel->isOpen();

        $data = [
            'title'       => 'Punto de Venta - MOKANA POS',
            'products'    => $productsForJs,
            'categories'  => $categories,
            'config'      => $config,
            'userName'    => $_SESSION['full_name'] ?? 'Usuario',
            'roleName'    => $_SESSION['role_name'] ?? '',
            'cajaAbierta' => $cajaAbierta,
            'cajaSummary' => $cajaAbierta ? $this->cajaModel->getSessionSummary() : null
        ];

        $this->view('pos/index', $data);
    }

    /**
     * Procesa la venta del carrito (POST / AJAX)
     */
    public function procesarVenta() {
        if (!$this->isPost()) {
            $this->jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        if (!$this->cajaModel->isOpen()) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'La caja está cerrada. Debe abrir la caja antes de registrar ventas.',
                'caja_cerrada' => true
            ], 403);
        }

        $payload = json_decode(file_get_contents('php://input'), true);

        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $items = $payload['items'] ?? [];
        $notes = trim($payload['notes'] ?? '');
        $paymentData = [
            'payment_method'         => $payload['payment_method'] ?? '',
            'amount_received'        => $payload['amount_received'] ?? null,
            'transaction_reference'  => $payload['transaction_reference'] ?? ''
        ];

        if (!is_array($items) || empty($items)) {
            $this->jsonResponse(['success' => false, 'message' => 'No hay productos en el carrito.'], 400);
        }

        $sanitizedItems = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);
            $price = (float) ($item['price'] ?? 0);

            if ($productId <= 0 || $quantity <= 0 || $price < 0) {
                continue;
            }

            $product = $this->productModel->getById($productId);
            if (!$product) {
                continue;
            }

            $sanitizedItems[] = [
                'product_id' => $productId,
                'quantity'   => $quantity,
                'price'      => (float) $product['sale_price']
            ];
        }

        if (empty($sanitizedItems)) {
            $this->jsonResponse(['success' => false, 'message' => 'Los productos del carrito no son válidos.'], 400);
        }

        $result = $this->facturacionModel->createAndFinalizeSale(
            Auth::userId(),
            $sanitizedItems,
            $paymentData,
            $notes
        );
        $this->jsonResponse($result, $result['success'] ? 200 : 500);
    }

    /**
     * Procesa una venta como fiado (POST / AJAX)
     */
    public function procesarFiado() {
        if (!$this->isPost()) {
            $this->jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $items = $payload['items'] ?? [];
        $notes = trim($payload['notes'] ?? '');
        $customerId = (int) ($payload['customer_id'] ?? 0);

        if ($customerId <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Debe seleccionar un responsable (cliente) para el fiado.'], 400);
        }

        if (empty($items)) {
            $this->jsonResponse(['success' => false, 'message' => 'No hay productos en el carrito.'], 400);
        }

        // Crear la venta primero como pendiente
        $result = $this->posModel->createSale(Auth::userId(), $items, $notes, 'pending');
        
        if (!$result['success']) {
            $this->jsonResponse($result, 500);
        }

        $saleId = $result['sale_id'];

        // Registrar como fiado usando el nuevo modelo
        $fiadosModel = $this->model('FiadosModel');
        $fiadoResult = $fiadosModel->createFiado((int) $saleId, $customerId);

        $this->jsonResponse($fiadoResult, $fiadoResult['success'] ? 200 : 500);
    }

    /**
     * Obtiene lista de clientes para el modal de fiados
     */
    public function getClientes() {
        $fiadosModel = $this->model('FiadosModel');
        $this->jsonResponse($fiadosModel->getCustomers());
    }

    /**
     * Crea un nuevo cliente de forma rápida vía AJAX
     */
    public function crearCliente() {
        if (!$this->isPost()) {
            $this->jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $data = [
            'name'     => trim($payload['name'] ?? ''),
            'document' => trim($payload['document'] ?? ''),
            'phone'    => trim($payload['phone'] ?? '')
        ];

        if ($data['name'] === '') {
            $this->jsonResponse(['success' => false, 'message' => 'El nombre es obligatorio.'], 400);
        }

        $fiadosModel = $this->model('FiadosModel');
        $result = $fiadosModel->createCustomer($data);

        $this->jsonResponse($result, $result['success'] ? 200 : 500);
    }
}
