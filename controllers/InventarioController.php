<?php

class InventarioController extends Controller {
    protected ?string $module = 'inventario';

    private InventarioModel $inventarioModel;
    private ProductModel $productModel;

    public function __construct() {
        parent::__construct();
        $this->inventarioModel = $this->model('InventarioModel');
        $this->productModel = $this->model('ProductModel');
    }

    public function index() {
        $search = trim($_GET['q'] ?? '');
        $stockList = $this->inventarioModel->getStockList($search);
        $lowStock = $this->inventarioModel->getLowStockProducts(50);

        $lowCount = 0;
        $outCount = 0;
        foreach ($stockList as $p) {
            if ($p['is_low']) $lowCount++;
            if ($p['is_out']) $outCount++;
        }

        $config = $this->model('ConfiguracionModel')->getPrimary();

        $this->view('inventario/index', [
            'title'     => 'Inventario - ' . APP_NAME,
            'stockList' => $stockList,
            'lowStock'  => $lowStock,
            'stats'     => [
                'total_products' => count($stockList),
                'low_stock'      => $lowCount,
                'out_of_stock'   => $outCount
            ],
            'search'    => $search,
            'currency'  => $config['currency_symbol'] ?? '$'
        ]);
    }

    public function entrada() {
        $this->renderMovementForm('entry', 'Entrada de inventario', 'inventario/guardarEntrada');
    }

    public function salida() {
        $this->renderMovementForm('exit', 'Salida de inventario', 'inventario/guardarSalida');
    }

    public function ajuste() {
        $selectedId = (int) ($_GET['product_id'] ?? 0);
        $this->view('inventario/ajuste', [
            'title'      => 'Ajuste de inventario - ' . APP_NAME,
            'products'   => $this->productModel->getActiveProducts(),
            'selected'   => $selectedId > 0 ? $this->inventarioModel->getProductStock($selectedId) : null,
            'selectedId' => $selectedId
        ]);
    }

    public function kardex() {
        $filters = [
            'product_id'    => (int) ($_GET['product_id'] ?? 0) ?: null,
            'movement_type' => $_GET['movement_type'] ?? '',
            'date_from'     => $_GET['date_from'] ?? '',
            'date_to'       => $_GET['date_to'] ?? ''
        ];
        if ($filters['movement_type'] === '') {
            $filters['movement_type'] = null;
        }

        $this->view('inventario/kardex', [
            'title'         => 'Kardex - ' . APP_NAME,
            'products'      => $this->productModel->getActiveProducts(),
            'movements'     => $this->inventarioModel->getKardex($filters),
            'movementTypes' => InventarioModel::MOVEMENT_TYPES,
            'filters'       => $filters
        ]);
    }

    public function guardarEntrada() {
        $this->handleMovementSave('entry');
    }

    public function guardarSalida() {
        $this->handleMovementSave('exit');
    }

    public function guardarAjuste() {
        if (!$this->isPost()) {
            $this->redirect('inventario/ajuste');
        }

        $productId = (int) ($_POST['product_id'] ?? 0);
        $result = $this->inventarioModel->registerAdjustment(
            $productId,
            (int) ($_POST['new_stock'] ?? -1),
            Auth::userId(),
            trim($_POST['notes'] ?? '')
        );

        $this->redirect('inventario/ajuste?product_id=' . $productId, $result['success'] ? 'success' : 'error', $result['message']);
    }

    public function alertas() {
        $this->jsonResponse([
            'count'    => $this->inventarioModel->countLowStockProducts(),
            'products' => $this->inventarioModel->getLowStockProducts(10)
        ]);
    }

    /**
     * CRUD de productos (precio, stock, categoría)
     */
    public function productos() {
        $search = trim($_GET['q'] ?? '');
        $categoryId = (int) ($_GET['category_id'] ?? 0) ?: null;
        $configModel = $this->model('ConfiguracionModel');
        $config = $configModel->getPrimary();

        $this->view('inventario/productos', [
            'title'      => 'Productos - ' . APP_NAME,
            'products'   => $this->productModel->getAllForManage($search, $categoryId),
            'categories' => $this->productModel->getCategories(),
            'search'     => $search,
            'categoryId' => $categoryId,
            'currency'   => $config['currency_symbol'] ?? '$'
        ]);
    }

    public function productoCrear() {
        $configModel = $this->model('ConfiguracionModel');
        $config = $configModel->getPrimary();

        $this->view('inventario/producto_form', [
            'title'      => 'Nuevo producto - ' . APP_NAME,
            'product'    => $this->emptyProduct(),
            'categories' => $this->productModel->getCategories(),
            'currency'   => $config['currency_symbol'] ?? '$',
            'isEdit'     => false
        ]);
    }

    public function productoGuardar() {
        $this->handleProductSave(false);
    }

    public function productoEditar($id = null) {
        $product = $this->productModel->getByIdForEdit((int) $id);
        if (!$product) {
            $this->redirect('inventario/productos', 'error', 'Producto no encontrado.');
        }

        $configModel = $this->model('ConfiguracionModel');
        $config = $configModel->getPrimary();

        $this->view('inventario/producto_form', [
            'title'      => 'Editar producto - ' . APP_NAME,
            'product'    => $product,
            'categories' => $this->productModel->getCategories(),
            'currency'   => $config['currency_symbol'] ?? '$',
            'isEdit'     => true
        ]);
    }

    public function productoActualizar($id = null) {
        $this->handleProductSave(true, (int) $id);
    }

    public function productoEliminar($id = null) {
        if (!$this->isPost()) {
            $this->redirect('inventario/productos');
        }

        $result = $this->productModel->delete((int) $id);
        $this->redirect('inventario/productos', $result['success'] ? 'success' : 'error', $result['message']);
    }

    private function handleProductSave(bool $isUpdate, int $id = 0): void {
        if (!$this->isPost()) {
            $this->redirect('inventario/productos');
        }

        $errors = $this->productModel->validateInput($_POST, $isUpdate);
        if (!empty($errors)) {
            $this->redirect(
                $isUpdate ? 'inventario/productoEditar/' . $id : 'inventario/productoCrear',
                'error',
                implode(' ', $errors)
            );
        }

        $data = $this->productModel->sanitizeInput($_POST);
        $result = $isUpdate
            ? $this->productModel->update($id, $data)
            : $this->productModel->create($data);

        $this->redirect('inventario/productos', $result['success'] ? 'success' : 'error', $result['message']);
    }

    private function emptyProduct(): array {
        return [
            'id'              => 0,
            'category_id'     => '',
            'sku'             => '',
            'name'            => '',
            'description'     => '',
            'purchase_price'  => 0,
            'sale_price'      => '',
            'stock_qty'       => 0,
            'min_stock'       => 5,
            'status'          => 1
        ];
    }

    private function renderMovementForm(string $type, string $title, string $action): void {
        $selectedId = (int) ($_GET['product_id'] ?? 0);
        $this->view('inventario/movimiento', [
            'title'      => $title . ' - ' . APP_NAME,
            'type'       => $type,
            'action'     => $action,
            'products'   => $this->productModel->getActiveProducts(),
            'selected'   => $selectedId > 0 ? $this->inventarioModel->getProductStock($selectedId) : null,
            'selectedId' => $selectedId
        ]);
    }

    private function handleMovementSave(string $type): void {
        if (!$this->isPost()) {
            $this->redirect('inventario');
        }

        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        $result = $type === 'entry'
            ? $this->inventarioModel->registerEntry($productId, $quantity, Auth::userId(), $notes)
            : $this->inventarioModel->registerExit($productId, $quantity, Auth::userId(), $notes);

        $redirect = 'inventario/' . ($type === 'entry' ? 'entrada' : 'salida') . '?product_id=' . $productId;
        $this->redirect($redirect, $result['success'] ? 'success' : 'error', $result['message']);
    }
}
