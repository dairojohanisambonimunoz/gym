<?php require_once 'views/layout/header.php'; ?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h1 class="h3 mb-1"><i class="fas fa-hand-holding-usd me-2 text-primary"></i>Fiados (Cuentas por Cobrar)</h1>
        <p class="text-muted mb-0">Gestión de ventas a crédito pendientes de cobro.</p>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?php echo URL; ?>fiados" class="row g-3">
            <div class="col-md-10">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    <input type="search" name="q" class="form-control" placeholder="Buscar por cliente o número de factura..."
                           value="<?php echo htmlspecialchars($filters['q'] ?? ''); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Buscar</button>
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
                        <th>Cliente / Responsable</th>
                        <th>Vendedor</th>
                        <th class="text-end">Total Venta</th>
                        <th class="text-end">Pagado</th>
                        <th class="text-end">Pendiente</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($debts)): ?>
                        <?php foreach ($debts as $debt): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?php echo date('d/m/Y', strtotime($debt['created_at'])); ?></div>
                                    <small class="text-muted"><?php echo date('H:i', strtotime($debt['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($debt['customer_name']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($debt['customer_phone'] ?? 'Sin teléfono'); ?></small>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($debt['seller_name']); ?></small>
                                </td>
                                <td class="text-end">
                                    <?php echo format_money($debt['total']); ?>
                                </td>
                                <td class="text-end text-success">
                                    <?php echo format_money($debt['total_paid']); ?>
                                </td>
                                <td class="text-end fw-bold text-danger">
                                    <?php echo format_money($debt['total'] - $debt['total_paid']); ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($debt['status'] === 'partially_paid'): ?>
                                        <span class="badge bg-info text-dark">ABONADO</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">PENDIENTE</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-info btn-detalles" 
                                            data-id="<?php echo (int) $debt['id']; ?>"
                                            data-invoice="<?php echo htmlspecialchars($debt['invoice_number']); ?>">
                                        <i class="fas fa-eye me-1"></i>Artículos
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success btn-cobrar" 
                                            data-id="<?php echo (int) $debt['id']; ?>"
                                            data-total="<?php echo (float) $debt['total']; ?>"
                                            data-paid="<?php echo (float) $debt['total_paid']; ?>"
                                            data-customer="<?php echo htmlspecialchars($debt['customer_name']); ?>">
                                        <i class="fas fa-cash-register me-1"></i>Abonar/Cobrar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fas fa-check-circle fa-3x mb-3 text-light"></i>
                                <p class="mb-0">No hay cuentas por cobrar pendientes.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Cobrar Fiado -->
<div class="modal fade" id="cobrarModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?php echo URL; ?>fiados/cobrar" class="modal-content border-0 shadow-lg">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="sale_id" id="modalSaleId">
            
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-money-bill-wave me-2"></i>Abonar / Cobrar Deuda</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3">Cliente: <strong id="modalCustomerName"></strong></p>
                
                <div class="row text-center mb-4">
                    <div class="col-6 border-end">
                        <small class="text-muted d-block">Total Venta</small>
                        <span class="h5 fw-bold" id="modalTotalOriginal"></span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Saldo Pendiente</small>
                        <span class="h5 fw-bold text-danger" id="modalTotalDisplay"></span>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Método de pago</label>
                    <select name="payment_method" class="form-select form-select-lg" required>
                        <option value="cash">Efectivo</option>
                        <option value="nequi">Nequi</option>
                        <option value="daviplata">Daviplata</option>
                        <option value="transfer">Transferencia</option>
                        <option value="card">Tarjeta</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Monto a abonar</label>
                    <input type="number" name="amount_received" id="modalAmountReceived" class="form-control form-control-lg" step="0.01" required>
                    <div class="form-text">Si el monto es menor al saldo pendiente, quedará como un abono.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Referencia (opcional)</label>
                    <input type="text" name="transaction_reference" class="form-control" placeholder="Ej: # transacción">
                </div>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-lg px-4">
                    <i class="fas fa-check-circle me-1"></i>Confirmar Pago
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detalles de Fiado -->
<div class="modal fade" id="detallesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-list me-2"></i>Artículos del Fiado <span id="modalInvoiceNumber"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div id="detallesLoader" class="text-center py-5">
                    <div class="spinner-border text-info" role="status"></div>
                    <p class="mt-2 text-muted">Cargando artículos...</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle" id="detallesTable" style="display:none;">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Cant.</th>
                                <th class="text-end">Precio Unit.</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="detallesBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cobrarButtons = document.querySelectorAll('.btn-cobrar');
    const cobrarModal = new bootstrap.Modal(document.getElementById('cobrarModal'));
    
    cobrarButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const total = parseFloat(this.dataset.total);
            const paid = parseFloat(this.dataset.paid);
            const customer = this.dataset.customer;
            const pending = total - paid;
            
            document.getElementById('modalSaleId').value = id;
            document.getElementById('modalCustomerName').textContent = customer;
            document.getElementById('modalTotalOriginal').textContent = '$' + total.toLocaleString('es-CO');
            document.getElementById('modalTotalDisplay').textContent = '$' + pending.toLocaleString('es-CO');
            document.getElementById('modalAmountReceived').value = pending;
            document.getElementById('modalAmountReceived').max = pending;
            
            cobrarModal.show();
        });
    });

    // Lógica para ver detalles
    const detallesButtons = document.querySelectorAll('.btn-detalles');
    const detallesModal = new bootstrap.Modal(document.getElementById('detallesModal'));
    const detallesBody = document.getElementById('detallesBody');
    const detallesTable = document.getElementById('detallesTable');
    const detallesLoader = document.getElementById('detallesLoader');
    const modalInvoiceNumber = document.getElementById('modalInvoiceNumber');

    detallesButtons.forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            const invoice = this.dataset.invoice;
            
            modalInvoiceNumber.textContent = invoice;
            detallesTable.style.display = 'none';
            detallesLoader.style.display = 'block';
            detallesBody.innerHTML = '';
            
            detallesModal.show();

            try {
                const response = await fetch('<?php echo URL; ?>fiados/detalles/' + id, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const result = await response.json();

                if (result.success) {
                    let html = '';
                    result.items.forEach(item => {
                        html += `
                            <tr>
                                <td>${item.product_name}</td>
                                <td class="text-center">${item.quantity}</td>
                                <td class="text-end">$${Number(item.price).toLocaleString('es-CO')}</td>
                                <td class="text-end fw-bold">$${Number(item.total).toLocaleString('es-CO')}</td>
                            </tr>
                        `;
                    });
                    detallesBody.innerHTML = html;
                    detallesLoader.style.display = 'none';
                    detallesTable.style.display = 'table';
                } else {
                    detallesBody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error al cargar artículos</td></tr>';
                }
            } catch (error) {
                detallesBody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error de conexión</td></tr>';
            }
        });
    });
});
</script>

<?php require_once 'views/layout/footer.php'; ?>
