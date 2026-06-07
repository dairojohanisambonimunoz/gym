/**
 * MOKANA POS - Modal de cobro y métodos de pago
 */
window.MokanaFacturacion = (function () {
    'use strict';

    const METHODS = [
        { id: 'cash', label: 'Efectivo', icon: 'fa-money-bill-wave' },
        { id: 'nequi', label: 'Nequi', icon: 'fa-mobile-alt' },
        { id: 'daviplata', label: 'Daviplata', icon: 'fa-wallet' },
        { id: 'transfer', label: 'Transferencia', icon: 'fa-university' },
        { id: 'card', label: 'Tarjeta', icon: 'fa-credit-card' }
    ];

    let modalInstance = null;
    let onConfirmCallback = null;
    let currentTotal = 0;
    let currency = '$';

    function init() {
        if (document.getElementById('paymentModal')) {
            return;
        }

        const modalHtml = `
        <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="fas fa-cash-register me-2"></i>Cobrar</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-3 p-3 bg-light rounded">
                            <small class="text-muted d-block">Total a pagar</small>
                            <span class="fs-2 fw-bold text-primary" id="payModalTotal">$0</span>
                        </div>
                        <label class="form-label fw-semibold">Método de pago</label>
                        <div class="row g-2 mb-3" id="paymentMethodsGrid"></div>
                        <div id="cashFields" class="d-none">
                            <label for="amountReceived" class="form-label">Monto recibido</label>
                            <input type="number" class="form-control form-control-lg mb-2"
                                   id="amountReceived" min="0" step="1" inputmode="numeric">
                            <div class="alert alert-success mb-0 d-none" id="changeDisplay">
                                <strong>Cambio:</strong> <span id="changeAmount">$0</span>
                            </div>
                            <div class="alert alert-warning mb-0 d-none" id="insufficientDisplay">
                                Monto insuficiente.
                            </div>
                        </div>
                        <div id="referenceFields" class="d-none">
                            <label for="transactionReference" class="form-label">Referencia (opcional)</label>
                            <input type="text" class="form-control" id="transactionReference"
                                   placeholder="No. transacción, últimos dígitos...">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="confirmPaymentBtn" disabled>
                            <i class="fas fa-check me-1"></i>Confirmar cobro
                        </button>
                    </div>
                </div>
            </div>
        </div>`;

        document.body.insertAdjacentHTML('beforeend', modalHtml);
        renderPaymentMethods();
        bindModalEvents();
    }

    function renderPaymentMethods() {
        const grid = document.getElementById('paymentMethodsGrid');
        if (!grid) return;

        grid.innerHTML = METHODS.map((method) => `
            <div class="col-6 col-md-4">
                <input type="radio" class="btn-check" name="payment_method"
                       id="pm_${method.id}" value="${method.id}" autocomplete="off">
                <label class="btn btn-outline-primary w-100 py-2" for="pm_${method.id}">
                    <i class="fas ${method.icon} d-block mb-1"></i>
                    <small>${method.label}</small>
                </label>
            </div>
        `).join('');
    }

    function bindModalEvents() {
        const modalEl = document.getElementById('paymentModal');
        modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);

        document.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
            radio.addEventListener('change', updatePaymentFields);
        });

        const amountInput = document.getElementById('amountReceived');
        if (amountInput) {
            amountInput.addEventListener('input', updateChange);
        }

        document.getElementById('confirmPaymentBtn').addEventListener('click', confirmPayment);
    }

    function open(options) {
        init();

        currentTotal = roundMoney(options.total || 0);
        currency = options.currency || '$';
        onConfirmCallback = options.onConfirm || null;

        document.getElementById('payModalTotal').textContent = formatMoney(currentTotal);

        document.querySelectorAll('input[name="payment_method"]').forEach((r) => {
            r.checked = false;
        });

        const defaultMethod = document.getElementById('pm_cash');
        if (defaultMethod) {
            defaultMethod.checked = true;
        }

        document.getElementById('amountReceived').value = Math.round(currentTotal);
        document.getElementById('transactionReference').value = '';
        updatePaymentFields();
        updateChange();

        modalInstance.show();
    }

    function updatePaymentFields() {
        const selected = document.querySelector('input[name="payment_method"]:checked');
        const method = selected ? selected.value : '';
        const cashFields = document.getElementById('cashFields');
        const referenceFields = document.getElementById('referenceFields');

        const isCash = method === 'cash';
        const needsReference = ['nequi', 'daviplata', 'transfer'].includes(method);

        cashFields.classList.toggle('d-none', !isCash);
        referenceFields.classList.toggle('d-none', !needsReference);

        updateChange();
    }

    function updateChange() {
        const selected = document.querySelector('input[name="payment_method"]:checked');
        const method = selected ? selected.value : '';
        const confirmBtn = document.getElementById('confirmPaymentBtn');
        const changeDisplay = document.getElementById('changeDisplay');
        const insufficientDisplay = document.getElementById('insufficientDisplay');
        const changeAmount = document.getElementById('changeAmount');

        let canConfirm = !!method;

        if (method === 'cash') {
            const received = parseFloat(document.getElementById('amountReceived').value) || 0;
            const change = roundMoney(Math.max(0, received - currentTotal));
            const sufficient = received >= currentTotal;

            changeDisplay.classList.toggle('d-none', !sufficient);
            insufficientDisplay.classList.toggle('d-none', sufficient);
            changeAmount.textContent = formatMoney(change);
            canConfirm = sufficient;
        } else {
            changeDisplay.classList.add('d-none');
            insufficientDisplay.classList.add('d-none');
        }

        confirmBtn.disabled = !canConfirm;
    }

    async function confirmPayment() {
        const selected = document.querySelector('input[name="payment_method"]:checked');
        if (!selected) return;

        const method = selected.value;
        const payload = {
            payment_method: method,
            amount_received: currentTotal,
            transaction_reference: ''
        };

        if (method === 'cash') {
            payload.amount_received = parseFloat(document.getElementById('amountReceived').value) || 0;
        } else if (['nequi', 'daviplata', 'transfer'].includes(method)) {
            payload.transaction_reference = document.getElementById('transactionReference').value.trim();
        }

        const confirmBtn = document.getElementById('confirmPaymentBtn');
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Procesando...';

        try {
            if (onConfirmCallback) {
                await onConfirmCallback(payload);
            }
            modalInstance.hide();
        } catch (error) {
            // El callback maneja errores
        } finally {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="fas fa-check me-1"></i>Confirmar cobro';
            updateChange();
        }
    }

    function formatMoney(value) {
        return currency + Math.round(Number(value || 0)).toLocaleString('es-CO');
    }

    function roundMoney(value) {
        return Math.round(Number(value || 0));
    }

    function openInvoice(url) {
        if (url) {
            window.open(url, '_blank', 'noopener,noreferrer');
        }
    }

    return {
        open,
        openInvoice,
        formatMoney: (value, curr) => (curr || currency) + Math.round(Number(value || 0)).toLocaleString('es-CO')
    };
})();
