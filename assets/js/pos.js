/**
 * MOKANA POS - Lógica del carrito y pantalla táctil
 */
(function () {
    'use strict';

    const config = window.POS_CONFIG || {};
    const STORAGE_KEY = 'mokana_pos_cart';

    let cart = [];
    let activeCategory = 'all';
    let searchTerm = '';

    const elements = {
        searchInput: document.getElementById('productSearch'),
        clearSearch: document.getElementById('clearSearch'),
        categoryFilters: document.getElementById('categoryFilters'),
        productsGrid: document.getElementById('productsGrid'),
        noResults: document.getElementById('noResults'),
        cartItems: document.getElementById('cartItems'),
        emptyCartMessage: document.getElementById('emptyCartMessage'),
        cartSubtotal: document.getElementById('cartSubtotal'),
        cartTax: document.getElementById('cartTax'),
        cartTotal: document.getElementById('cartTotal'),
        cartItemCount: document.getElementById('cartItemCount'),
        mobileCartCount: document.getElementById('mobileCartCount'),
        clearCartBtn: document.getElementById('clearCartBtn'),
        checkoutBtn: document.getElementById('checkoutBtn'),
        fiadoBtn: document.getElementById('fiadoBtn'),
        fiadoModal: document.getElementById('fiadoModal'),
        fiadoCustomerSelect: document.getElementById('fiadoCustomerSelect'),
        confirmFiadoBtn: document.getElementById('confirmFiadoBtn'),
        showAddCustomerBtn: document.getElementById('showAddCustomerBtn'),
        hideAddCustomerBtn: document.getElementById('hideAddCustomerBtn'),
        saveQuickCustomerBtn: document.getElementById('saveQuickCustomerBtn'),
        fiadoSelectContainer: document.getElementById('fiadoSelectContainer'),
        fiadoAddCustomerContainer: document.getElementById('fiadoAddCustomerContainer'),
        newCustomerName: document.getElementById('newCustomerName'),
        newCustomerDocument: document.getElementById('newCustomerDocument'),
        newCustomerPhone: document.getElementById('newCustomerPhone'),
        saleNotes: document.getElementById('saleNotes'),
        cartPanel: document.getElementById('cartPanel'),
        cartOverlay: document.getElementById('cartOverlay'),
        toggleCartBtn: document.getElementById('toggleCartBtn'),
        successModal: document.getElementById('successModal'),
        successInvoice: document.getElementById('successInvoice'),
        successTotal: document.getElementById('successTotal'),
        successChangeRow: document.getElementById('successChangeRow'),
        successChange: document.getElementById('successChange'),
        successPaymentMethod: document.getElementById('successPaymentMethod'),
        printInvoiceBtn: document.getElementById('printInvoiceBtn'),
        posToast: document.getElementById('posToast'),
        posToastMessage: document.getElementById('posToastMessage')
    };

    document.addEventListener('DOMContentLoaded', init);

    function init() {
        loadCartFromStorage();
        bindEvents();
        renderCart();
        filterProducts();
        applyCajaState();
    }

    function applyCajaState() {
        if (config.cajaAbierta !== false && config.cajaAbierta !== 'false') {
            return;
        }

        if (elements.checkoutBtn) {
            elements.checkoutBtn.disabled = true;
        }

        document.querySelectorAll('.pos-product-card').forEach((card) => {
            card.disabled = true;
            card.style.pointerEvents = 'none';
        });
    }

    function isCajaAbierta() {
        return config.cajaAbierta === true || config.cajaAbierta === 'true';
    }

    function bindEvents() {
        if (elements.searchInput) {
            elements.searchInput.addEventListener('input', handleSearch);
        }

        if (elements.clearSearch) {
            elements.clearSearch.addEventListener('click', clearSearch);
        }

        if (elements.categoryFilters) {
            elements.categoryFilters.addEventListener('click', handleCategoryClick);
        }

        if (elements.productsGrid) {
            elements.productsGrid.addEventListener('click', handleProductClick);
        }

        if (elements.cartItems) {
            elements.cartItems.addEventListener('click', handleCartClick);
        }

        if (elements.clearCartBtn) {
            elements.clearCartBtn.addEventListener('click', clearCart);
        }

        if (elements.checkoutBtn) {
            elements.checkoutBtn.addEventListener('click', checkout);
        }

        if (elements.fiadoBtn) {
            elements.fiadoBtn.addEventListener('click', openFiadoModal);
        }

        if (elements.confirmFiadoBtn) {
            elements.confirmFiadoBtn.addEventListener('click', processFiado);
        }

        if (elements.showAddCustomerBtn) {
            elements.showAddCustomerBtn.addEventListener('click', () => {
                elements.fiadoSelectContainer.style.display = 'none';
                elements.fiadoAddCustomerContainer.style.display = 'block';
            });
        }

        if (elements.hideAddCustomerBtn) {
            elements.hideAddCustomerBtn.addEventListener('click', () => {
                elements.fiadoAddCustomerContainer.style.display = 'none';
                elements.fiadoSelectContainer.style.display = 'block';
            });
        }

        if (elements.saveQuickCustomerBtn) {
            elements.saveQuickCustomerBtn.addEventListener('click', saveQuickCustomer);
        }

        if (elements.toggleCartBtn) {
            elements.toggleCartBtn.addEventListener('click', toggleMobileCart);
        }

        if (elements.cartOverlay) {
            elements.cartOverlay.addEventListener('click', closeMobileCart);
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeMobileCart();
            }
        });
    }

    function handleSearch(event) {
        searchTerm = event.target.value.trim().toLowerCase();
        elements.clearSearch.classList.toggle('d-none', searchTerm === '');
        filterProducts();
    }

    function clearSearch() {
        elements.searchInput.value = '';
        searchTerm = '';
        elements.clearSearch.classList.add('d-none');
        filterProducts();
        elements.searchInput.focus();
    }

    function handleCategoryClick(event) {
        const button = event.target.closest('.pos-category-btn');
        if (!button) return;

        elements.categoryFilters.querySelectorAll('.pos-category-btn').forEach((btn) => {
            btn.classList.remove('active');
        });
        button.classList.add('active');
        activeCategory = button.dataset.category;
        filterProducts();
    }

    function filterProducts() {
        const cards = elements.productsGrid.querySelectorAll('.pos-product-card');
        let visibleCount = 0;

        cards.forEach((card) => {
            const categoryId = card.dataset.categoryId;
            const name = card.dataset.name || '';
            const sku = card.dataset.sku || '';
            const categoryName = card.dataset.categoryName || '';

            const matchesCategory = activeCategory === 'all' || categoryId === activeCategory;
            const matchesSearch = searchTerm === ''
                || name.includes(searchTerm)
                || sku.includes(searchTerm)
                || categoryName.includes(searchTerm);

            const visible = matchesCategory && matchesSearch;
            card.classList.toggle('hidden', !visible);

            if (visible) visibleCount++;
        });

        if (elements.noResults) {
            elements.noResults.classList.toggle('d-none', visibleCount > 0);
        }
    }

    function handleProductClick(event) {
        if (!isCajaAbierta()) {
            showToast('La caja está cerrada. Abra la caja para vender.', true);
            return;
        }

        const card = event.target.closest('.pos-product-card');
        if (!card) return;

        const productId = parseInt(card.dataset.productId, 10);
        addToCart(productId);
        openMobileCart();
    }

    function addToCart(productId) {
        const product = config.products.find((item) => item.id === productId);
        if (!product) return;

        const existing = cart.find((item) => item.product_id === productId);

        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                product_id: product.id,
                name: product.name,
                price: product.sale_price,
                quantity: 1
            });
        }

        saveCartToStorage();
        renderCart();
        showToast(product.name + ' agregado');
    }

    function handleCartClick(event) {
        const minusBtn = event.target.closest('[data-action="minus"]');
        const plusBtn = event.target.closest('[data-action="plus"]');
        const removeBtn = event.target.closest('[data-action="remove"]');

        if (minusBtn) {
            updateQuantity(parseInt(minusBtn.dataset.productId, 10), -1);
        } else if (plusBtn) {
            updateQuantity(parseInt(plusBtn.dataset.productId, 10), 1);
        } else if (removeBtn) {
            removeFromCart(parseInt(removeBtn.dataset.productId, 10));
        }
    }

    function updateQuantity(productId, delta) {
        const item = cart.find((entry) => entry.product_id === productId);
        if (!item) return;

        item.quantity += delta;

        if (item.quantity <= 0) {
            removeFromCart(productId);
            return;
        }

        saveCartToStorage();
        renderCart();
    }

    function removeFromCart(productId) {
        cart = cart.filter((item) => item.product_id !== productId);
        saveCartToStorage();
        renderCart();
        showToast('Producto eliminado');
    }

    function clearCart() {
        if (cart.length === 0) return;

        if (!confirm('¿Vaciar el carrito?')) return;

        cart = [];
        if (elements.saleNotes) {
            elements.saleNotes.value = '';
        }
        saveCartToStorage();
        renderCart();
        showToast('Carrito vaciado');
    }

    function renderCart() {
        const totals = calculateTotals();
        const itemCount = cart.reduce((sum, item) => sum + item.quantity, 0);

        elements.cartItemCount.textContent = itemCount + ' ítem' + (itemCount !== 1 ? 's' : '');
        elements.mobileCartCount.textContent = itemCount;
        elements.cartSubtotal.textContent = formatMoney(totals.subtotal);
        elements.cartTax.textContent = formatMoney(totals.tax);
        elements.cartTotal.textContent = formatMoney(totals.total);
        elements.checkoutBtn.disabled = cart.length === 0;
        if (elements.fiadoBtn) {
            elements.fiadoBtn.disabled = cart.length === 0;
        }

        if (cart.length === 0) {
            elements.cartItems.innerHTML = `
                <div class="pos-cart-empty" id="emptyCartMessage">
                    <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                    <p>Toque un producto para agregarlo al carrito.</p>
                </div>
            `;
            elements.emptyCartMessage = document.getElementById('emptyCartMessage');
            return;
        }

        elements.cartItems.innerHTML = cart.map((item) => {
            const lineTotal = item.price * item.quantity;
            return `
                <div class="pos-cart-item" data-product-id="${item.product_id}">
                    <div class="pos-cart-item__top">
                        <div>
                            <div class="pos-cart-item__name">${escapeHtml(item.name)}</div>
                            <div class="pos-cart-item__price-unit">${formatMoney(item.price)} c/u</div>
                        </div>
                        <button type="button" class="pos-cart-item__remove"
                                data-action="remove" data-product-id="${item.product_id}"
                                aria-label="Eliminar">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    <div class="pos-cart-item__bottom">
                        <div class="pos-qty-control">
                            <button type="button" class="pos-qty-btn"
                                    data-action="minus" data-product-id="${item.product_id}">−</button>
                            <span class="pos-qty-value">${item.quantity}</span>
                            <button type="button" class="pos-qty-btn"
                                    data-action="plus" data-product-id="${item.product_id}">+</button>
                        </div>
                        <strong class="pos-cart-item__total">${formatMoney(lineTotal)}</strong>
                    </div>
                </div>
            `;
        }).join('');
    }

    function calculateTotals() {
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const taxRate = config.taxRate || 0;
        const tax = roundMoney(subtotal * (taxRate / 100));
        const total = roundMoney(subtotal + tax);

        return {
            subtotal: roundMoney(subtotal),
            tax: tax,
            total: total
        };
    }

    function checkout() {
        if (!isCajaAbierta()) {
            showToast('La caja está cerrada. Debe abrir la caja antes de cobrar.', true);
            return;
        }

        if (cart.length === 0) return;

        const totals = calculateTotals();

        if (!window.MokanaFacturacion) {
            showToast('Módulo de facturación no cargado.', true);
            return;
        }

        window.MokanaFacturacion.open({
            total: totals.total,
            currency: config.currency || '$',
            onConfirm: processCheckout
        });
    }

    async function processCheckout(paymentData) {
        try {
            const response = await fetch(config.baseUrl + 'pos/procesarVenta', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    items: cart,
                    notes: elements.saleNotes ? elements.saleNotes.value.trim() : '',
                    payment_method: paymentData.payment_method,
                    amount_received: paymentData.amount_received,
                    transaction_reference: paymentData.transaction_reference
                })
            });

            const result = await response.json();

            if (result.success) {
                showSaleSuccess(result);
                cart = [];
                if (elements.saleNotes) elements.saleNotes.value = '';
                localStorage.removeItem(STORAGE_KEY);
                renderCart();
                closeMobileCart();
            } else {
                if (result.caja_cerrada) {
                    showToast('La caja está cerrada. Abra la caja para continuar.', true);
                } else {
                    showToast(result.message || 'Error al procesar la venta', true);
                }
                throw new Error(result.message);
            }
        } catch (error) {
            if (error.message) {
                throw error;
            }
            showToast('Error de conexión. Intente nuevamente.', true);
            throw error;
        }
    }

    async function openFiadoModal() {
        if (cart.length === 0) return;

        try {
            const response = await fetch(config.baseUrl + 'pos/getClientes', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const clientes = await response.json();

            if (elements.fiadoCustomerSelect) {
                elements.fiadoCustomerSelect.innerHTML = '<option value="">-- Seleccionar cliente --</option>' +
                    clientes.map(c => `<option value="${c.id}">${escapeHtml(c.name)} (${c.document_number || 'S/D'})</option>`).join('');
            }

            const modal = bootstrap.Modal.getOrCreateInstance(elements.fiadoModal);
            modal.show();
        } catch (error) {
            showToast('Error al cargar la lista de clientes.', true);
        }
    }

    async function processFiado() {
        const customerId = elements.fiadoCustomerSelect.value;
        if (!customerId) {
            alert('Por favor, seleccione un responsable para el fiado.');
            return;
        }

        elements.confirmFiadoBtn.disabled = true;
        elements.confirmFiadoBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Guardando...';

        try {
            const response = await fetch(config.baseUrl + 'pos/procesarFiado', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    items: cart,
                    notes: elements.saleNotes ? elements.saleNotes.value.trim() : '',
                    customer_id: customerId
                })
            });

            const result = await response.json();

            if (result.success) {
                bootstrap.Modal.getOrCreateInstance(elements.fiadoModal).hide();
                showToast('Fiado registrado correctamente');
                cart = [];
                if (elements.saleNotes) elements.saleNotes.value = '';
                localStorage.removeItem(STORAGE_KEY);
                renderCart();
                closeMobileCart();
            } else {
                showToast(result.message || 'Error al registrar el fiado', true);
            }
        } catch (error) {
            showToast('Error de conexión al registrar el fiado.', true);
        } finally {
            elements.confirmFiadoBtn.disabled = false;
            elements.confirmFiadoBtn.innerHTML = '<i class="fas fa-save me-1"></i>Confirmar Fiado';
        }
    }

    async function saveQuickCustomer() {
        const name = elements.newCustomerName.value.trim();
        const document_val = elements.newCustomerDocument.value.trim();
        const phone = elements.newCustomerPhone.value.trim();

        if (!name) {
            alert('El nombre es obligatorio.');
            return;
        }

        elements.saveQuickCustomerBtn.disabled = true;
        elements.saveQuickCustomerBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Guardando...';

        try {
            const response = await fetch(config.baseUrl + 'pos/crearCliente', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({ name, document: document_val, phone })
            });

            const result = await response.json();

            if (result.success) {
                showToast('Cliente creado correctamente');
                
                // Recargar lista de clientes
                await openFiadoModal();
                
                // Seleccionar el nuevo cliente automáticamente
                elements.fiadoCustomerSelect.value = result.id;
                
                // Volver a la vista de selección
                elements.fiadoAddCustomerContainer.style.display = 'none';
                elements.fiadoSelectContainer.style.display = 'block';
                
                // Limpiar campos
                elements.newCustomerName.value = '';
                elements.newCustomerDocument.value = '';
                elements.newCustomerPhone.value = '';
            } else {
                showToast(result.message || 'Error al crear cliente', true);
            }
        } catch (error) {
            showToast('Error de conexión al crear cliente.', true);
        } finally {
            elements.saveQuickCustomerBtn.disabled = false;
            elements.saveQuickCustomerBtn.innerHTML = '<i class="fas fa-save me-1"></i>Guardar Cliente';
        }
    }

    function showSaleSuccess(result) {
        elements.successInvoice.textContent = result.invoice_number || '-';
        elements.successTotal.textContent = formatMoney(result.total);

        if (elements.successPaymentMethod) {
            elements.successPaymentMethod.textContent = result.payment_label
                ? 'Pago: ' + result.payment_label
                : '';
        }

        if (elements.successChangeRow && elements.successChange) {
            const hasChange = result.payment_method === 'cash' && (result.change || 0) > 0;
            elements.successChangeRow.classList.toggle('d-none', !hasChange);
            elements.successChange.textContent = formatMoney(result.change || 0);
        }

        if (elements.printInvoiceBtn && result.invoice_url) {
            elements.printInvoiceBtn.href = result.invoice_url;
            window.MokanaFacturacion.openInvoice(result.invoice_url);
        }

        const modal = bootstrap.Modal.getOrCreateInstance(elements.successModal);
        modal.show();
    }

    function saveCartToStorage() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
    }

    function loadCartFromStorage() {
        try {
            const saved = localStorage.getItem(STORAGE_KEY);
            if (saved) {
                cart = JSON.parse(saved);
            }
        } catch (error) {
            cart = [];
        }
    }

    function toggleMobileCart() {
        elements.cartPanel.classList.toggle('open');
        elements.cartOverlay.classList.toggle('show');
    }

    function openMobileCart() {
        if (window.innerWidth >= 992) return;
        elements.cartPanel.classList.add('open');
        elements.cartOverlay.classList.add('show');
    }

    function closeMobileCart() {
        elements.cartPanel.classList.remove('open');
        elements.cartOverlay.classList.remove('show');
    }

    function formatMoney(value) {
        return (config.currency || '$') + Math.round(Number(value || 0)).toLocaleString('es-CO');
    }

    function roundMoney(value) {
        return Math.round(Number(value || 0));
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function showToast(message, isError) {
        if (!elements.posToast || !elements.posToastMessage) return;

        elements.posToast.classList.remove('text-bg-dark', 'text-bg-danger');
        elements.posToast.classList.add(isError ? 'text-bg-danger' : 'text-bg-dark');
        elements.posToastMessage.textContent = message;

        bootstrap.Toast.getOrCreateInstance(elements.posToast, { delay: 2000 }).show();
    }
})();
