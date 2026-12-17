(function () {
    'use strict';

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function toLocalInput(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate())
            + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    }

    function prefill() {
        const end = new Date();
        end.setSeconds(0, 0);
        const start = new Date(end.getTime() - 8 * 60 * 60 * 1000);

        const startInput = document.getElementById('record-start');
        const endInput = document.getElementById('record-end');
        if (startInput && !startInput.value) {
            startInput.value = toLocalInput(start);
        }
        if (endInput && !endInput.value) {
            endInput.value = toLocalInput(end);
        }
    }

    $(function () {
        UI.ready(async function () {
            prefill();

            $('#record-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);

                if (form.fim_em.value <= form.inicio_em.value) {
                    UI.feedback(form, 'O horário de acordar deve ser posterior ao de dormir.', 'danger');
                    form.fim_em.classList.add('is-invalid');
                    return;
                }

                button.disabled = true;
                button.textContent = 'Salvando…';
                try {
                    await Api.post('/api/records', {
                        inicio_em: form.inicio_em.value,
                        fim_em: form.fim_em.value,
                        qualidade: form.qualidade.value === '' ? null : Number(form.qualidade.value),
                        observacao: form.observacao.value.trim() === '' ? null : form.observacao.value.trim()
                    });
                    UI.toast('Registro salvo.', 'success');
                    form.reset();
                    prefill();
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                    button.textContent = 'Salvar registro';
                }
            });
        });
    });
})();
