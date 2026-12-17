(function () {
    'use strict';

    const state = {
        page: 1,
        perPage: 20
    };

    function qualityBadge(quality) {
        if (!quality) {
            return '';
        }
        return '<span class="badge badge-soft">Qualidade ' + UI.escape(quality) + '/5</span>';
    }

    function renderRecords(items, user) {
        if (!items || items.length === 0) {
            $('#records-list').html('<div class="col-12"><div class="card card-agenda"><div class="card-body empty-state"><span class="icon" aria-hidden="true">☾</span>Nenhum registro no período.</div></div></div>');
            return;
        }

        const html = items.map(function (record) {
            return '<div class="col-md-6 col-xl-4">'
                + '<article class="record-item d-flex flex-column">'
                + '<h3>' + UI.escape(UI.formatDate(record.inicio_em, user.fuso_horario)) + '</h3>'
                + '<p class="muted small mb-2">' + UI.escape(UI.formatDateTime(record.inicio_em, user.fuso_horario))
                + ' → ' + UI.escape(UI.formatDateTime(record.fim_em, user.fuso_horario)) + '</p>'
                + '<p class="mb-2"><span class="badge badge-soft">' + UI.escape(UI.formatDuration(record.duracao_minutos)) + '</span> '
                + qualityBadge(record.qualidade) + '</p>'
                + (record.observacao
                    ? '<p class="small text-secondary mb-2" style="white-space:pre-line">' + UI.escape(record.observacao) + '</p>'
                    : '')
                + '<div class="mt-auto pt-2 d-flex gap-2">'
                + '<button class="btn btn-sm btn-outline-secondary" type="button" data-edit="' + UI.escape(record.id) + '">Editar</button>'
                + '<button class="btn btn-sm btn-danger-soft" type="button" data-delete="' + UI.escape(record.id) + '">Excluir</button>'
                + '</div></article></div>';
        }).join('');

        $('#records-list').html(html);
    }

    function renderPagination(meta) {
        const nav = document.getElementById('pagination');
        if (!nav) {
            return;
        }
        nav.innerHTML = '';
        if (meta.total_pages <= 1) {
            return;
        }
        for (let page = 1; page <= meta.total_pages; page += 1) {
            const li = document.createElement('li');
            li.className = 'page-item' + (page === meta.page ? ' active' : '');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-link';
            button.textContent = String(page);
            button.dataset.page = String(page);
            li.appendChild(button);
            nav.appendChild(li);
        }
    }

    async function load(user) {
        try {
            const response = await Api.get('/api/records?page=' + state.page + '&per_page=' + state.perPage);
            const data = response.data;
            renderRecords(data.items, user);
            const meta = data.meta;
            $('#history-range').text(
                'Mostrando ' + UI.escape(data.items.length) + ' de ' + UI.escape(meta.total)
                + ' registros · ' + UI.escape(meta.from.split('-').reverse().join('/'))
                + ' a ' + UI.escape(meta.to.split('-').reverse().join('/'))
            );
            renderPagination(meta);
        } catch (error) {
            UI.toast(error.message || 'Não foi possível carregar o histórico.', 'danger');
        }
    }

    let cache = {};

    $(function () {
        UI.ready(async function (user) {
            await load(user);

            $('#pagination').on('click', '[data-page]', function () {
                state.page = Number(this.getAttribute('data-page')) || 1;
                load(user);
            });

            $('#records-list').on('click', '[data-edit]', async function () {
                const id = this.getAttribute('data-edit');
                try {
                    const response = await Api.get('/api/records?page=1&per_page=100');
                    const record = (response.data.items || []).find(function (item) {
                        return String(item.id) === String(id);
                    });
                    if (!record) {
                        UI.toast('Registro não encontrado. Atualize a página.', 'danger');
                        return;
                    }
                    cache[id] = record;
                    $('#edit-record-id').val(record.id);
                    $('#edit-record-start').val(record.inicio_local);
                    $('#edit-record-end').val(record.fim_local);
                    $('#edit-record-quality').val(record.qualidade ? String(record.qualidade) : '');
                    $('#edit-record-note').val(record.observacao || '');
                    UI.clearErrors(document.getElementById('edit-record-form'));
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('edit-record-modal')).show();
                } catch (error) {
                    UI.toast(error.message || 'Não foi possível abrir o registro.', 'danger');
                }
            });

            $('#edit-record-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const id = $('#edit-record-id').val();
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);

                if (form.fim_em.value <= form.inicio_em.value) {
                    UI.feedback(form, 'O horário final deve ser posterior ao inicial.', 'danger');
                    return;
                }

                button.disabled = true;
                try {
                    await Api.put('/api/records/' + encodeURIComponent(id), {
                        inicio_em: form.inicio_em.value,
                        fim_em: form.fim_em.value,
                        qualidade: form.qualidade.value === '' ? null : Number(form.qualidade.value),
                        observacao: form.observacao.value.trim() === '' ? null : form.observacao.value.trim()
                    });
                    UI.toast('Registro atualizado.', 'success');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('edit-record-modal')).hide();
                    await load(user);
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                }
            });

            $('#records-list').on('click', '[data-delete]', async function () {
                const id = this.getAttribute('data-delete');
                if (!window.confirm('Excluir este registro?')) {
                    return;
                }
                this.disabled = true;
                try {
                    await Api.del('/api/records/' + encodeURIComponent(id));
                    UI.toast('Registro removido.', 'success');
                    await load(user);
                } catch (error) {
                    UI.toast(error.message || 'Não foi possível excluir.', 'danger');
                    this.disabled = false;
                }
            });
        });
    });
})();
