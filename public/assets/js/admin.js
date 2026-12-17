(function () {
    'use strict';

    let recommendations = [];

    function renderStats(stats) {
        const average = stats.media_horas === null || stats.media_horas === undefined
            ? '—'
            : (Number(stats.media_horas).toFixed(1).replace('.', ',') + ' h');

        $('#stats').html(
            '<div class="col-sm-4"><div class="card card-agenda h-100"><div class="card-body">'
            + '<div class="stat-value">' + UI.escape(stats.usuarios) + '</div>'
            + '<div class="stat-label">Usuários cadastrados</div></div></div></div>'
            + '<div class="col-sm-4"><div class="card card-agenda h-100"><div class="card-body">'
            + '<div class="stat-value">' + UI.escape(stats.registros) + '</div>'
            + '<div class="stat-label">Registros de sono</div></div></div></div>'
            + '<div class="col-sm-4"><div class="card card-agenda h-100"><div class="card-body">'
            + '<div class="stat-value">' + UI.escape(average) + '</div>'
            + '<div class="stat-label">Duração média</div></div></div></div>'
        );
    }

    function renderList() {
        if (recommendations.length === 0) {
            $('#recommendations-list').html('<p class="muted mb-0">Nenhuma recomendação cadastrada.</p>');
            return;
        }

        const html = recommendations.map(function (item) {
            return '<article class="recommendation">'
                + '<div class="d-flex flex-wrap justify-content-between gap-2">'
                + '<h3 class="h6 mb-1">' + UI.escape(item.titulo) + '</h3>'
                + '<div class="d-flex gap-2">'
                + '<button class="btn btn-sm btn-outline-secondary" type="button" data-edit="' + UI.escape(item.id) + '">Editar</button>'
                + '<button class="btn btn-sm btn-danger-soft" type="button" data-delete="' + UI.escape(item.id) + '">Excluir</button>'
                + '</div></div>'
                + '<p class="mb-0 text-secondary" style="white-space:pre-line">' + UI.escape(item.conteudo) + '</p>'
                + '</article>';
        }).join('');
        $('#recommendations-list').html(html);
    }

    function resetForm() {
        const form = document.getElementById('recommendation-form');
        form.reset();
        document.getElementById('recommendation-id').value = '';
        document.getElementById('recommendation-form-title').textContent = 'Nova recomendação';
        document.getElementById('recommendation-submit').textContent = 'Cadastrar recomendação';
        document.getElementById('recommendation-cancel').classList.add('d-none');
        UI.clearErrors(form);
    }

    async function load() {
        try {
            const [stats, list] = await Promise.all([
                Api.get('/api/admin/stats'),
                Api.get('/api/admin/recommendations')
            ]);
            renderStats(stats.data);
            recommendations = list.data.items || [];
            renderList();
        } catch (error) {
            UI.toast(error.message || 'Não foi possível carregar o painel.', 'danger');
        }
    }

    $(function () {
        UI.ready(async function (user) {
            if (!UI.guardAdmin(user)) {
                return;
            }

            await load();

            $('#recommendation-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const id = document.getElementById('recommendation-id').value;
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);
                button.disabled = true;

                const payload = {
                    titulo: form.titulo.value,
                    conteudo: form.conteudo.value
                };

                try {
                    if (id) {
                        await Api.put('/api/admin/recommendations/' + encodeURIComponent(id), payload);
                        UI.toast('Recomendação atualizada.', 'success');
                    } else {
                        await Api.post('/api/admin/recommendations', payload);
                        UI.toast('Recomendação cadastrada.', 'success');
                    }
                    resetForm();
                    await load();
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                }
            });

            $('#recommendations-list').on('click', '[data-edit]', function () {
                const id = this.getAttribute('data-edit');
                const item = recommendations.find(function (rec) {
                    return String(rec.id) === String(id);
                });
                if (!item) {
                    return;
                }
                document.getElementById('recommendation-id').value = item.id;
                document.getElementById('recommendation-title').value = item.titulo;
                document.getElementById('recommendation-body').value = item.conteudo;
                document.getElementById('recommendation-form-title').textContent = 'Editar recomendação';
                document.getElementById('recommendation-submit').textContent = 'Salvar alterações';
                document.getElementById('recommendation-cancel').classList.remove('d-none');
                document.getElementById('recommendation-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
            });

            $('#recommendation-cancel').on('click', resetForm);

            $('#recommendations-list').on('click', '[data-delete]', async function () {
                const id = this.getAttribute('data-delete');
                if (!window.confirm('Excluir esta recomendação?')) {
                    return;
                }
                this.disabled = true;
                try {
                    await Api.del('/api/admin/recommendations/' + encodeURIComponent(id));
                    UI.toast('Recomendação excluída.', 'success');
                    await load();
                } catch (error) {
                    UI.toast(error.message || 'Não foi possível excluir.', 'danger');
                    this.disabled = false;
                }
            });
        });
    });
})();
