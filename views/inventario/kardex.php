<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?php echo URL; ?>inventario">Inventario</a></li>
                <li class="breadcrumb-item active">Kardex</li>
            </ol>
        </nav>
        <h1 class="h3 mb-0"><i class="fas fa-history me-2 text-primary"></i>Kardex</h1>
        <p class="text-muted mb-0">Historial de movimientos de inventario.</p>
    </div>
    <div class="col-md-4 text-md-end">
        <a href="<?php echo URL; ?>inventario" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>Volver
        </a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?php echo URL; ?>inventario/kardex" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Producto</label>
                <select name="product_id" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo (int) $product['id']; ?>"
                            <?php echo ((int) ($filters['product_id'] ?? 0) === (int) $product['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($product['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipo</label>
                <select name="movement_type" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($movementTypes as $key => $label): ?>
                        <option value="<?php echo $key; ?>"
                            <?php echo (($filters['movement_type'] ?? '') === $key) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Desde</label>
                <input type="date" name="date_from" class="form-control"
                       value="<?php echo htmlspecialchars($filters['date_from'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Hasta</label>
                <input type="date" name="date_to" class="form-control"
                       value="<?php echo htmlspecialchars($filters['date_to'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>Filtrar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Producto</th>
                        <th>Tipo</th>
                        <th class="text-center">Cant.</th>
                        <th class="text-center">Antes</th>
                        <th class="text-center">Después</th>
                        <th>Usuario</th>
                        <th>Notas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($movements)): ?>
                        <?php foreach ($movements as $mov): ?>
                            <?php
                            $typeClass = [
                                'entry'      => 'success',
                                'exit'       => 'warning',
                                'adjustment' => 'secondary',
                                'sale'       => 'primary'
                            ];
                            $badge = $typeClass[$mov['movement_type']] ?? 'light';
                            $label = $movementTypes[$mov['movement_type']] ?? $mov['movement_type'];
                            $sign = in_array($mov['movement_type'], ['entry'], true) ? '+' :
                                (in_array($mov['movement_type'], ['exit', 'sale'], true) ? '−' : '±');
                            ?>
                            <tr>
                                <td class="small text-nowrap">
                                    <?php echo date('d/m/Y H:i', strtotime($mov['created_at'])); ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($mov['product_name']); ?></strong>
                                    <?php if (!empty($mov['sku'])): ?>
                                        <br><code class="small"><?php echo htmlspecialchars($mov['sku']); ?></code>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-<?php echo $badge; ?>"><?php echo htmlspecialchars($label); ?></span></td>
                                <td class="text-center fw-bold"><?php echo $sign . (int) $mov['quantity']; ?></td>
                                <td class="text-center"><?php echo (int) $mov['stock_before']; ?></td>
                                <td class="text-center fw-semibold"><?php echo (int) $mov['stock_after']; ?></td>
                                <td class="small"><?php echo htmlspecialchars($mov['user_name']); ?></td>
                                <td class="small text-muted"><?php echo htmlspecialchars($mov['notes'] ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No hay movimientos con los filtros seleccionados.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
