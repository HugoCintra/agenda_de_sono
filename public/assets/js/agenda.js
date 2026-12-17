(function () {
    'use strict';

    const state = {
        weekStart: null,
        plans: []
    };

    function addDays(dateString, days) {
        const parts = String(dateString).split('-').map(Number);
        const base = Date.UTC(parts[0], parts[1] - 1, parts[2]) + days * 86400000;
        const date = new Date(base);
        return date.getUTCFullYear() + '-'
            + String(date.getUTCMonth() + 1).padStart(2, '0') + '-'
            + String(date.getUTCDate()).padStart(2, '0');
    }

    function formatRange(start, end) {
        const s = start.split('-');
        const e = end.split('-');
        return s[2] + '/' + s[1] + ' – ' + e[2] + '/' + e[1] + '/' + e[0];
    }

    function dayLabel(index) {
        return UI.WEEKDAYS[index - 1] || '';
    }

    function renderWeek(days) {
        const html = days.map(function (day) {
            const cardClass = day.cancelado ? ' is-cancelled' : (day.excecao ? ' is-exception' : '');
            const parts = day.data.split('-');
            let content;
            if (day.planejado) {
                content = '<p class="plan-time mb-1">' + UI.escape(day.planejado.hora_dormir) + ' → ' + UI.escape(day.planejado.hora_acordar) + '</p>'
                    + (day.excecao ? '<span class="badge badge-soft-warning">Exceção</span>' : '');
            } else if (day.cancelado) {
                content = '<span class="badge badge-soft-danger">Cancelado</span>';
            } else {
                content = '<p class="muted mb-1">Sem planejamento</p>';
            }

            return '<div class="col-12 col-sm-6 col-xl">'
                + '<article class="card card-agenda day-card' + cardClass + '">'
                + '<div class="card-body d-flex flex-column">'
                + '<div class="day-name">' + UI.escape(dayLabel(day.dia_semana)) + '</div>'
                + '<div class="day-date mb-2">' + parts[2] + '/' + parts[1] + '</div>'
                + content
                + '<div class="mt-auto pt-2">'
                + '<button class="btn btn-link btn-sm px-0" type="button" data-exception-date="' + UI.escape(day.data) + '">Definir exceção</button>'
                + '</div></div></article></div>';
        }).join('');

        $('#week-grid').html(html);
    }

    function renderPlans(plans) {
        state.plans = plans || [];
        if (!plans || plans.length === 0) {
            $('#plans-list').html('<p class="muted mb-0">Nenhum padrão cadastrado ainda.</p>');
            return;
        }
        const html = plans.map(function (plan) {
            const days = (plan.dias || []).map(dayLabel).join(', ');
            return '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">'
                + '<div>'
                + '<span class="plan-time">' + UI.escape(plan.hora_dormir) + ' → ' + UI.escape(plan.hora_acordar) + '</span>'
                + '<div class="muted small">Dias: ' + UI.escape(days || '—')
                + ' · desde ' + UI.escape(plan.valido_desde)
                + (plan.valido_ate ? ' até ' + UI.escape(plan.valido_ate) : '')
                + '</div></div>'
                + '<button class="btn btn-sm btn-danger-soft" type="button" data-delete-plan="' + UI.escape(plan.id) + '">Remover</button>'
                + '</div>';
        }).join('');
        $('#plans-list').html(html);
    }

    async function load(week) {
        try {
            const query = week ? '?week=' + encodeURIComponent(week) : '';
            const response = await Api.get('/api/agenda' + query);
            const data = response.data;
            state.weekStart = data.semana_inicio;
            $('#week-label').text(formatRange(data.semana_inicio, data.semana_fim));
            renderWeek(data.dias);
            renderPlans(data.planejamentos);

            const dateInput = document.getElementById('exception-date');
            if (dateInput && !dateInput.value) {
                const today = new Date().toLocaleDateString('sv-SE');
                const inWeek = data.dias.some(function (day) { return day.data === today; });
                dateInput.value = inWeek ? today : data.semana_inicio;
            }
        } catch (error) {
            UI.toast(error.message || 'Não foi possível carregar a agenda.', 'danger');
        }
    }

    $(function () {
        UI.ready(async function () {
            await load(null);

            $('#prev-week').on('click', function () {
                if (state.weekStart) {
                    load(addDays(state.weekStart, -7));
                }
            });

            $('#next-week').on('click', function () {
                if (state.weekStart) {
                    load(addDays(state.weekStart, 7));
                }
            });

            $('#week-grid').on('click', '[data-exception-date]', function () {
                const date = this.getAttribute('data-exception-date');
                $('#exception-date').val(date);
                document.getElementById('exception-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
            });

            $('#plan-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);
                const days = $(form).find('input[name="dias[]"]:checked').map(function () {
                    return Number(this.value);
                }).get();

                if (days.length === 0) {
                    UI.feedback(form, 'Selecione ao menos um dia.', 'danger');
                    return;
                }

                button.disabled = true;
                try {
                    await Api.post('/api/plans', {
                        hora_dormir: form.hora_dormir.value,
                        hora_acordar: form.hora_acordar.value,
                        dias: days,
                        valido_desde: form.valido_desde.value || null,
                        valido_ate: form.valido_ate.value || null
                    });
                    UI.toast('Planejamento adicionado.', 'success');
                    form.reset();
                    await load(state.weekStart);
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                }
            });

            $('#exception-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                const date = form.data.value;
                const cancel = form.cancelar.checked;
                UI.clearErrors(form);

                button.disabled = true;
                try {
                    await Api.put('/api/exceptions/' + encodeURIComponent(date), {
                        cancelar: cancel,
                        hora_dormir: cancel ? null : form.hora_dormir.value,
                        hora_acordar: cancel ? null : form.hora_acordar.value
                    });
                    UI.toast('Exceção salva.', 'success');
                    await load(state.weekStart);
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                }
            });

            $('#exception-cancel').on('change', function () {
                const disabled = this.checked;
                $('#exception-times :input').prop('disabled', disabled);
            });

            $('#plans-list').on('click', '[data-delete-plan]', async function () {
                const id = this.getAttribute('data-delete-plan');
                if (!window.confirm('Remover este padrão semanal?')) {
                    return;
                }
                this.disabled = true;
                try {
                    await Api.del('/api/plans/' + encodeURIComponent(id));
                    UI.toast('Planejamento removido.', 'success');
                    await load(state.weekStart);
                } catch (error) {
                    UI.toast(error.message || 'Não foi possível remover.', 'danger');
                    this.disabled = false;
                }
            });
        });
    });
})();
