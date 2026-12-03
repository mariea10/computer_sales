(() => {
    const apiUrl = '../api/users.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const tableBody = document.getElementById('users-table-body');
    const searchInput = document.getElementById('user-search');
    const modal = document.getElementById('user-modal');
    const form = document.getElementById('user-form');
    const message = document.getElementById('users-message');
    const modalError = document.getElementById('user-modal-error');
    let users = [];
    let editingId = null;
    let searchTimer = null;

    async function request(url, options = {}) {
        const response = await fetch(url, { cache: 'no-store', ...options });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || 'The request could not be completed.');
        }
        return result;
    }

    function showMessage(element, text, isError = false) {
        element.textContent = text;
        element.classList.toggle('is-error', isError);
        element.hidden = text === '';
    }

    function addCell(row, value, className = '') {
        const cell = row.insertCell();
        if (className) {
            cell.className = className;
        }
        cell.textContent = value;
        return cell;
    }

    function renderUsers() {
        tableBody.replaceChildren();
        document.getElementById('users-count').textContent = `${users.length} account${users.length === 1 ? '' : 's'}`;

        if (users.length === 0) {
            const row = tableBody.insertRow();
            const cell = row.insertCell();
            cell.colSpan = 6;
            cell.className = 'users-state';
            cell.textContent = 'No matching accounts.';
            return;
        }

        users.forEach((user) => {
            const row = tableBody.insertRow();
            const userCell = row.insertCell();
            userCell.className = 'user-identity';
            const name = document.createElement('strong');
            name.textContent = user.full_name;
            const username = document.createElement('small');
            username.textContent = `@${user.username}`;
            userCell.append(name, username);
            addCell(row, user.email || 'Email not set');
            const role = addCell(row, user.role);
            role.className = 'role-cell';
            const statusCell = row.insertCell();
            const badge = document.createElement('span');
            badge.className = user.is_active ? 'user-status is-active' : 'user-status is-inactive';
            badge.textContent = user.is_active ? 'Active' : 'Pending / inactive';
            statusCell.appendChild(badge);
            addCell(row, user.created_at || '—');

            const actions = row.insertCell();
            actions.className = 'user-actions';
            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.className = 'user-action';
            editButton.dataset.action = 'edit';
            editButton.dataset.userId = String(user.user_id);
            editButton.textContent = 'Edit';
            actions.appendChild(editButton);

            const statusButton = document.createElement('button');
            statusButton.type = 'button';
            statusButton.className = 'user-action';
            statusButton.dataset.action = 'status';
            statusButton.dataset.userId = String(user.user_id);
            statusButton.textContent = user.is_active ? 'Deactivate' : 'Activate';
            actions.appendChild(statusButton);
        });
    }

    async function loadUsers() {
        document.getElementById('users-count').textContent = 'Loading accounts...';
        try {
            const params = new URLSearchParams({ search: searchInput.value.trim() });
            const result = await request(`${apiUrl}?${params.toString()}`);
            users = result.users;
            renderUsers();
        } catch (error) {
            users = [];
            renderUsers();
            showMessage(message, error.message || 'Could not load user accounts.', true);
        }
    }

    function openModal(user = null) {
        editingId = user ? user.user_id : null;
        form.reset();
        modalError.hidden = true;
        document.getElementById('user-modal-title').textContent = user ? 'Edit user account' : 'Add user';
        document.getElementById('user-save').textContent = user ? 'Save changes' : 'Create account';
        document.getElementById('user-password').required = !user;
        document.getElementById('password-hint').textContent = user ? '(leave blank to keep current password)' : '(at least 12 characters)';
        if (user) {
            form.elements.full_name.value = user.full_name;
            form.elements.username.value = user.username;
            form.elements.email.value = user.email || '';
            form.elements.role.value = user.role;
            form.elements.is_active.value = String(user.is_active);
        }
        modal.showModal();
    }

    async function saveUser(event) {
        event.preventDefault();
        modalError.hidden = true;
        const button = document.getElementById('user-save');
        button.disabled = true;
        const payload = Object.fromEntries(new FormData(form).entries());
        payload.action = editingId ? 'update' : 'create';
        payload.is_active = Number(payload.is_active);
        if (editingId) {
            payload.id = editingId;
        }

        try {
            const result = await request(apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify(payload)
            });
            modal.close();
            showMessage(message, result.message);
            await loadUsers();
        } catch (error) {
            showMessage(modalError, error.message || 'Could not save this user.', true);
        } finally {
            button.disabled = false;
        }
    }

    async function setUserStatus(user) {
        const nextStatus = user.is_active ? 0 : 1;
        const actionText = nextStatus === 1 ? 'activate' : 'deactivate';
        if (!window.confirm(`Are you sure you want to ${actionText} ${user.full_name}?`)) {
            return;
        }

        try {
            const result = await request(apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ action: 'set_active', id: user.user_id, is_active: nextStatus })
            });
            showMessage(message, result.message);
            await loadUsers();
        } catch (error) {
            showMessage(message, error.message || 'Could not update account status.', true);
        }
    }

    document.getElementById('add-user-button').addEventListener('click', () => openModal());
    document.getElementById('user-modal-close').addEventListener('click', () => modal.close());
    document.getElementById('user-cancel').addEventListener('click', () => modal.close());
    form.addEventListener('submit', saveUser);
    tableBody.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) {
            return;
        }
        const user = users.find((item) => item.user_id === Number(button.dataset.userId));
        if (!user) {
            showMessage(message, 'This account is no longer in the list. Refresh and try again.', true);
            return;
        }
        if (button.dataset.action === 'edit') {
            openModal(user);
        } else {
            setUserStatus(user);
        }
    });
    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(loadUsers, 250);
    });

    loadUsers();
})();
