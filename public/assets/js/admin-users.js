(function () {
    'use strict';

    const state = {
        page: 1,
        q: ''
    };

    function renderRows(items) {
        if (!items || items.length === 0) {
            $('#users-table').html('<tr><td colspan="5" class="empty-state">Nenhum usuário encontrado.</td></tr>');
            return;
        }

        const html = items.map(function (item) {
            const created = String(item.criado_em || '').slice(0, 10);
            const isAdmin = item.perfil === 'admin';
            return '<tr>'
                + '<td>' + UI.escape(item.nome) + '</td>'
                + '<td>' + UI.escape(item.email) + '</td>'
                + '<td><span class="badge ' + (isAdmin ? 'badge-soft-warning' : 'badge-soft') + '">'
                + (isAdmin ? 'Administrador' : 'Usuário') + '</span></td>'
                + '<td>' + UI.escape(created.split('-').reverse().join('/')) + '</td>'
                + '<td class="text-end">'
                + (isAdmin
                    ? '<span class="muted small">—</span>'
                    : '<button class="btn btn-sm btn-danger-soft" type="button" data-delete-user="' + UI.escape(item.id) + '">Excluir</button>')
                + '</td></tr>';
        }).join('');

        $('#users-table').html(html);
    }

    function renderPagination(meta) {
        const nav = document.getElementById('pagination');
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

    async function load() {
        try {
            const query = '?page=' + state.page + (state.q ? '&q=' + encodeURIComponent(state.q) : '');
            const response = await Api.get('/api/admin/users' + query);
            const data = response.data;
            renderRows(data.items);
            renderPagination(data.meta);
            $('#users-total').text(
                data.meta.total + (data.meta.total === 1 ? ' usuário encontrado' : ' usuários encontrados')
                + (data.meta.q ? ' para "' + data.meta.q + '"' : '')
            );
        } catch (error) {
            UI.toast(error.message || 'Não foi possível carregar os usuários.', 'danger');
        }
    }

    $(function () {
        UI.ready(async function (user) {
            if (!UI.guardAdmin(user)) {
                return;
            }

            await load();

            $('#search-form').on('submit', async function (event) {
                event.preventDefault();
                state.q = this.q.value.trim();
                state.page = 1;
                await load();
            });

            $('#pagination').on('click', '[data-page]', async function () {
                state.page = Number(this.getAttribute('data-page')) || 1;
                await load();
            });

            $('#users-table').on('click', '[data-delete-user]', async function () {
                const id = this.getAttribute('data-delete-user');
                if (!window.confirm('Excluir esta conta? Todos os dados de sono serão removidos.')) {
                    return;
                }
                this.disabled = true;
                try {
                    await Api.del('/api/admin/users/' + encodeURIComponent(id));
                    UI.toast('Conta excluída.', 'success');
                    await load();
                } catch (error) {
                    UI.toast(error.message || 'Não foi possível excluir.', 'danger');
                    this.disabled = false;
                }
            });
        });
    });
})();
