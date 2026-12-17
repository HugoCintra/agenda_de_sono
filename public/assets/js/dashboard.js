(function () {
    'use strict';

    function formatDateOnly(dateString) {
        const parts = String(dateString).split('-');
        return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : String(dateString);
    }

    function renderPlan(plan, cancelled) {
        const host = $('#plan-content');
        if (cancelled) {
            host.html('<span class="badge badge-soft-danger">Planejamento cancelado para hoje</span>');
            return;
        }
        if (!plan) {
            host.html('<p class="muted mb-0">Sem horário planejado para hoje.</p>');
            return;
        }
        host.html(
            '<p class="mb-1">Dormir <span class="plan-time">' + UI.escape(plan.hora_dormir) + '</span></p>'
            + '<p class="mb-0">Acordar <span class="plan-time">' + UI.escape(plan.hora_acordar) + '</span></p>'
            + (plan.excecao ? '<span class="badge badge-soft-warning mt-2">Exceção</span>' : '')
        );
    }

    function renderLast(record, timezone) {
        const host = $('#last-record-content');
        if (!record) {
            host.html('<p class="muted mb-0">Ainda não há registros.</p>');
            return;
        }
        host.html(
            '<p class="mb-1">' + UI.escape(UI.formatDateTime(record.inicio_em, timezone)) + '</p>'
            + '<p class="muted mb-1">até ' + UI.escape(UI.formatDateTime(record.fim_em, timezone)) + '</p>'
            + '<p class="mb-0"><span class="badge badge-soft">' + UI.escape(UI.formatDuration(record.duracao_minutos)) + '</span></p>'
        );
    }

    function renderAverage(average) {
        const host = $('#average-content');
        if (!average.exibir) {
            host.html('<p class="muted mb-0">Registre pelo menos 3 noites nos últimos 30 dias para ver uma média.</p>');
            return;
        }
        host.html(
            '<p class="plan-time mb-1">' + UI.escape(UI.formatDuration(average.minutos)) + '</p>'
            + '<p class="muted mb-0">Últimos 30 dias, ' + UI.escape(average.quantidade) + ' registros.</p>'
        );
    }

    function renderRecommendations(items) {
        if (!items || items.length === 0) {
            $('#recommendations-card').attr('hidden', true);
            return;
        }
        const html = items.map(function (item) {
            return '<article class="recommendation">'
                + '<h3 class="h6 mb-2">' + UI.escape(item.titulo) + '</h3>'
                + '<p class="mb-0 text-secondary" style="white-space:pre-line">' + UI.escape(item.conteudo) + '</p>'
                + '</article>';
        }).join('');
        $('#recommendations').html(html);
        $('#recommendations-card').removeAttr('hidden');
    }

    UI.ready(async function (user) {
        $('#user-name').text(user.nome);
        try {
            const response = await Api.get('/api/dashboard');
            const data = response.data;
            $('#today-label').text('Seu resumo de hoje, ' + formatDateOnly(data.hoje) + '.');
            renderPlan(data.planejamento, data.cancelado);
            renderLast(data.ultimo_registro, user.fuso_horario);
            renderAverage(data.media);
            renderRecommendations(data.recomendacoes);
        } catch (error) {
            UI.toast(error.message || 'Não foi possível carregar o dashboard.', 'danger');
        }
    });
})();
