(() => {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const authMessage = document.getElementById('auth-message');

    if (window.lucide) {
        window.lucide.createIcons();
    }

    function captchaToken(form) {
        return form.querySelector('[name="cf-turnstile-response"]')?.value || '';
    }

    function showMessage(element, text, isError = false) {
        if (!element) {
            return;
        }
        element.textContent = text;
        element.classList.toggle('is-error', isError);
        element.classList.toggle('is-success', !isError && text !== '');
        element.hidden = text === '';
    }

    async function submitForm(form) {
        const message = form.querySelector('.form-message');
        const submitButton = form.querySelector('button[type="submit"]');
        const action = form.dataset.action;
        const endpoint = form.dataset.endpoint;
        const payload = Object.fromEntries(new FormData(form).entries());
        payload.captcha_token = captchaToken(form);

        if (action === 'login') {
            payload.remember_me = form.querySelector('[name="remember_me"]')?.checked === true;
        }
        if (action === 'login' || action === 'register') {
            payload.action = action;
        }

        showMessage(message, '');
        const label = submitButton.querySelector('span');
        const originalLabel = label?.textContent || '';
        const loadingLabels = {
            login: 'Signing in...',
            register: 'Creating account...',
            request: 'Sending request...',
            reset: 'Updating password...'
        };
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        if (label) {
            label.textContent = loadingLabels[action] || 'Please wait...';
        }
        const controller = new AbortController();
        const timeoutId = window.setTimeout(() => controller.abort(), 15000);

        try {
            const url = new URL(endpoint, window.location.href);
            if (action === 'login' || action === 'register') {
                url.searchParams.set('action', action);
            }
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfMeta.content
                },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
                signal: controller.signal,
                cache: 'no-store'
            });
            const responseText = await response.text();
            let result;
            try {
                result = JSON.parse(responseText);
            } catch {
                throw new Error(`The server returned an invalid response (${response.status}). Please try again or contact the administrator.`);
            }

            if (!response.ok) {
                throw new Error(result.error || `The request could not be completed (${response.status}).`);
            }

            if (action === 'login') {
                window.location.assign(form.dataset.successUrl || 'dashboard.php');
                return;
            }
            if (action === 'reset') {
                showMessage(message, result.message || 'Password updated. Redirecting to sign in.');
                window.setTimeout(() => {
                    window.location.assign(form.dataset.successUrl || 'login.php');
                }, 1000);
                return;
            }

            showMessage(message, result.message || 'Request completed.');
            if (action === 'register' || action === 'request') {
                form.reset();
            }
            if (window.turnstile) {
                window.turnstile.reset();
            }
        } catch (error) {
            const errorMessage = error.name === 'AbortError'
                ? 'The request timed out. Check your connection and try again.'
                : error.message || 'The request could not be completed. Please try again.';
            showMessage(message, errorMessage, true);
            if (window.turnstile) {
                window.turnstile.reset();
            }
        } finally {
            window.clearTimeout(timeoutId);
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
            if (label) {
                label.textContent = originalLabel;
            }
        }
    }

    document.querySelectorAll('form[data-action][data-endpoint]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            submitForm(form);
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) {
                return;
            }
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(showPassword));
            button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        });
    });

    document.querySelectorAll('[data-logout-button]').forEach((logoutButton) => {
        logoutButton.addEventListener('click', async () => {
            logoutButton.disabled = true;
            showMessage(authMessage, '');

            try {
                const response = await fetch(`${logoutButton.dataset.authEndpoint}?action=logout`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfMeta.content
                    },
                    cache: 'no-store'
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.error || 'Unable to sign out.');
                }

                window.location.assign(logoutButton.dataset.loginUrl || 'login.php');
            } catch (error) {
                showMessage(authMessage, error.message || 'Unable to sign out. Please try again.', true);
                logoutButton.disabled = false;
            }
        });
    });
})();
