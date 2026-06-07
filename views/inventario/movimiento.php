<?php
$isEntry = ($type ?? '') === 'entry';
$icon = $isEntry ? 'arrow-down' : 'arrow-up';
$btnClass = $isEntry ? 'success' : 'warning';
require_once 'views/layout/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>inventario">Inventario</a></li>
                <li class="breadcrumb-item active"><?php echo $isEntry ? 'Entrada' : 'Salida'; ?></li>
            </ol>
        </nav>
        <h1 class="h3 mb-0">
            <i class="fas fa-<?php echo $icon; ?> me-2 text-<?php echo $btnClass; ?>"></i>
            <?php echo htmlspecialchars($title); ?>
        </h1>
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

<div class="row">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="<?php echo URL . $action; ?>" id="movementForm">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label for="product_id" class="form-label">Producto <span class="text-danger">*</span></label>
                        <select name="product_id" id="product_id" class="form-select" required>
                            <option value="">Seleccione un producto...</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo (int) $product['id']; ?>"
                                    <?php echo ((int) $product['id'] === (int) $selectedId) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($product['name']); ?>
                                    <?php if (!empty($product['sku'])): ?>
                                        (<?php echo htmlspecialchars($product['sku']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($selected): ?>
                        <div class="alert alert-info py-2">
                            Stock actual: <strong><?php echo (int) $selected['stock_qty']; ?></strong>
                            · Mínimo: <?php echo (int) $selected['min_stock']; ?>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="quantity" class="form-label">Cantidad <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" id="quantity" class="form-control form-control-lg"
                               min="1" step="1" required value="1">
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Motivo / Notas</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2"
                                  placeholder="<?php echo $isEntry ? 'Ej: Compra proveedor, reposición...' : 'Ej: Merma, consumo interno...'; ?>"></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-<?php echo $btnClass; ?>">
                            <i class="fas fa-save me-1"></i>Registrar <?php echo $isEntry ? 'entrada' : 'salida'; ?>
                        </button>
                        <a href="<?php echo URL; ?>inventario" class="btn btn-outline-secondary">Volver</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('product_id').addEventListener('change', function () {
    if (this.value) {
        window.location.href = '<?php echo URL; ?>inventario/<?php echo $isEntry ? 'entrada' : 'salida'; ?>?product_id=' + this.value;
    }
});
</script>

<?php require_once 'views/layout/footer.php'; ?>
