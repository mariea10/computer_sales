(() => {
    const apiUrl = '../api/references.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const tableHead = document.getElementById('reference-table-head');
    const tableBody = document.getElementById('reference-table-body');
    const searchInput = document.getElementById('reference-search');
    const modal = document.getElementById('reference-modal');
    const form = document.getElementById('reference-form');
    const fieldsContainer = document.getElementById('reference-fields');
    const modalError = document.getElementById('modal-error');
    const message = document.getElementById('reference-message');

    const definitions = {
        categories: {
            label: 'Category',
            plural: 'Categories',
            nameField: 'category_name',
            columns: [
                { key: 'id', label: 'ID' },
                { key: 'name', label: 'Category name' },
                { key: 'reference_count', label: 'Products linked' }
            ],
            fields: [
                { name: 'category_name', label: 'Category name', type: 'text', maxLength: 80, required: true }
            ]
        },
        brands: {
            label: 'Brand',
            plural: 'Brands',
            nameField: 'brand_name',
            columns: [
                { key: 'id', label: 'ID' },
                { key: 'name', label: 'Brand name' },
                { key: 'reference_count', label: 'Products linked' }
            ],
            fields: [
                { name: 'brand_name', label: 'Brand name', type: 'text', maxLength: 80, required: true }
            ]
        },
        branches: {
            label: 'Branch',
            plural: 'Branches',
            nameField: 'branch_name',
            hasStatus: true,
            columns: [
                { key: 'id', label: 'ID' },
                { key: 'name', label: 'Branch name' },
                { key: 'address', label: 'Address' },
                { key: 'contact_number', label: 'Contact number' },
                { key: 'is_active', label: 'Status' },
                { key: 'reference_count', label: 'Linked records' }
            ],
            fields: [
                { name: 'branch_name', label: 'Branch name', type: 'text', maxLength: 120, required: true },
                { name: 'address', label: 'Address', type: 'text', maxLength: 255 },
                { name: 'contact_number', label: 'Contact number', type: 'tel', maxLength: 30 },
                { name: 'is_active', label: 'Status', type: 'status' }
            ]
        },
        salespersons: {
            label: 'Salesperson',
            plural: 'Salespersons',
            nameField: 'salesperson_name',
            hasStatus: true,
            columns: [
                { key: 'id', label: 'ID' },
                { key: 'name', label: 'Salesperson name' },
                { key: 'branch_name', label: 'Branch' },
                { key: 'is_active', label: 'Status' },
                { key: 'reference_count', label: 'Sales linked' }
            ],
            fields: [
                { name: 'salesperson_name', label: 'Salesperson name', type: 'text', maxLength: 120, required: true },
                { name: 'branch_id', label: 'Assigned branch', type: 'branch' },
                { name: 'is_active', label: 'Status', type: 'status' }
            ]
        },
        payment_methods: {
            label: 'Payment method',
            plural: 'Payment methods',
            nameField: 'method_name',
            columns: [
                { key: 'id', label: 'ID' },
                { key: 'name', label: 'Payment method' },
                { key: 'reference_count', label: 'Sales linked' }
            ],
            fields: [
                { name: 'method_name', label: 'Payment method name', type: 'text', maxLength: 60, required: true }
            ]
        }
    };

    let activeEntity = document.querySelector('.reference-tab.is-active')?.dataset.entity || 'categories';
    let records = [];
    let editingId = null;
    let searchTimer = null;
    let loadSequence = 0;

    async function request(url, options = {}) {
        const response = await fetch(url, { cache: 'no-store', ...options });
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

    function setCellValue(cell, record, key) {
        if (key === 'is_active') {
            const badge = document.createElement('span');
            badge.className = record.is_active ? 'reference-status is-active' : 'reference-status is-inactive';
            badge.textContent = record.is_active ? 'Active' : 'Inactive';
            cell.appendChild(badge);
            return;
        }

        if (key === 'reference_count') {
            const count = Number(record.reference_count) || 0;
            cell.textContent = new Intl.NumberFormat('en-PH').format(count);
            if (count > 0) {
                cell.classList.add('reference-count-in-use');
            }
            return;
        }

        cell.textContent = record[key] === null || record[key] === '' ? '—' : String(record[key]);
    }

    function actionButton(label, action, record, disabled = false, title = '') {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `reference-action reference-action-${action}`;
        button.dataset.action = action;
        button.dataset.recordId = String(record.id);
        button.disabled = disabled;
        button.title = title;
        button.textContent = label;
        return button;
    }

    function renderTable() {
        const definition = definitions[activeEntity];
        tableHead.replaceChildren();
        tableBody.replaceChildren();

        [...definition.columns, { key: 'actions', label: 'Actions' }].forEach((column) => {
            const th = document.createElement('th');
            th.scope = 'col';
            th.textContent = column.label;
            tableHead.appendChild(th);
        });

        if (records.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.className = 'reference-state';
            cell.colSpan = definition.columns.length + 1;
            cell.textContent = 'No matching records.';
            row.appendChild(cell);
            tableBody.appendChild(row);
            return;
        }

        records.forEach((record) => {
            const row = document.createElement('tr');
            definition.columns.forEach((column) => {
                const cell = document.createElement('td');
                if (column.key === 'id') {
                    cell.className = 'reference-id';
                }
                setCellValue(cell, record, column.key);
                row.appendChild(cell);
            });

            const actions = document.createElement('td');
            actions.className = 'reference-actions';
            actions.appendChild(actionButton('Edit', 'edit', record));

            if (definition.hasStatus) {
                const activeAction = record.is_active ? 'deactivate' : 'activate';
                actions.appendChild(actionButton(
                    record.is_active ? 'Deactivate' : 'Activate',
                    activeAction,
                    record
                ));
            }

            const referenced = Number(record.reference_count) > 0;
            const usageLabel = activeEntity === 'branches'
                ? 'sales or assigned salespersons'
                : activeEntity === 'categories' || activeEntity === 'brands'
                    ? 'products'
                    : 'sales';
            actions.appendChild(actionButton(
                'Delete',
                'delete',
                record,
                referenced,
                referenced ? `Cannot delete: linked ${usageLabel} exist.` : 'Delete this record'
            ));

            row.appendChild(actions);
            tableBody.appendChild(row);
        });
    }

    async function loadRecords() {
        const sequence = ++loadSequence;
        const params = new URLSearchParams({
            entity: activeEntity,
            search: searchInput.value.trim()
        });
        tableBody.innerHTML = '<tr><td class="reference-state">Loading records...</td></tr>';

        try {
            const result = await request(`${apiUrl}?${params.toString()}`);
            if (sequence !== loadSequence) {
                return;
            }
            records = result.records;
            document.getElementById('record-count').textContent =
                `${new Intl.NumberFormat('en-PH').format(result.count)} ${definitions[activeEntity].plural.toLowerCase()}`;
            renderTable();
            showMessage('');
        } catch (error) {
            if (sequence !== loadSequence) {
                return;
            }
            records = [];
            renderTable();
            showMessage(error.message || 'Could not load reference records.', true);
        }
    }

    function addSelectField(container, field, record) {
        const select = document.createElement('select');
        select.id = `reference-field-${field.name}`;
        select.name = field.name;
        select.required = Boolean(field.required);

        if (field.type === 'status') {
            select.add(new Option('Active', '1'));
            select.add(new Option('Inactive', '0'));
            select.value = record ? String(record.is_active) : '1';
        } else {
            select.add(new Option('Unassigned', ''));
            field.branches.forEach((branch) => {
                const option = new Option(
                    branch.is_active ? branch.name : `${branch.name} (inactive)`,
                    String(branch.id)
                );
                option.disabled = !branch.is_active && (!record || record.branch_id !== branch.id);
                select.add(option);
            });
            select.value = record && record.branch_id !== null ? String(record.branch_id) : '';
        }

        container.appendChild(select);
    }

    async function buildForm(record = null) {
        const definition = definitions[activeEntity];
        fieldsContainer.replaceChildren();

        let branches = [];
        if (activeEntity === 'salespersons') {
            const response = await request(`${apiUrl}?entity=branches&search=`);
            branches = response.records;
        }

        definition.fields.forEach((field) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'reference-field';
            const label = document.createElement('label');
            label.htmlFor = `reference-field-${field.name}`;
            label.textContent = field.label;
            wrapper.appendChild(label);

            if (field.type === 'status' || field.type === 'branch') {
                addSelectField(wrapper, { ...field, branches }, record);
            } else {
                const input = document.createElement('input');
                input.id = `reference-field-${field.name}`;
                input.name = field.name;
                input.type = field.type;
                input.maxLength = field.maxLength;
                input.required = Boolean(field.required);
                input.value = record ? (record[field.name] ?? '') : '';
                wrapper.appendChild(input);
            }

            fieldsContainer.appendChild(wrapper);
        });
    }

    async function openModal(record = null) {
        editingId = record ? record.id : null;
        modalError.hidden = true;
        modalError.textContent = '';
        document.getElementById('modal-title').textContent =
            `${record ? 'Edit' : 'Add'} ${definitions[activeEntity].label.toLowerCase()}`;
        document.getElementById('save-reference-button').textContent = record ? 'Save changes' : 'Save record';

        try {
            await buildForm(record);
            modal.showModal();
            const firstInput = fieldsContainer.querySelector('input, select');
            if (firstInput) {
                firstInput.focus();
            }
        } catch (error) {
            showMessage(error.message || 'Could not load form options.', true);
        }
    }

    async function saveRecord(event) {
        event.preventDefault();
        modalError.hidden = true;
        const payload = {
            action: editingId === null ? 'create' : 'update',
            entity: activeEntity
        };
        if (editingId !== null) {
            payload.id = editingId;
        }

        new FormData(form).forEach((value, key) => {
            payload[key] = value;
        });

        const saveButton = document.getElementById('save-reference-button');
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
            await loadRecords();
            showMessage(result.message);
        } catch (error) {
            modalError.textContent = error.message || 'Could not save this record.';
            modalError.hidden = false;
        } finally {
            saveButton.disabled = false;
        }
    }

    async function runRecordAction(record, action) {
        if (action === 'delete' && !window.confirm(`Delete "${record.name}"? This cannot be undone.`)) {
            return;
        }
        if (action === 'deactivate' && !window.confirm(`Deactivate "${record.name}"? Existing history will be preserved.`)) {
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
                    action,
                    entity: activeEntity,
                    id: record.id
                })
            });
            await loadRecords();
            showMessage(result.message);
        } catch (error) {
            showMessage(error.message || 'Could not update this record.', true);
        }
    }

    document.querySelectorAll('.reference-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            activeEntity = tab.dataset.entity;
            searchInput.value = '';
            document.querySelectorAll('.reference-tab').forEach((item) => {
                const isSelected = item === tab;
                item.classList.toggle('is-active', isSelected);
                item.setAttribute('aria-selected', String(isSelected));
            });
            document.getElementById('add-reference-button').textContent =
                `+ Add ${definitions[activeEntity].label.toLowerCase()}`;
            loadRecords();
        });
    });

    document.getElementById('add-reference-button').addEventListener('click', () => openModal());
    document.getElementById('close-modal-button').addEventListener('click', () => modal.close());
    document.getElementById('cancel-modal-button').addEventListener('click', () => modal.close());
    form.addEventListener('submit', saveRecord);
    tableBody.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) {
            return;
        }
        const record = records.find((item) => item.id === Number(button.dataset.recordId));
        if (!record) {
            showMessage('This record is no longer in the list. Refresh and try again.', true);
            return;
        }
        if (button.dataset.action === 'edit') {
            openModal(record);
        } else {
            runRecordAction(record, button.dataset.action);
        }
    });

    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(loadRecords, 250);
    });

    document.getElementById('add-reference-button').textContent =
        `+ Add ${definitions[activeEntity].label.toLowerCase()}`;
    loadRecords();
})();
