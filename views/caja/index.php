<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h1 class="h3 mb-1"><i class="fas fa-cash-register me-2 text-primary"></i>Gestión de Caja</h1>
        <p class="text-muted mb-0">Control de apertura, cierre y movimientos del turno.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <span class="badge fs-6 px-3 py-2 <?php echo $isOpen ? 'bg-success' : 'bg-danger'; ?>">
            <i class="fas fa-circle me-2" style="font-size: 0.5rem;"></i>
            Caja <?php echo htmlspecialchars($status); ?>
        </span>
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

<?php if (!$isOpen): ?>
    <div class="alert alert-warning border-0 shadow-sm">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Caja cerrada:</strong> No se permiten ventas en el POS hasta abrir la caja.
        <a href="<?php echo URL; ?>pos" class="alert-link ms-1">Ir al POS</a>
    </div>
<?php endif; ?>

<!-- Resumen financiero -->
<?php if ($summary): ?>
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card caja-summary-card border-start border-4 border-primary shadow-sm h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase fw-bold">Saldo inicial</small>
                <h4 class="mb-0 mt-1"><?php echo format_money($summary['opening_amount'], $currency); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card caja-summary-card border-start border-4 border-success shadow-sm h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase fw-bold">Ventas</small>
                <h4 class="mb-0 mt-1 text-success"><?php echo format_money($summary['sales_total'], $currency); ?></h4>
                <small class="text-muted"><?php echo (int) $summary['sales_count']; ?> venta(s)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card caja-summary-card border-start border-4 border-danger shadow-sm h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase fw-bold">Gastos</small>
                <h4 class="mb-0 mt-1 text-danger"><?php echo format_money($summary['expenses_total'], $currency); ?></h4>
                <?php if ($summary['income_total'] > 0): ?>
                    <small class="text-muted">+ <?php echo format_money($summary['income_total'], $currency); ?> ingresos</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card caja-summary-card border-start border-4 border-dark shadow-sm h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase fw-bold">Saldo final</small>
                <h4 class="mb-0 mt-1"><?php echo format_money($summary['final_balance'], $currency); ?></h4>
                <?php if ($isOpen): ?>
                    <small class="text-muted">Esperado en caja</small>
                <?php elseif (!empty($summary['closed_at'])): ?>
                    <small class="text-muted">Cerrada <?php echo date('d/m/Y H:i', strtotime($summary['closed_at'])); ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($isOpen && !empty($summary['opened_at'])): ?>
<div class="alert alert-light border mb-4">
    <i class="fas fa-clock me-2 text-primary"></i>
    Sesión abierta el <strong><?php echo date('d/m/Y H:i', strtotime($summary['opened_at'])); ?></strong>
    por <strong><?php echo htmlspecialchars($summary['opened_by']); ?></strong>
</div>
<?php endif; ?>
<?php endif; ?>

<div class="row g-4">
    <!-- Acciones -->
    <div class="col-lg-4">
        <?php if (!$isOpen): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white py-3">
                <h6 class="m-0"><i class="fas fa-door-open me-2"></i>Abrir caja</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="<?php echo URL; ?>caja/abrir">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label for="openAmount" class="form-label">Saldo inicial en efectivo</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo $currency; ?></span>
                            <input type="number" class="form-control form-control-lg" id="openAmount"
                                   name="amount" min="0" step="1" value="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="openDescription" class="form-label">Observaciones (opcional)</label>
                        <textarea class="form-control" id="openDescription" name="description" rows="2"
                                  placeholder="Ej: Turno mañana, fondo de caja..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-unlock me-2"></i>Abrir caja
                    </button>
                </form>
            </div>
        </div>
        <?php else: ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-dark text-white py-3">
                <h6 class="m-0"><i class="fas fa-door-closed me-2"></i>Cerrar caja</h6>
            </div>
            <div class="card-body">
                <p class="text-muted small">
                    Al cerrar se registrará el saldo final calculado:
                    <strong><?php echo format_money($summary['expected_balance'] ?? 0, $currency); ?></strong>
                </p>
                <form method="POST" action="<?php echo URL; ?>caja/cerrar"
                      onsubmit="return confirm('¿Confirma el cierre de caja? No se podrán registrar más ventas.');">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label for="closeDescription" class="form-label">Observaciones de cierre (opcional)</label>
                        <textarea class="form-control" id="closeDescription" name="description" rows="2"
                                  placeholder="Ej: Arqueo correcto, sin diferencias..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-dark btn-lg w-100">
                        <i class="fas fa-lock me-2"></i>Cerrar caja
                    </button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 text-primary"><i class="fas fa-arrow-down me-2"></i>Registrar ingreso</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="<?php echo URL; ?>caja/ingreso">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label class="form-label">Monto</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo $currency; ?></span>
                            <input type="number" class="form-control" name="amount" min="1" step="1" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text" class="form-control" name="description"
                               placeholder="Ej: Propina, devolución..." required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-plus-circle me-2"></i>Registrar ingreso
                    </button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 text-danger"><i class="fas fa-arrow-up me-2"></i>Registrar egreso</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="<?php echo URL; ?>caja/egreso">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label class="form-label">Monto</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo $currency; ?></span>
                            <input type="number" class="form-control" name="amount" min="1" step="1" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text" class="form-control" name="description"
                               placeholder="Ej: Compra insumos, pago proveedor..." required>
                    </div>
                    <button type="submit" class="btn btn-danger w-100">
                        <i class="fas fa-minus-circle me-2"></i>Registrar egreso
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="mt-3">
            <a href="<?php echo URL; ?>pos" class="btn btn-outline-primary w-100 <?php echo !$isOpen ? 'disabled' : ''; ?>">
                <i class="fas fa-cash-register me-2"></i>Ir al punto de venta
            </a>
        </div>
    </div>

    <!-- Historial -->
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold"><i class="fas fa-history me-2 text-primary"></i>Historial de movimientos</h6>
                <span class="badge bg-secondary"><?php echo count($movements); ?> registros</span>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($movements)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th>Usuario</th>
                                <th class="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movements as $mov): ?>
                            <tr>
                                <td class="text-nowrap small">
                                    <?php echo date('d/m/Y', strtotime($mov['created_at'])); ?>
                                    <br>
                                    <span class="text-muted"><?php echo date('H:i', strtotime($mov['created_at'])); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $mov['type_class']; ?>">
                                        <?php echo htmlspecialchars($mov['type_label']); ?>
                                    </span>
                                </td>
                                <td class="small"><?php echo htmlspecialchars($mov['description'] ?: '-'); ?></td>
                                <td class="small"><?php echo htmlspecialchars($mov['user_name']); ?></td>
                                <td class="text-end fw-semibold text-nowrap">
                                    <?php if ($mov['type'] === 'expense'): ?>
                                        <span class="text-danger">-<?php echo format_money($mov['amount'], $currency); ?></span>
                                    <?php elseif (in_array($mov['type'], ['income', 'opening'])): ?>
                                        <span class="text-success">+<?php echo format_money($mov['amount'], $currency); ?></span>
                                    <?php else: ?>
                                        <span class="text-dark"><?php echo format_money($mov['amount'], $currency); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-receipt fa-3x mb-3 opacity-25"></i>
                    <p class="mb-0">No hay movimientos registrados.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'views/layout/footer.php'; ?>
