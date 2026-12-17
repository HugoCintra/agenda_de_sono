(function () {
    'use strict';

    function clearErrors(form) {
        if (!form) {
            return;
        }
        form.querySelectorAll('.is-invalid').forEach(function (field) {
            field.classList.remove('is-invalid');
        });
        form.querySelectorAll('[data-generated-feedback]').forEach(function (feedback) {
            feedback.remove();
        });
        const alert = form.querySelector('[data-form-feedback]');
        if (alert) {
            alert.remove();
        }
    }

    function feedback(container, message, type) {
        if (!container) {
            return;
        }
        clearErrors(container);
        const tone = type || 'danger';
        const alert = document.createElement('div');
        alert.className = 'alert alert-' + tone + ' py-2';
        alert.setAttribute('role', 'alert');
        alert.setAttribute('data-form-feedback', '');
        alert.textContent = message;
        container.prepend(alert);
    }

    function applyErrors(form, errors) {
        if (!form) {
            return;
        }
        Object.keys(errors || {}).forEach(function (field) {
            const input = form.querySelector('[name="' + field.replace(/"/g, '\\"') + '"]');
            if (!input) {
                return;
            }
            input.classList.add('is-invalid');
            const message = document.createElement('div');
            message.className = 'invalid-feedback d-block';
            message.setAttribute('data-generated-feedback', '');
            message.textContent = errors[field];
            input.insertAdjacentElement('afterend', message);
        });
    }

    function showError(error, form) {
        const components = window.Components || window.UI || {};
        const message = (error && error.message) || 'Não foi possível concluir a operação.';
        if (form) {
            feedback(form, message, 'danger');
            applyErrors(form, (error && error.errors) || {});
        } else if (typeof components.toast === 'function') {
            components.toast(message, 'danger');
        }
    }

    function isEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value || '').trim());
    }

    function isTime(value) {
        return /^([01]\d|2[0-3]):[0-5]\d$/.test(String(value || '').trim());
    }

    function isDate(value) {
        const text = String(value || '').trim();
        if (!/^\d{4}-\d{2}-\d{2}$/.test(text)) {
            return false;
        }
        const parts = text.split('-').map(Number);
        const date = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
        return date.getUTCFullYear() === parts[0]
            && date.getUTCMonth() === parts[1] - 1
            && date.getUTCDate() === parts[2];
    }

    function passwordStrength(value) {
        const text = String(value || '');
        if (text.length < 10) {
            return { ok: false, message: 'A senha deve ter ao menos 10 caracteres.' };
        }
        if (!/[A-Za-z]/.test(text) || !/\d/.test(text)) {
            return { ok: false, message: 'Use ao menos uma letra e um número.' };
        }
        return { ok: true, message: '' };
    }

    window.Validation = {
        clearErrors,
        feedback,
        applyErrors,
        showError,
        isEmail,
        isTime,
        isDate,
        passwordStrength
    };
})();
