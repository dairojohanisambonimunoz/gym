<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
    <title><?php echo htmlspecialchars($title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo URL; ?>assets/css/pos.css">
</head>
<body class="pos-body">

<div class="pos-app<?php echo !$cajaAbierta ? ' pos-app--caja-cerrada' : ''; ?>">
    <!-- Barra superior -->
    <header class="pos-header">
        <div class="pos-header__left">
            <a href="<?php echo URL; ?>" class="pos-btn pos-btn--icon" title="Volver">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="pos-header__brand">
                <i class="fas fa-cash-register"></i>
                <div>
                    <strong><?php echo htmlspecialchars($config['company_name'] ?? APP_NAME); ?></strong>
                    <small>Punto de Venta</small>
                </div>
            </div>
        </div>

        <div class="pos-header__search">
            <i class="fas fa-search"></i>
            <input type="search"
                   id="productSearch"
                   class="pos-search-input"
                   placeholder="Buscar producto, SKU o categoría..."
                   autocomplete="off"
                   inputmode="search">
            <button type="button" class="pos-search-clear d-none" id="clearSearch" aria-label="Limpiar búsqueda">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="pos-header__right">
            <a href="<?php echo URL; ?>caja" class="pos-caja-badge <?php echo $cajaAbierta ? 'pos-caja-badge--open' : 'pos-caja-badge--closed'; ?>" title="Ir a caja">
                <i class="fas fa-cash-register"></i>
                <span>Caja <?php echo $cajaAbierta ? 'Abierta' : 'Cerrada'; ?></span>
            </a>
            <button type="button" class="pos-btn pos-btn--cart-mobile d-lg-none" id="toggleCartBtn">
                <i class="fas fa-shopping-cart"></i>
                <span class="pos-badge" id="mobileCartCount">0</span>
            </button>
            <div class="pos-user">
                <i class="fas fa-user-circle"></i>
                <div>
                    <span><?php echo htmlspecialchars($userName); ?></span>
                    <small><?php echo htmlspecialchars($roleName); ?></small>
                </div>
            </div>
        </div>
    </header>

    <div class="pos-main">
        <!-- Panel de productos -->
        <section class="pos-products-panel">
            <!-- Filtros por categoría -->
            <div class="pos-categories" id="categoryFilters">
                <button type="button" class="pos-category-btn active" data-category="all">
                    <i class="fas fa-th-large"></i>
                    <span>Todos</span>
                </button>
                <?php foreach ($categories as $category): ?>
                    <button type="button"
                            class="pos-category-btn"
                            data-category="<?php echo (int) $category['id']; ?>">
                        <i class="fas fa-tag"></i>
                        <span><?php echo htmlspecialchars($category['name']); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Grid de productos -->
            <div class="pos-products-grid" id="productsGrid">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): ?>
                        <button type="button"
                                class="pos-product-card"
                                data-product-id="<?php echo (int) $product['id']; ?>"
                                data-category-id="<?php echo (int) $product['category_id']; ?>"
                                data-name="<?php echo htmlspecialchars(strtolower($product['name'])); ?>"
                                data-sku="<?php echo htmlspecialchars(strtolower($product['sku'])); ?>"
                                data-category-name="<?php echo htmlspecialchars(strtolower($product['category_name'])); ?>">
                            <span class="pos-product-card__category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                            <span class="pos-product-card__name"><?php echo htmlspecialchars($product['name']); ?></span>
                            <?php if (!empty($product['description'])): ?>
                                <span class="pos-product-card__desc"><?php echo htmlspecialchars($product['description']); ?></span>
                            <?php endif; ?>
                            <span class="pos-product-card__price">
                                <?php echo htmlspecialchars($config['currency_symbol']); ?>
                                <?php echo format_money($product['sale_price'], $config['currency_symbol'] ?? '$'); ?>
                            </span>
                            <span class="pos-product-card__add">
                                <i class="fas fa-plus"></i>
                            </span>
                        </button>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="pos-empty-state">
                        <i class="fas fa-box-open fa-3x mb-3"></i>
                        <p>No hay productos disponibles.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pos-no-results d-none" id="noResults">
                <i class="fas fa-search fa-2x mb-2"></i>
                <p>No se encontraron productos.</p>
            </div>
        </section>

        <!-- Panel del carrito -->
        <aside class="pos-cart-panel" id="cartPanel">
            <div class="pos-cart-panel__header">
                <h2><i class="fas fa-shopping-basket me-2"></i>Carrito</h2>
                <span class="pos-cart-count" id="cartItemCount">0 ítems</span>
            </div>

            <div class="pos-cart-items" id="cartItems">
                <div class="pos-cart-empty" id="emptyCartMessage">
                    <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                    <p>Toque un producto para agregarlo al carrito.</p>
                </div>
            </div>

            <div class="pos-cart-summary">
                <div class="pos-summary-row">
                    <span>Subtotal</span>
                    <strong id="cartSubtotal"><?php echo format_money(0, $config['currency_symbol'] ?? '$'); ?></strong>
                </div>
                <div class="pos-summary-row pos-summary-row--muted">
                    <span>Impuesto (<span id="taxRateLabel"><?php echo number_format((float) $config['tax_percentage'], 0); ?></span>%)</span>
                    <strong id="cartTax"><?php echo format_money(0, $config['currency_symbol'] ?? '$'); ?></strong>
                </div>
                <div class="pos-summary-row pos-summary-row--total">
                    <span>Total</span>
                    <strong id="cartTotal"><?php echo format_money(0, $config['currency_symbol'] ?? '$'); ?></strong>
                </div>

                <textarea id="saleNotes"
                          class="pos-notes-input"
                          rows="2"
                          placeholder="Notas de la venta (opcional)..."></textarea>

                <div class="pos-cart-actions">
                    <button type="button" class="pos-action-btn pos-action-btn--secondary" id="clearCartBtn">
                        <i class="fas fa-trash-alt me-1"></i>Vaciar
                    </button>
                    <button type="button" class="pos-action-btn pos-action-btn--warning" id="fiadoBtn" disabled>
                        <i class="fas fa-hand-holding-usd me-1"></i>Fiado
                    </button>
                    <button type="button" class="pos-action-btn pos-action-btn--primary" id="checkoutBtn" disabled>
                        <i class="fas fa-check-circle me-1"></i>Cobrar
                    </button>
                </div>
            </div>
        </aside>
    </div>

    <?php if (!$cajaAbierta): ?>
    <div class="pos-caja-blocked" id="cajaBlockedOverlay">
        <div class="pos-caja-blocked__content">
            <i class="fas fa-lock fa-3x mb-3"></i>
            <h2>Caja cerrada</h2>
            <p class="mb-0">No se permiten ventas hasta abrir la caja del turno.</p>
            <p class="mt-2">
                <a href="<?php echo URL; ?>caja" class="text-primary fw-bold text-decoration-none" style="pointer-events: auto;">
                    Presione aquí para ir a abrir caja
                </a>
            </p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Overlay móvil carrito -->
<div class="pos-cart-overlay d-lg-none" id="cartOverlay"></div>

<!-- Modal Fiado (Responsable) -->
<div class="modal fade" id="fiadoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="fas fa-hand-holding-usd me-2"></i>Registrar como Fiado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div id="fiadoSelectContainer">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Seleccione el responsable de la deuda *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <select id="fiadoCustomerSelect" class="form-select form-select-lg">
                                <option value="">-- Seleccionar cliente --</option>
                            </select>
                            <button class="btn btn-outline-primary" type="button" id="showAddCustomerBtn" title="Nuevo Cliente">
                                <i class="fas fa-user-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="fiadoAddCustomerContainer" style="display: none;">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-bold mb-0">Nuevo Cliente</label>
                            <button type="button" class="btn btn-sm btn-link text-decoration-none" id="hideAddCustomerBtn">
                                <i class="fas fa-arrow-left me-1"></i>Volver a la lista
                            </button>
                        </div>
                        <div class="row g-2">
                            <div class="col-12 mb-2">
                                <input type="text" id="newCustomerName" class="form-control" placeholder="Nombre completo *">
                            </div>
                            <div class="col-md-6">
                                <input type="text" id="newCustomerDocument" class="form-control" placeholder="Documento / DNI">
                            </div>
                            <div class="col-md-6">
                                <input type="text" id="newCustomerPhone" class="form-control" placeholder="Teléfono">
                            </div>
                        </div>
                        <div class="d-grid mt-3">
                            <button type="button" class="btn btn-primary" id="saveQuickCustomerBtn">
                                <i class="fas fa-save me-1"></i>Guardar Cliente
                            </button>
                        </div>
                    </div>
                    <hr>
                </div>

                <div class="alert alert-info border-0 shadow-sm mb-0">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-info-circle fa-2x me-3"></i>
                        <div>
                            <strong>Importante:</strong> Los fiados no se eliminan al cerrar la caja y deben ser cobrados manualmente en la sección de <strong>Fiados</strong>.
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="pos-action-btn pos-action-btn--secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="pos-action-btn pos-action-btn--primary" id="confirmFiadoBtn">
                    <i class="fas fa-save me-1"></i>Confirmar Fiado
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal éxito -->
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body text-center p-4">
                <div class="pos-success-icon mb-3">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h4 class="mb-2">Venta completada</h4>
                <p class="text-muted mb-1">Factura: <strong id="successInvoice">-</strong></p>
                <p class="fs-4 fw-bold text-primary mb-1" id="successTotal"><?php echo format_money(0, $config['currency_symbol'] ?? '$'); ?></p>
                <p class="text-muted mb-1 d-none" id="successChangeRow">Cambio: <strong id="successChange"><?php echo format_money(0, $config['currency_symbol'] ?? '$'); ?></strong></p>
                <p class="small text-muted mb-3" id="successPaymentMethod"></p>
                <a href="#" target="_blank" rel="noopener" class="pos-action-btn pos-action-btn--secondary w-100 mb-2" id="printInvoiceBtn">
                    <i class="fas fa-print me-2"></i>Imprimir factura
                </a>
                <button type="button" class="pos-action-btn pos-action-btn--primary w-100" data-bs-dismiss="modal">
                    Nueva venta
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast-container position-fixed bottom-0 start-50 translate-middle-x p-3">
    <div id="posToast" class="toast align-items-center text-bg-dark border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="posToastMessage"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script>
window.POS_CONFIG = {
    baseUrl: <?php echo json_encode(URL); ?>,
    currency: <?php echo json_encode($config['currency_symbol']); ?>,
    taxRate: <?php echo json_encode((float) $config['tax_percentage']); ?>,
    products: <?php echo json_encode($products, JSON_UNESCAPED_UNICODE); ?>,
    cajaAbierta: <?php echo $cajaAbierta ? 'true' : 'false'; ?>
};
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo URL; ?>assets/js/facturacion.js"></script>
<script src="<?php echo URL; ?>assets/js/pos.js"></script>
</body>
</html>
