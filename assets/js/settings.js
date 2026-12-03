(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    async function saveForm(form, action, messageElement) {
        const button = form.querySelector('button[type="submit"]');
        const payload = Object.fromEntries(new FormData(form).entries());
        payload.action = action;
        messageElement.hidden = true;
        button.disabled = true;

        try {
            const response = await fetch('../api/profile.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify(payload),
                cache: 'no-store'
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || 'The request could not be completed.');
            }
            messageElement.textContent = result.message;
            messageElement.classList.remove('is-error');
            messageElement.hidden = false;
            if (action === 'update_profile') {
                document.querySelector('.user-details strong').textContent = form.elements.full_name.value.trim();
                form.elements.current_password.value = '';
            } else {
                form.reset();
            }
        } catch (error) {
            messageElement.textContent = error.message || 'The request could not be completed.';
            messageElement.classList.add('is-error');
            messageElement.hidden = false;
        } finally {
            button.disabled = false;
        }
    }

    document.getElementById('profile-form').addEventListener('submit', (event) => {
        event.preventDefault();
        saveForm(event.currentTarget, 'update_profile', document.getElementById('profile-message'));
    });
    document.getElementById('password-form').addEventListener('submit', (event) => {
        event.preventDefault();
        saveForm(event.currentTarget, 'change_password', document.getElementById('password-message'));
    });
})();
