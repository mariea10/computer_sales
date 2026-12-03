(() => {
    const apiUrl = '../api/products.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const tableBody = document.getElementById('product-table-body');
    const searchInput = document.getElementById('product-search');
    const categoryFilter = document.getElementById('category-filter');
    const brandFilter = document.getElementById('brand-filter');
    const modal = document.getElementById('product-modal');
    const form = document.getElementById('product-form');
    const modalError = document.getElementById('modal-error');
    const message = document.getElementById('product-message');
    const currency = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2
    });

    let products = [];
    let editingProductId = null;
    let searchTimer = null;
    let loadSequence = 0;

    async function request(url, options = {}) {
        const response = await fetch(url, {
            cache: 'no-store',
            ...options
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || 'The request could not be completed.');
        }

        return result;
    }

    function showMessage(text, isError = false) {
        message.textContent = text;
        message.classList.toggle('is-error', isError);
        message.hidden = text === '';
    }

    function appendOptions(select, items, idKey, nameKey, placeholder) {
        const selected = select.value;
        select.replaceChildren(new Option(placeholder, ''));

        items.forEach((item) => {
            select.add(new Option(item[nameKey], String(item[idKey])));
        });

        if ([...select.options].some((option) => option.value === selected)) {
            select.value = selected;
        }
    }

    function createCell(text, className = '') {
        const cell = document.createElement('td');
        if (className) {
            cell.className = className;
        }
        cell.textContent = text;
        return cell;
    }

    function createActionButton(label, action, productId) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `table-action table-action-${action}`;
        button.dataset.action = action;
        button.dataset.productId = String(productId);
        button.textContent = label;
        return button;
    }

    function renderProducts() {
        tableBody.replaceChildren();

        if (products.length === 0) {
            const row = document.createElement('tr');
            const cell = createCell('No products match your search or filters.', 'table-state');
            cell.colSpan = 8;
            row.appendChild(cell);
            tableBody.appendChild(row);
            return;
        }

        products.forEach((product) => {
            const row = document.createElement('tr');
            const idCell = createCell(`#${product.product_id}`, 'product-id');
            const nameCell = document.createElement('td');
            nameCell.className = 'product-name-cell';
            const name = document.createElement('strong');
            name.textContent = product.product_name;
            nameCell.appendChild(name);
            const categoryCell = createCell(product.category_name);
            const brandCell = createCell(product.brand_name);
            const priceCell = createCell(currency.format(Number(product.unit_price)), 'price-cell');
            const stockCell = document.createElement('td');
            stockCell.className = product.is_low_stock ? 'stock-cell is-low-stock' : 'stock-cell';
            const stockValue = document.createElement('strong');
            stockValue.textContent = new Intl.NumberFormat('en-PH').format(product.stock_quantity);
            stockCell.appendChild(stockValue);
            const stockNote = document.createElement('small');
            stockNote.textContent = product.is_low_stock
                ? `Low stock · reorder at ${product.reorder_level}`
                : `Reorder at ${product.reorder_level}`;
            stockCell.appendChild(stockNote);

            const statusCell = document.createElement('td');
            const status = document.createElement('span');
            status.className = product.is_active ? 'status-badge is-active' : 'status-badge is-inactive';
            status.textContent = product.is_active ? 'Active' : 'Inactive';
            statusCell.appendChild(status);

            const actionsCell = document.createElement('td');
            actionsCell.className = 'actions-cell';
            actionsCell.append(
                createActionButton('Edit', 'edit', product.product_id),
                createActionButton('Delete', 'delete', product.product_id)
            );

            row.append(idCell, nameCell, categoryCell, brandCell, priceCell, stockCell, statusCell, actionsCell);
            tableBody.appendChild(row);
        });
    }

    async function loadProducts() {
        const currentSequence = ++loadSequence;
        const params = new URLSearchParams({
            action: 'list',
            search: searchInput.value.trim(),
            category_id: categoryFilter.value,
            brand_id: brandFilter.value
        });
        const loadingRow = document.createElement('tr');
        const loadingCell = createCell('Loading products...', 'table-state');
        loadingCell.colSpan = 8;
        loadingRow.appendChild(loadingCell);
        tableBody.replaceChildren(loadingRow);

        try {
            const result = await request(`${apiUrl}?${params.toString()}`);
            if (currentSequence !== loadSequence) {
                return;
            }

            products = result.products;
            appendOptions(categoryFilter, result.categories, 'category_id', 'category_name', 'All categories');
            appendOptions(brandFilter, result.brands, 'brand_id', 'brand_name', 'All brands');
            appendOptions(document.getElementById('product-category'), result.categories, 'category_id', 'category_name', 'Select category');
            appendOptions(document.getElementById('product-brand'), result.brands, 'brand_id', 'brand_name', 'Select brand');
            document.getElementById('product-count').textContent = new Intl.NumberFormat('en-PH').format(result.total);
            document.getElementById('low-stock-count').textContent = new Intl.NumberFormat('en-PH').format(result.low_stock_count);
            renderProducts();
            showMessage('');
        } catch (error) {
            if (currentSequence !== loadSequence) {
                return;
            }
            tableBody.replaceChildren();
            const row = document.createElement('tr');
            const cell = createCell('Could not load products. Please retry.', 'table-state');
            cell.colSpan = 8;
            row.appendChild(cell);
            tableBody.appendChild(row);
            showMessage(error.message || 'Could not load products.', true);
        }
    }

    function openAddModal() {
        editingProductId = null;
        form.reset();
        document.getElementById('modal-title').textContent = 'Add product';
        document.getElementById('save-product-button').textContent = 'Save product';
        modalError.hidden = true;
        modalError.textContent = '';
        modal.showModal();
        document.getElementById('product-name').focus();
    }

    function openEditModal(product) {
        editingProductId = product.product_id;
        form.elements.product_name.value = product.product_name;
        form.elements.category_id.value = String(product.category_id);
        form.elements.brand_id.value = String(product.brand_id);
        form.elements.unit_price.value = product.unit_price;
        form.elements.stock_quantity.value = product.stock_quantity;
        form.elements.reorder_level.value = product.reorder_level;
        form.elements.is_active.value = String(product.is_active);
        document.getElementById('modal-title').textContent = 'Edit product';
        document.getElementById('save-product-button').textContent = 'Save changes';
        modalError.hidden = true;
        modalError.textContent = '';
        modal.showModal();
        document.getElementById('product-name').focus();
    }

    async function saveProduct(event) {
        event.preventDefault();
        modalError.hidden = true;
        modalError.textContent = '';

        const payload = {
            action: editingProductId === null ? 'create' : 'update',
            product_id: editingProductId,
            product_name: form.elements.product_name.value,
            category_id: Number(form.elements.category_id.value),
            brand_id: Number(form.elements.brand_id.value),
            unit_price: form.elements.unit_price.value,
            stock_quantity: Number(form.elements.stock_quantity.value),
            reorder_level: Number(form.elements.reorder_level.value),
            is_active: Number(form.elements.is_active.value)
        };
        const saveButton = document.getElementById('save-product-button');
        saveButton.disabled = true;

        try {
            const result = await request(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify(payload)
            });
            modal.close();
            await loadProducts();
            showMessage(result.message);
        } catch (error) {
            modalError.textContent = error.message || 'Could not save product.';
            modalError.hidden = false;
        } finally {
            saveButton.disabled = false;
        }
    }

    async function deleteProduct(product) {
        const confirmed = window.confirm(`Delete "${product.product_name}"? This cannot be undone.`);
        if (!confirmed) {
            return;
        }

        try {
            const result = await request(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    action: 'delete',
                    product_id: product.product_id
                })
            });
            await loadProducts();
            showMessage(result.message);
        } catch (error) {
            showMessage(error.message || 'Could not delete product.', true);
        }
    }

    document.getElementById('add-product-button').addEventListener('click', openAddModal);
    document.getElementById('close-modal-button').addEventListener('click', () => modal.close());
    document.getElementById('cancel-modal-button').addEventListener('click', () => modal.close());
    form.addEventListener('submit', saveProduct);

    tableBody.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) {
            return;
        }

        const product = products.find((item) => item.product_id === Number(button.dataset.productId));
        if (!product) {
            showMessage('This product is no longer in the list. Refresh and try again.', true);
            return;
        }

        if (button.dataset.action === 'edit') {
            openEditModal(product);
        } else if (button.dataset.action === 'delete') {
            deleteProduct(product);
        }
    });

    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(loadProducts, 250);
    });
    categoryFilter.addEventListener('change', loadProducts);
    brandFilter.addEventListener('change', loadProducts);

    loadProducts();
})();
