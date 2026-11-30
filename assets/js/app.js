document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    const dataNode = document.getElementById('product-data');
    if (!dataNode) {
        return;
    }

    let products = {};
    try {
        products = JSON.parse(dataNode.textContent || '{}');
    } catch (error) {
        products = {};
    }

    document.querySelectorAll('[data-stock-product]').forEach((select) => {
        const form = select.closest('form');
        if (!form) {
            return;
        }

        const info = form.querySelector('[data-stock-info]');
        const quantityInput = form.querySelector('input[name="quantity"]');
        const supplierSelect = form.querySelector('select[name="supplier_id"]');
        const mode = form.getAttribute('data-stock-mode');

        const selectedProduct = () => products[select.value] || null;

        const updateInfo = () => {
            const product = selectedProduct();
            if (!info) {
                return;
            }
            if (!product) {
                info.textContent = 'Choose a product to see the quantity on hand.';
                return;
            }
            const low = Number(product.quantity) < Number(product.min_stock);
            info.textContent = 'On hand: ' + product.quantity + ' ' + product.unit
                + '. Minimum: ' + product.min_stock + '.'
                + (low ? ' This item is below its minimum level.' : '');
            if (quantityInput && mode === 'out') {
                quantityInput.max = String(product.quantity);
            }
        };

        select.addEventListener('change', () => {
            updateInfo();
            const product = selectedProduct();
            if (mode === 'in' && supplierSelect) {
                supplierSelect.value = product && product.supplier_id ? String(product.supplier_id) : '';
            }
        });

        form.addEventListener('submit', (event) => {
            if (mode !== 'out' || !quantityInput) {
                return;
            }
            const product = selectedProduct();
            const quantity = Number(quantityInput.value);
            if (product && quantity > Number(product.quantity)) {
                event.preventDefault();
                window.alert('Only ' + product.quantity + ' ' + product.unit + ' are available for this product.');
            }
        });

        updateInfo();
    });
});
