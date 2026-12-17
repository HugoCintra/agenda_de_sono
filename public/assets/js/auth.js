(function () {
    'use strict';

    $(function () {
        const page = document.body.dataset.page;

        if (page === 'login') {
            UI.redirectIfAuthenticated();
            $('#login-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);
                button.disabled = true;
                button.textContent = 'Entrando…';
                try {
                    const response = await Api.post('/api/auth/login', {
                        email: form.email.value,
                        password: form.password.value
                    });
                    Api.setCsrf(response.data.csrf_token);
                    window.location.assign('/dashboard');
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                    button.textContent = 'Entrar';
                }
            });
        }

        if (page === 'register') {
            UI.redirectIfAuthenticated();
            $('#register-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);

                if (form.password.value !== form.password_confirmation.value) {
                    UI.feedback(form, 'As senhas não conferem.', 'danger');
                    form.password_confirmation.classList.add('is-invalid');
                    return;
                }

                button.disabled = true;
                button.textContent = 'Criando…';
                try {
                    await Api.post('/api/auth/register', {
                        nome: form.nome.value,
                        email: form.email.value,
                        password: form.password.value,
                        fuso_horario: form.fuso_horario.value
                    });
                    UI.toast('Conta criada. Faça login para continuar.', 'success');
                    window.setTimeout(function () {
                        window.location.assign('/login');
                    }, 900);
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                    button.textContent = 'Criar conta';
                }
            });
        }
    });
})();
