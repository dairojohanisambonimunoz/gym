<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>inventario">Inventario</a></li>
                <li class="breadcrumb-item active">Ajuste</li>
            </ol>
        </nav>
        <h1 class="h3 mb-0"><i class="fas fa-sliders-h me-2 text-secondary"></i>Ajuste de inventario</h1>
        <p class="text-muted mb-0">Corrija el stock según conteo físico.</p>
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
                <form method="POST" action="<?php echo URL; ?>inventario/guardarAjuste">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label for="product_id" class="form-label">Producto <span class="text-danger">*</span></label>
                        <select name="product_id" id="product_id" class="form-select" required>
                            <option value="">Seleccione un producto...</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo (int) $product['id']; ?>"
                                    <?php echo ((int) $product['id'] === (int) $selectedId) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($selected): ?>
                        <div class="alert alert-secondary py-2">
                            Stock en sistema: <strong id="currentStockLabel"><?php echo (int) $selected['stock_qty']; ?></strong>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="new_stock" class="form-label">Stock real (conteo físico) <span class="text-danger">*</span></label>
                        <input type="number" name="new_stock" id="new_stock" class="form-control form-control-lg"
                               min="0" step="1" required
                               value="<?php echo $selected ? (int) $selected['stock_qty'] : ''; ?>">
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Motivo del ajuste</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2"
                                  placeholder="Ej: Conteo de inventario, corrección..."></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-secondary">
                            <i class="fas fa-check me-1"></i>Aplicar ajuste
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
        window.location.href = '<?php echo URL; ?>inventario/ajuste?product_id=' + this.value;
    }
});
</script>

<?php require_once 'views/layout/footer.php'; ?>
