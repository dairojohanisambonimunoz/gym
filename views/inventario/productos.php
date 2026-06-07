<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-7">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>inventario">Inventario</a></li>
                <li class="breadcrumb-item active">Productos</li>
            </ol>
        </nav>
        <h1 class="h3 mb-0"><i class="fas fa-box me-2 text-primary"></i>Gestión de productos</h1>
        <p class="text-muted mb-0">Crear, editar precios y administrar el catálogo del POS.</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <a href="<?php echo URL; ?>inventario" class="btn btn-outline-secondary btn-sm me-1">
            <i class="fas fa-warehouse me-1"></i>Stock
        </a>
        <a href="<?php echo URL; ?>inventario/productoCrear" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>Nuevo producto
        </a>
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

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?php echo URL; ?>inventario/productos" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Buscar</label>
                <input type="search" name="q" class="form-control" placeholder="Nombre o SKU..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Categoría</label>
                <select name="category_id" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>"
                            <?php echo ((int) ($categoryId ?? 0) === (int) $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i>Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>SKU</th>
                        <th class="text-end">Precio venta</th>
                        <th class="text-end">Precio compra</th>
                        <th class="text-center">Stock</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($products)): ?>
                        <?php foreach ($products as $p): ?>
                        <tr class="<?php echo !$p['status'] ? 'table-secondary' : ''; ?>">
                            <td>
                                <strong><?php echo htmlspecialchars($p['name']); ?></strong>
                                <?php if (!empty($p['description'])): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($p['description'], 0, 50)); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                            <td><code><?php echo htmlspecialchars($p['sku'] ?? '—'); ?></code></td>
                            <td class="text-end">
                                <span class="fw-bold text-primary">
                                    <?php echo format_money($p['sale_price'], $currency); ?>
                                </span>
                            </td>
                            <td class="text-end text-muted">
                                <?php echo format_money($p['purchase_price'], $currency); ?>
                            </td>
                            <td class="text-center">
                                <?php echo (int) $p['stock_qty']; ?>
                                <small class="text-muted d-block">mín. <?php echo (int) $p['min_stock']; ?></small>
                            </td>
                            <td class="text-center">
                                <?php if ($p['status']): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?php echo URL; ?>inventario/productoEditar/<?php echo (int) $p['id']; ?>"
                                   class="btn btn-sm btn-outline-primary" title="Editar precio y datos">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($p['status']): ?>
                                <form method="POST" action="<?php echo URL; ?>inventario/productoEliminar/<?php echo (int) $p['id']; ?>"
                                      class="d-inline" onsubmit="return confirm('¿Desactivar este producto? No aparecerá en el POS.');">
                                    <?php echo csrf_input(); ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                No hay productos. <a href="<?php echo URL; ?>inventario/productoCrear">Crear el primero</a>.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
