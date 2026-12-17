const authForms = document.querySelectorAll(
    'form[data-auth-action]'
);

authForms.forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const action = form.dataset.authAction;

        const formData = new FormData(form);

        const payload = Object.fromEntries(formData);

        payload.action = action;

        const message = form.querySelector('.form-message');

        const button = form.querySelector(
            'button[type="submit"]'
        );

        button.disabled = true;

        message.textContent = 'Processing...';
        message.className = 'form-message';

        try {
            const response = await fetch('/api/auth', {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json'
                },

                credentials: 'same-origin',

                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (!response.ok || data.status !== 'ok') {
                throw new Error(
                    data.message || 'Request failed.'
                );
            }

            message.textContent = data.message;
            message.classList.add('success-message');

            if (action === 'register') {
                window.location.assign(
                    '/auth?registered=1'
                );

            } else if (action === 'login') {
                window.location.assign('/');

            } else if (action === 'logout') {
                window.location.assign('/auth');
            }

        } catch (error) {
            message.textContent = error.message;
            message.classList.add('error-message');

        } finally {
            button.disabled = false;
        }
    });
});