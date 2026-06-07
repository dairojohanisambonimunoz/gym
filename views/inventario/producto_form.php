<?php
$p = $product;
$action = $isEdit
    ? URL . 'inventario/productoActualizar/' . (int) $p['id']
    : URL . 'inventario/productoGuardar';
require_once 'views/layout/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>inventario">Inventario</a></li>
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>inventario/productos">Productos</a></li>
                <li class="breadcrumb-item active"><?php echo $isEdit ? 'Editar' : 'Nuevo'; ?></li>
            </ol>
        </nav>
        <h1 class="h3 mb-0"><?php echo htmlspecialchars($title); ?></h1>
    </div>
</div>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="<?php echo $action; ?>">
    <?php echo csrf_input(); ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-info-circle me-2 text-primary"></i>Información del producto
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="name" class="form-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required
                                   value="<?php echo htmlspecialchars($p['name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="sku" class="form-label">SKU / Código</label>
                            <input type="text" class="form-control" id="sku" name="sku"
                                   value="<?php echo htmlspecialchars($p['sku'] ?? ''); ?>"
                                   placeholder="Ej: BEB001">
                        </div>
                        <div class="col-md-6">
                            <label for="category_id" class="form-label">Categoría <span class="text-danger">*</span></label>
                            <select name="category_id" id="category_id" class="form-select" required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int) $cat['id']; ?>"
                                        <?php echo ((int) ($p['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Descripción</label>
                            <textarea class="form-control" id="description" name="description" rows="2"
                                      placeholder="Descripción para el menú / POS..."><?php echo htmlspecialchars($p['description'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-primary">
                <div class="card-header bg-primary text-white fw-bold">
                    <i class="fas fa-tag me-2"></i>Precios
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="sale_price" class="form-label">
                                Precio de venta <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text"><?php echo htmlspecialchars($currency); ?></span>
                                <input type="number" class="form-control fw-bold" id="sale_price" name="sale_price"
                                       min="0" step="1" required
                                       value="<?php echo (int) round((float) ($p['sale_price'] ?? 0)); ?>">
                            </div>
                            <small class="text-muted">Precio que se cobra en POS y mesas.</small>
                        </div>
                        <div class="col-md-6">
                            <label for="purchase_price" class="form-label">Precio de compra</label>
                            <div class="input-group">
                                <span class="input-group-text"><?php echo htmlspecialchars($currency); ?></span>
                                <input type="number" class="form-control" id="purchase_price" name="purchase_price"
                                       min="0" step="1"
                                       value="<?php echo (int) round((float) ($p['purchase_price'] ?? 0)); ?>">
                            </div>
                            <small class="text-muted">Costo interno (opcional).</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    <i class="fas fa-warehouse me-2"></i>Inventario
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="stock_qty" class="form-label">Stock actual</label>
                        <input type="number" class="form-control form-control-lg" id="stock_qty" name="stock_qty"
                               min="0" step="1"
                               value="<?php echo (int) ($p['stock_qty'] ?? 0); ?>">
                    </div>
                    <div class="mb-3">
                        <label for="min_stock" class="form-label">Stock mínimo (alerta)</label>
                        <input type="number" class="form-control" id="min_stock" name="min_stock"
                               min="0" step="1"
                               value="<?php echo (int) ($p['min_stock'] ?? 5); ?>">
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="status" name="status" value="1"
                            <?php echo !empty($p['status']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="status">Producto activo en POS</label>
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-1"></i><?php echo $isEdit ? 'Guardar cambios' : 'Crear producto'; ?>
                </button>
                <a href="<?php echo URL; ?>inventario/productos" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </div>
    </div>
</form>

<?php require_once 'views/layout/footer.php'; ?>
