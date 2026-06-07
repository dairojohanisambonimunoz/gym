<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-3 align-items-center">
    <div class="col-md-7">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>mesas">Mesas</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($mesa['number']); ?></li>
            </ol>
        </nav>
        <h1 class="h3 mb-0">
            <i class="fas fa-receipt me-2 text-primary"></i>
            Pedido - <?php echo htmlspecialchars($mesa['number']); ?>
        </h1>
        <p class="text-muted mb-0">
            <?php echo htmlspecialchars($mesa['location']); ?> ·
            Capacidad: <?php echo (int) $mesa['capacity']; ?> ·
            Pedido #<?php echo (int) $pedido['id']; ?>
        </p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URL; ?>mesas" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i>Mesas
        </a>
        <form method="POST" action="<?php echo URL; ?>mesas/cancelarPedido" class="d-inline"
              onsubmit="return confirm('¿Cancelar este pedido y liberar la mesa?');">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="sale_id" value="<?php echo (int) $pedido['id']; ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-times me-1"></i>Cancelar pedido
            </button>
        </form>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Catálogo de productos -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="m-0 fw-bold text-primary"><i class="fas fa-utensils me-2"></i>Agregar productos</h6>
                    <div class="btn-group btn-group-sm flex-wrap" role="group">
                        <button type="button" class="btn btn-outline-primary active product-filter" data-category="all">Todos</button>
                        <?php foreach ($categories as $category): ?>
                            <button type="button" class="btn btn-outline-primary product-filter"
                                    data-category="<?php echo (int) $category['id']; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($products)): ?>
                    <div class="row g-3" id="productsGrid">
                        <?php foreach ($products as $product): ?>
                            <div class="col-sm-6 col-xl-4 product-item" data-category="<?php echo (int) $product['category_id']; ?>">
                                <div class="card product-card h-100 border-0 shadow-sm">
                                    <div class="card-body d-flex flex-column">
                                        <span class="badge bg-light text-muted mb-2 align-self-start">
                                            <?php echo htmlspecialchars($product['category_name']); ?>
                                        </span>
                                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                        <?php if (!empty($product['description'])): ?>
                                            <p class="text-muted small mb-3"><?php echo htmlspecialchars($product['description']); ?></p>
                                        <?php else: ?>
                                            <p class="text-muted small mb-3">&nbsp;</p>
                                        <?php endif; ?>
                                        <div class="mt-auto d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-primary">
                                                <?php echo format_money($product['sale_price'], $totals['currency_symbol']); ?>
                                            </span>
                                            <button type="button"
                                                    class="btn btn-primary btn-sm btn-add-product"
                                                    data-product-id="<?php echo (int) $product['id']; ?>"
                                                    data-product-name="<?php echo htmlspecialchars($product['name']); ?>">
                                                <i class="fas fa-plus me-1"></i>Agregar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        No hay productos disponibles. Agregue productos en la base de datos para tomar pedidos.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Resumen del pedido -->
    <div class="col-lg-4">
        <div class="card shadow-sm pedido-summary sticky-lg-top" style="top: 1rem;">
            <div class="card-header bg-dark text-white py-3">
                <h6 class="m-0"><i class="fas fa-shopping-basket me-2"></i>Pedido activo</h6>
            </div>
            <div class="card-body p-0">
                <div id="orderItemsList">
                    <?php if (!empty($details)): ?>
                        <?php foreach ($details as $detail): ?>
                            <div class="order-item border-bottom p-3" data-detail-id="<?php echo (int) $detail['id']; ?>">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <strong><?php echo htmlspecialchars($detail['product_name']); ?></strong>
                                        <small class="d-block text-muted">
                                            <?php echo format_money($detail['price'], $totals['currency_symbol']); ?> c/u
                                        </small>
                                    </div>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-remove-item"
                                            data-detail-id="<?php echo (int) $detail['id']; ?>"
                                            title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="input-group input-group-sm qty-control" style="width: 130px;">
                                        <button type="button" class="btn btn-outline-secondary btn-qty-minus">-</button>
                                        <input type="number" class="form-control text-center qty-input"
                                               value="<?php echo (int) $detail['quantity']; ?>" min="1">
                                        <button type="button" class="btn btn-outline-secondary btn-qty-plus">+</button>
                                    </div>
                                    <strong class="item-total">
                                        <?php echo format_money($detail['total'], $totals['currency_symbol']); ?>
                                    </strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted" id="emptyOrderMessage">
                            <i class="fas fa-shopping-cart fa-2x mb-2 opacity-50"></i>
                            <p class="mb-0">El pedido está vacío. Agregue productos del menú.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-footer bg-white">
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal</span>
                    <span id="orderSubtotal">
                        <?php echo format_money($totals['subtotal'], $totals['currency_symbol']); ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between mb-2 text-muted">
                    <span>Impuesto (<?php echo number_format($totals['tax_percentage'], 0); ?>%)</span>
                    <span id="orderTax">
                        <?php echo format_money($totals['tax'], $totals['currency_symbol']); ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                    <span>Total</span>
                    <span id="orderTotal" class="text-primary">
                        <?php echo format_money($totals['total'], $totals['currency_symbol']); ?>
                    </span>
                </div>

                <button type="button"
                        class="btn btn-success w-100 mb-2 fw-bold"
                        id="cobrarPedidoBtn"
                        <?php echo (empty($details) || empty($cajaAbierta)) ? 'disabled' : ''; ?>
                        title="<?php echo empty($cajaAbierta) ? 'Abra la caja para cobrar' : ''; ?>">
                    <i class="fas fa-cash-register me-1"></i>Cobrar y liberar mesa
                </button>
                <?php if (empty($cajaAbierta)): ?>
                    <p class="small text-danger text-center mb-2">
                        <i class="fas fa-lock me-1"></i>Caja cerrada — <a href="<?php echo URL; ?>caja">Abrir caja</a>
                    </p>
                <?php endif; ?>

                <form method="POST" action="<?php echo URL; ?>mesas/guardarNotas" id="notesForm">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="sale_id" value="<?php echo (int) $pedido['id']; ?>">
                    <input type="hidden" name="table_id" value="<?php echo (int) $mesa['id']; ?>">
                    <label for="orderNotes" class="form-label small text-muted">Notas del pedido</label>
                    <textarea class="form-control mb-2" id="orderNotes" name="notes" rows="2"
                              placeholder="Ej: Sin cebolla, mesa cumpleaños..."><?php echo htmlspecialchars($pedido['notes'] ?? ''); ?></textarea>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                        <i class="fas fa-save me-1"></i>Guardar notas
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div id="pedidoToast" class="toast align-items-center text-bg-success border-0 position-fixed bottom-0 end-0 m-3" role="alert">
    <div class="d-flex">
        <div class="toast-body" id="pedidoToastMessage">Producto agregado.</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
</div>

<script>
window.PEDIDO_CONFIG = {
    baseUrl: <?php echo json_encode(URL); ?>,
    saleId: <?php echo (int) $pedido['id']; ?>,
    tableId: <?php echo (int) $mesa['id']; ?>,
    currency: <?php echo json_encode($totals['currency_symbol']); ?>,
    cajaAbierta: <?php echo !empty($cajaAbierta) ? 'true' : 'false'; ?>,
    currentTotal: <?php echo json_encode((float) $totals['total']); ?>
};
</script>
<script src="<?php echo URL; ?>assets/js/facturacion.js"></script>
<script src="<?php echo URL; ?>assets/js/pedido.js"></script>

<?php require_once 'views/layout/footer.php'; ?>
