<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h1 class="h3 mb-1"><i class="fas fa-boxes me-2 text-primary"></i>Inventario</h1>
        <p class="text-muted mb-0">Control de stock, movimientos y kardex.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URL; ?>inventario/productos" class="btn btn-primary btn-sm me-1 mb-1">
            <i class="fas fa-box me-1"></i>Productos / Precios
        </a>
        <div class="btn-group">
            <a href="<?php echo URL; ?>inventario/entrada" class="btn btn-success btn-sm">
                <i class="fas fa-arrow-down me-1"></i>Entrada
            </a>
            <a href="<?php echo URL; ?>inventario/salida" class="btn btn-warning btn-sm">
                <i class="fas fa-arrow-up me-1"></i>Salida
            </a>
            <a href="<?php echo URL; ?>inventario/ajuste" class="btn btn-secondary btn-sm">
                <i class="fas fa-sliders-h me-1"></i>Ajuste
            </a>
            <a href="<?php echo URL; ?>inventario/kardex" class="btn btn-primary btn-sm">
                <i class="fas fa-history me-1"></i>Kardex
            </a>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($lowStock)): ?>
<div class="alert alert-warning border-0 shadow-sm mb-4">
    <div class="d-flex align-items-start">
        <i class="fas fa-exclamation-triangle fa-lg me-3 mt-1"></i>
        <div class="flex-grow-1">
            <strong>Alerta de stock mínimo</strong> — <?php echo count($lowStock); ?> producto(s) requieren reposición:
            <ul class="mb-0 mt-2 small">
                <?php foreach (array_slice($lowStock, 0, 8) as $item): ?>
                    <li>
                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                        (<?php echo htmlspecialchars($item['sku'] ?? ''); ?>):
                        <span class="text-danger fw-bold"><?php echo (int) $item['stock_qty']; ?></span>
                        / mín. <?php echo (int) $item['min_stock']; ?>
                        <a href="<?php echo URL; ?>inventario/entrada?product_id=<?php echo (int) $item['id']; ?>" class="ms-1">Entrada</a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if (count($lowStock) > 8): ?>
                <small class="text-muted">Y <?php echo count($lowStock) - 8; ?> más en la tabla inferior.</small>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-start border-4 border-primary shadow-sm h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase fw-bold">Productos activos</small>
                <h4 class="mb-0 mt-1"><?php echo (int) $stats['total_products']; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-start border-4 border-warning shadow-sm h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase fw-bold">Stock bajo / mínimo</small>
                <h4 class="mb-0 mt-1 text-warning"><?php echo (int) $stats['low_stock']; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-start border-4 border-danger shadow-sm h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase fw-bold">Sin stock</small>
                <h4 class="mb-0 mt-1 text-danger"><?php echo (int) $stats['out_of_stock']; ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="m-0 fw-bold text-primary"><i class="fas fa-warehouse me-2"></i>Stock actual</h6>
        <form method="GET" action="<?php echo URL; ?>inventario" class="d-flex gap-2">
            <input type="search" name="q" class="form-control form-control-sm"
                   placeholder="Buscar producto o SKU..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary">Buscar</button>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>SKU</th>
                        <th class="text-end">Precio</th>
                        <th class="text-center">Stock</th>
                        <th class="text-center">Mínimo</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($stockList)): ?>
                        <?php foreach ($stockList as $item): ?>
                            <tr class="<?php echo $item['is_low'] ? 'table-warning' : ''; ?>">
                                <td class="fw-semibold"><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                <td><code><?php echo htmlspecialchars($item['sku'] ?? '-'); ?></code></td>
                                <td class="text-end">
                                    <a href="<?php echo URL; ?>inventario/productoEditar/<?php echo (int) $item['id']; ?>"
                                       class="text-decoration-none fw-semibold" title="Editar precio">
                                        <?php echo format_money($item['sale_price'] ?? 0, $currency ?? '$'); ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold <?php echo $item['is_out'] ? 'text-danger' : ($item['is_low'] ? 'text-warning' : 'text-success'); ?>">
                                        <?php echo (int) $item['stock_qty']; ?>
                                    </span>
                                </td>
                                <td class="text-center"><?php echo (int) $item['min_stock']; ?></td>
                                <td class="text-center">
                                    <?php if ($item['is_out']): ?>
                                        <span class="badge bg-danger">Agotado</span>
                                    <?php elseif ($item['is_low']): ?>
                                        <span class="badge bg-warning text-dark">Bajo</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">OK</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?php echo URL; ?>inventario/productoEditar/<?php echo (int) $item['id']; ?>"
                                       class="btn btn-sm btn-outline-primary" title="Editar producto">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?php echo URL; ?>inventario/kardex?product_id=<?php echo (int) $item['id']; ?>"
                                       class="btn btn-sm btn-outline-secondary" title="Kardex">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No hay productos.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
