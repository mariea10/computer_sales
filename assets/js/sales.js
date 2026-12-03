(() => {
    const apiUrl = '../api/sales.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const productSelect = document.getElementById('sale-product');
    const quantityInput = document.getElementById('sale-quantity');
    const paymentSelect = document.getElementById('sale-payment');
    const branchSelect = document.getElementById('sale-branch');
    const salespersonSelect = document.getElementById('sale-salesperson');
    const checkoutButton = document.getElementById('checkout-button');
    const salesMessage = document.getElementById('sales-message');
    const successMessage = document.getElementById('checkout-success');
    const historyBody = document.getElementById('sales-table-body');
    const currency = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2
    });

    let products = [];
    let salespersons = [];
    let historyTimer = null;
    let historySequence = 0;
    let isSubmitting = false;

    async function request(url, options = {}) {
        const response = await fetch(url, { cache: 'no-store', ...options });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || 'The request could not be completed.');
        }
        return result;
    }

    function showSalesMessage(text, isError = false) {
        salesMessage.textContent = text;
        salesMessage.classList.toggle('is-error', isError);
        salesMessage.hidden = text === '';
    }

    function createCell(text, className = '') {
        const cell = document.createElement('td');
        if (className) {
            cell.className = className;
        }
        cell.textContent = text;
        return cell;
    }

    function populateSelect(select, items, idKey, nameKey, placeholder) {
        select.replaceChildren(new Option(placeholder, ''));
        items.forEach((item) => {
            select.add(new Option(item[nameKey], String(item[idKey])));
        });
    }

    function updateSalespersons() {
        const branchId = Number(branchSelect.value);
        const available = salespersons.filter((salesperson) =>
            salesperson.branch_id === null || salesperson.branch_id === branchId
        );
        const placeholder = branchId ? 'Select salesperson' : 'Select a branch first';
        populateSelect(salespersonSelect, available, 'salesperson_id', 'salesperson_name', placeholder);
        salespersonSelect.disabled = branchId === 0 || available.length === 0;
        if (branchId && available.length === 0) {
            salespersonSelect.options[0].textContent = 'No active salesperson for this branch';
        }
        updateCheckoutState();
    }

    function selectedProduct() {
        return products.find((product) => product.product_id === Number(productSelect.value)) || null;
    }

    function updateCheckoutState() {
        const product = selectedProduct();
        const quantity = Number(quantityInput.value);
        const canSell = product !== null
            && product.stock_quantity >= 1
            && Number.isInteger(quantity)
            && quantity >= 1
            && quantity <= product.stock_quantity;

        document.getElementById('sale-unit-price').textContent = product
            ? currency.format(Number(product.unit_price))
            : '—';
        document.getElementById('sale-stock').textContent = product
            ? new Intl.NumberFormat('en-PH').format(product.stock_quantity)
            : '—';
        document.getElementById('sale-total').textContent = product && Number.isInteger(quantity) && quantity > 0
            ? currency.format(Number(product.unit_price) * quantity)
            : currency.format(0);

        if (product && product.stock_quantity > 0) {
            quantityInput.max = String(product.stock_quantity);
        } else {
            quantityInput.removeAttribute('max');
        }

        checkoutButton.disabled = isSubmitting
            || !canSell
            || paymentSelect.value === ''
            || branchSelect.value === ''
            || salespersonSelect.value === '';
    }

    async function loadOptions() {
        try {
            const result = await request(`${apiUrl}?action=options`);
            products = result.products;
            salespersons = result.salespersons;

            const productOptions = products.map((product) => ({
                ...product,
                product_name: `${product.product_name} · ${currency.format(Number(product.unit_price))} · ${product.stock_quantity} in stock`
            }));
            populateSelect(productSelect, productOptions, 'product_id', 'product_name', 'Select a product');
            populateSelect(paymentSelect, result.payment_methods, 'payment_method_id', 'method_name', 'Select payment method');
            populateSelect(branchSelect, result.branches, 'branch_id', 'branch_name', 'Select branch');
            updateSalespersons();
            if (products.length === 0) {
                showSalesMessage('There are no active products available for checkout.', true);
            } else if (products.every((product) => product.stock_quantity < 1)) {
                showSalesMessage('All active products are out of stock. Update stock in Products before recording a sale.', true);
            } else {
                showSalesMessage('');
            }
        } catch (error) {
            showSalesMessage(error.message || 'Could not load checkout options.', true);
            checkoutButton.disabled = true;
        }
    }

    function renderHistory(sales) {
        historyBody.replaceChildren();
        if (sales.length === 0) {
            const row = document.createElement('tr');
            const cell = createCell('No sales match these filters.', 'sales-table-state');
            cell.colSpan = 8;
            row.appendChild(cell);
            historyBody.appendChild(row);
            return;
        }

        sales.forEach((sale) => {
            const row = document.createElement('tr');
            const transactionCell = document.createElement('td');
            transactionCell.className = 'transaction-cell';
            const date = document.createElement('span');
            date.textContent = sale.sale_date;
            const transaction = document.createElement('strong');
            transaction.textContent = sale.transaction_id;
            transactionCell.append(date, transaction);

            const qty = createCell(new Intl.NumberFormat('en-PH').format(sale.quantity), 'quantity-cell');
            const unitPrice = createCell(currency.format(Number(sale.unit_price)), 'money-cell');
            const total = createCell(currency.format(Number(sale.total_amount)), 'total-cell');
            const branchCell = document.createElement('td');
            branchCell.className = 'branch-cell';
            const branch = document.createElement('strong');
            branch.textContent = sale.branch_name;
            const salesperson = document.createElement('span');
            salesperson.textContent = sale.salesperson_name || '—';
            branchCell.append(branch, salesperson);

            const receiptCell = document.createElement('td');
            const receiptLink = document.createElement('a');
            receiptLink.className = 'receipt-link';
            receiptLink.href = `receipt.php?id=${encodeURIComponent(sale.sale_id)}`;
            receiptLink.textContent = 'View';
            receiptLink.setAttribute('aria-label', `View receipt for ${sale.transaction_id}`);
            receiptCell.appendChild(receiptLink);

            row.append(
                transactionCell,
                createCell(sale.product_name, 'history-product'),
                qty,
                unitPrice,
                total,
                createCell(sale.payment_method),
                branchCell,
                receiptCell
            );
            historyBody.appendChild(row);
        });
    }

    async function loadHistory() {
        const sequence = ++historySequence;
        const params = new URLSearchParams({
            action: 'history',
            transaction_id: document.getElementById('history-search').value.trim(),
            from_date: document.getElementById('history-from').value,
            to_date: document.getElementById('history-to').value
        });
        const loadingRow = document.createElement('tr');
        const loadingCell = createCell('Loading sales history...', 'sales-table-state');
        loadingCell.colSpan = 8;
        loadingRow.appendChild(loadingCell);
        historyBody.replaceChildren(loadingRow);

        try {
            const result = await request(`${apiUrl}?${params.toString()}`);
            if (sequence !== historySequence) {
                return;
            }
            document.getElementById('history-count').textContent =
                `${new Intl.NumberFormat('en-PH').format(result.count)} transactions`;
            renderHistory(result.sales);
        } catch (error) {
            if (sequence !== historySequence) {
                return;
            }
            document.getElementById('history-count').textContent = 'Unavailable';
            const row = document.createElement('tr');
            const cell = createCell(error.message || 'Could not load sales history.', 'sales-table-state');
            cell.colSpan = 8;
            row.appendChild(cell);
            historyBody.replaceChildren(row);
        }
    }

    async function completeSale(event) {
        event.preventDefault();
        successMessage.hidden = true;
        showSalesMessage('');
        const product = selectedProduct();
        if (!product) {
            showSalesMessage('Select a product to continue.', true);
            return;
        }

        const payload = {
            action: 'checkout',
            product_id: product.product_id,
            quantity: quantityInput.value,
            payment_method_id: paymentSelect.value,
            branch_id: branchSelect.value,
            salesperson_id: salespersonSelect.value
        };
        isSubmitting = true;
        checkoutButton.textContent = 'Processing...';
        updateCheckoutState();

        try {
            const result = await request(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(payload)
            });
            successMessage.replaceChildren();
            const text = document.createTextNode(`${result.message} Transaction `);
            const link = document.createElement('a');
            link.href = `receipt.php?id=${encodeURIComponent(result.transaction.sale_id || '')}`;
            link.textContent = result.transaction.transaction_id;
            successMessage.append(text, link);
            successMessage.hidden = false;
            await Promise.all([loadOptions(), loadHistory()]);
        } catch (error) {
            showSalesMessage(error.message || 'Could not complete the sale.', true);
        } finally {
            isSubmitting = false;
            checkoutButton.textContent = 'Complete sale';
            updateCheckoutState();
        }
    }

    document.getElementById('checkout-form').addEventListener('submit', completeSale);
    productSelect.addEventListener('change', updateCheckoutState);
    quantityInput.addEventListener('input', updateCheckoutState);
    paymentSelect.addEventListener('change', updateCheckoutState);
    branchSelect.addEventListener('change', updateSalespersons);

    document.getElementById('history-search').addEventListener('input', () => {
        window.clearTimeout(historyTimer);
        historyTimer = window.setTimeout(loadHistory, 250);
    });
    document.getElementById('history-from').addEventListener('change', loadHistory);
    document.getElementById('history-to').addEventListener('change', loadHistory);
    document.getElementById('clear-history-filters').addEventListener('click', () => {
        document.getElementById('history-search').value = '';
        document.getElementById('history-from').value = '';
        document.getElementById('history-to').value = '';
        loadHistory();
    });

    loadOptions();
    loadHistory();
})();
