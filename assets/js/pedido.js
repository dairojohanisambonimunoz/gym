document.addEventListener('DOMContentLoaded', () => {
    if (!window.PEDIDO_CONFIG) {
        return;
    }

    initProductFilter();
    initAddProductButtons();
    initOrderItemControls();
    initCobrarPedido();
});

function initProductFilter() {
    const filterButtons = document.querySelectorAll('.product-filter');
    const productItems = document.querySelectorAll('.product-item');

    if (!filterButtons.length) {
        return;
    }

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            filterButtons.forEach((btn) => btn.classList.remove('active'));
            button.classList.add('active');

            const category = button.dataset.category;

            productItems.forEach((item) => {
                const itemCategory = item.dataset.category;
                const visible = category === 'all' || itemCategory === category;
                item.classList.toggle('d-none', !visible);
            });
        });
    });
}

function initAddProductButtons() {
    document.querySelectorAll('.btn-add-product').forEach((button) => {
        button.addEventListener('click', async () => {
            const productId = button.dataset.productId;
            const productName = button.dataset.productName;

            button.disabled = true;

            try {
                const response = await postPedidoAction('mesas/agregarProducto', {
                    sale_id: window.PEDIDO_CONFIG.saleId,
                    table_id: window.PEDIDO_CONFIG.tableId,
                    product_id: productId,
                    quantity: 1
                });

                if (response.success) {
                    renderOrderItems(response.details || []);
                    updateTotals(response.totals || {});
                    showToast(productName + ' agregado al pedido.');
                } else {
                    showToast(response.message || 'No se pudo agregar el producto.', 'danger');
                }
            } catch (error) {
                showToast('Error de conexión al agregar producto.', 'danger');
            } finally {
                button.disabled = false;
            }
        });
    });
}

function initOrderItemControls() {
    const list = document.getElementById('orderItemsList');
    if (!list) {
        return;
    }

    list.addEventListener('click', async (event) => {
        const minusBtn = event.target.closest('.btn-qty-minus');
        const plusBtn = event.target.closest('.btn-qty-plus');
        const removeBtn = event.target.closest('.btn-remove-item');

        if (minusBtn || plusBtn) {
            const item = event.target.closest('.order-item');
            const input = item.querySelector('.qty-input');
            let quantity = parseInt(input.value, 10) || 1;

            if (minusBtn) {
                quantity = Math.max(1, quantity - 1);
            } else {
                quantity += 1;
            }

            input.value = quantity;
            await updateItemQuantity(item.dataset.detailId, quantity);
        }

        if (removeBtn) {
            await removeItem(removeBtn.dataset.detailId);
        }
    });

    list.addEventListener('change', async (event) => {
        if (!event.target.classList.contains('qty-input')) {
            return;
        }

        const item = event.target.closest('.order-item');
        let quantity = parseInt(event.target.value, 10) || 1;
        quantity = Math.max(1, quantity);
        event.target.value = quantity;

        await updateItemQuantity(item.dataset.detailId, quantity);
    });
}

async function updateItemQuantity(detailId, quantity) {
    try {
        const response = await postPedidoAction('mesas/actualizarCantidad', {
            sale_id: window.PEDIDO_CONFIG.saleId,
            detail_id: detailId,
            quantity: quantity
        });

        if (response.success) {
            renderOrderItems(response.details || []);
            updateTotals(response.totals || {});
        } else {
            showToast(response.message || 'No se pudo actualizar la cantidad.', 'danger');
        }
    } catch (error) {
        showToast('Error de conexión.', 'danger');
    }
}

async function removeItem(detailId) {
    if (!confirm('¿Eliminar este producto del pedido?')) {
        return;
    }

    try {
        const response = await postPedidoAction('mesas/eliminarProducto', {
            sale_id: window.PEDIDO_CONFIG.saleId,
            table_id: window.PEDIDO_CONFIG.tableId,
            detail_id: detailId
        });

        if (response.success) {
            renderOrderItems(response.details || []);
            updateTotals(response.totals || {});
            showToast('Producto eliminado.');
        } else {
            showToast(response.message || 'No se pudo eliminar.', 'danger');
        }
    } catch (error) {
        showToast('Error de conexión.', 'danger');
    }
}

function renderOrderItems(details) {
    const list = document.getElementById('orderItemsList');
    if (!list) {
        return;
    }

    if (!details.length) {
        list.innerHTML = `
            <div class="p-4 text-center text-muted" id="emptyOrderMessage">
                <i class="fas fa-shopping-cart fa-2x mb-2 opacity-50"></i>
                <p class="mb-0">El pedido está vacío. Agregue productos del menú.</p>
            </div>
        `;
        return;
    }

    const currency = window.PEDIDO_CONFIG.currency;

    list.innerHTML = details.map((detail) => `
        <div class="order-item border-bottom p-3" data-detail-id="${detail.id}">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <strong>${escapeHtml(detail.product_name)}</strong>
                    <small class="d-block text-muted">${currency}${formatMoney(detail.price)} c/u</small>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-item"
                        data-detail-id="${detail.id}" title="Eliminar">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div class="input-group input-group-sm qty-control" style="width: 130px;">
                    <button type="button" class="btn btn-outline-secondary btn-qty-minus">-</button>
                    <input type="number" class="form-control text-center qty-input"
                           value="${detail.quantity}" min="1">
                    <button type="button" class="btn btn-outline-secondary btn-qty-plus">+</button>
                </div>
                <strong class="item-total">${currency}${formatMoney(detail.total)}</strong>
            </div>
        </div>
    `).join('');
}

function updateTotals(totals) {
    const currency = totals.currency_symbol || window.PEDIDO_CONFIG.currency;

    const subtotalEl = document.getElementById('orderSubtotal');
    const taxEl = document.getElementById('orderTax');
    const totalEl = document.getElementById('orderTotal');
    const cobrarBtn = document.getElementById('cobrarPedidoBtn');

    if (subtotalEl) subtotalEl.textContent = currency + formatMoney(totals.subtotal);
    if (taxEl) taxEl.textContent = currency + formatMoney(totals.tax);
    if (totalEl) totalEl.textContent = currency + formatMoney(totals.total);

    window.PEDIDO_CONFIG.currentTotal = parseFloat(totals.total) || 0;

    if (cobrarBtn) {
        const hasItems = window.PEDIDO_CONFIG.currentTotal > 0;
        const cajaAbierta = window.PEDIDO_CONFIG.cajaAbierta === true
            || window.PEDIDO_CONFIG.cajaAbierta === 'true';
        cobrarBtn.disabled = !hasItems || !cajaAbierta;
    }
}

function initCobrarPedido() {
    const cobrarBtn = document.getElementById('cobrarPedidoBtn');
    if (!cobrarBtn || !window.MokanaFacturacion) {
        return;
    }

    cobrarBtn.addEventListener('click', () => {
        const total = window.PEDIDO_CONFIG.currentTotal || 0;

        if (total <= 0) {
            showToast('Agregue productos antes de cobrar.', 'danger');
            return;
        }

        const cajaAbierta = window.PEDIDO_CONFIG.cajaAbierta === true
            || window.PEDIDO_CONFIG.cajaAbierta === 'true';

        if (!cajaAbierta) {
            showToast('La caja está cerrada. Abra la caja para cobrar.', 'danger');
            return;
        }

        window.MokanaFacturacion.open({
            total: total,
            currency: window.PEDIDO_CONFIG.currency,
            onConfirm: cobrarPedido
        });
    });
}

async function cobrarPedido(paymentData) {
    try {
        const response = await fetch(window.PEDIDO_CONFIG.baseUrl + 'mesas/cobrarPedido', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                sale_id: window.PEDIDO_CONFIG.saleId,
                payment_method: paymentData.payment_method,
                amount_received: paymentData.amount_received,
                transaction_reference: paymentData.transaction_reference
            })
        });

        const result = await response.json();

        if (result.success) {
            let msg = 'Pedido cobrado. Factura: ' + (result.invoice_number || '');
            if (result.change > 0) {
                msg += ' — Cambio: ' + window.PEDIDO_CONFIG.currency + formatMoney(result.change);
            }
            if (result.table_released) {
                msg += ' — Mesa liberada.';
            }
            showToast(msg);

            if (result.invoice_url) {
                window.MokanaFacturacion.openInvoice(result.invoice_url);
            }

            setTimeout(() => {
                window.location.href = window.PEDIDO_CONFIG.baseUrl + 'mesas';
            }, 1200);
        } else {
            if (result.caja_cerrada) {
                showToast('La caja está cerrada.', 'danger');
            } else {
                showToast(result.message || 'No se pudo cobrar.', 'danger');
            }
            throw new Error(result.message);
        }
    } catch (error) {
        if (!error.message) {
            showToast('Error de conexión.', 'danger');
        }
        throw error;
    }
}

async function postPedidoAction(endpoint, data) {
    const formData = new FormData();
    Object.entries(data).forEach(([key, value]) => formData.append(key, value));

    const response = await fetch(window.PEDIDO_CONFIG.baseUrl + endpoint, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        body: formData
    });

    return response.json();
}

function showToast(message, type = 'success') {
    const toastEl = document.getElementById('pedidoToast');
    const toastMessage = document.getElementById('pedidoToastMessage');

    if (!toastEl || !toastMessage) {
        return;
    }

    toastEl.classList.remove('text-bg-success', 'text-bg-danger');
    toastEl.classList.add(type === 'danger' ? 'text-bg-danger' : 'text-bg-success');
    toastMessage.textContent = message;

    const toast = bootstrap.Toast.getOrCreateInstance(toastEl);
    toast.show();
}

function formatMoney(value) {
    return Math.round(Number(value || 0)).toLocaleString('es-CO');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
