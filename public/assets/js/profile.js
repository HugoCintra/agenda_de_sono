(function () {
    'use strict';

    function renderInfo(user) {
        const rows = [
            ['Nome', user.nome],
            ['E-mail', user.email],
            ['Perfil', user.perfil === 'admin' ? 'Administrador' : 'Usuário'],
            ['Fuso horário', user.fuso_horario]
        ];
        const html = rows.map(function (row) {
            return '<dt class="col-sm-4">' + UI.escape(row[0]) + '</dt>'
                + '<dd class="col-sm-8">' + UI.escape(row[1]) + '</dd>';
        }).join('');
        $('#profile-info').html(html);
    }

    function formatSize(bytes) {
        const size = Number(bytes) || 0;
        if (size < 1024) {
            return size + ' B';
        }
        if (size < 1048576) {
            return (size / 1024).toFixed(1).replace('.', ',') + ' KB';
        }
        return (size / 1048576).toFixed(1).replace('.', ',') + ' MB';
    }

    async function loadUploads() {
        try {
            const response = await Api.get('/api/uploads');
            const items = response.data.items || [];
            if (items.length === 0) {
                $('#uploads-list').html('<p class="muted mb-0">Nenhum arquivo enviado.</p>');
                return;
            }
            const html = '<ul class="list-group list-group-flush">' + items.map(function (item) {
                return '<li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0">'
                    + '<div class="text-truncate" style="max-width: 70%">'
                    + '<strong>' + UI.escape(item.nome_original) + '</strong>'
                    + '<div class="muted small">' + UI.escape(formatSize(item.tamanho)) + '</div></div>'
                    + '<div class="d-flex gap-2">'
                    + '<a class="btn btn-sm btn-outline-secondary" href="' + UI.escape(item.download_url) + '">Baixar</a>'
                    + '<button class="btn btn-sm btn-danger-soft" type="button" data-delete-upload="' + UI.escape(item.id) + '">Excluir</button>'
                    + '</div></li>';
            }).join('') + '</ul>';
            $('#uploads-list').html(html);
        } catch (error) {
            $('#uploads-list').html('<p class="text-danger mb-0">' + UI.escape(error.message) + '</p>');
        }
    }

    $(function () {
        UI.ready(async function (user) {
            renderInfo(user);
            await loadUploads();

            if (user.perfil === 'admin') {
                $('#delete-account-form').addClass('d-none');
            }

            $('#export-data').on('click', async function () {
                const button = this;
                button.disabled = true;
                try {
                    const response = await Api.get('/api/auth/export');
                    const blob = new Blob([JSON.stringify(response.data, null, 2)], { type: 'application/json' });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'agenda-de-sono-dados.json';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    URL.revokeObjectURL(url);
                    UI.toast('Exportação gerada.', 'success');
                } catch (error) {
                    UI.toast(error.message || 'Não foi possível exportar os dados.', 'danger');
                } finally {
                    button.disabled = false;
                }
            });

            $('#delete-account-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);

                if (!document.getElementById('delete-account-confirm').checked) {
                    UI.feedback(form, 'Marque a confirmação de exclusão.', 'danger');
                    return;
                }
                if (!window.confirm('Excluir sua conta e todos os dados? Esta ação é irreversível.')) {
                    return;
                }

                button.disabled = true;
                try {
                    await Api.del('/api/auth/account', { password: form.password.value });
                    UI.toast('Conta excluída.', 'success');
                    window.setTimeout(function () {
                        window.location.assign('/login');
                    }, 900);
                } catch (error) {
                    UI.showError(error, form);
                    button.disabled = false;
                }
            });

            $('#password-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                UI.clearErrors(form);
                button.disabled = true;
                try {
                    const response = await Api.put('/api/auth/password', {
                        senha_atual: form.senha_atual.value,
                        nova_senha: form.nova_senha.value
                    });
                    Api.setCsrf(response.data.csrf_token);
                    UI.toast('Senha alterada com sucesso.', 'success');
                    form.reset();
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                }
            });

            $('#upload-form').on('submit', async function (event) {
                event.preventDefault();
                const form = this;
                const button = form.querySelector('button[type="submit"]');
                const input = document.getElementById('upload-file');
                UI.clearErrors(form);

                if (!input.files || input.files.length === 0) {
                    UI.feedback(form, 'Selecione um arquivo.', 'danger');
                    return;
                }

                const data = new FormData();
                data.append('file', input.files[0]);

                button.disabled = true;
                button.textContent = 'Enviando…';
                try {
                    await Api.upload('/api/uploads', data);
                    UI.toast('Arquivo enviado.', 'success');
                    form.reset();
                    await loadUploads();
                } catch (error) {
                    UI.showError(error, form);
                } finally {
                    button.disabled = false;
                    button.textContent = 'Enviar arquivo';
                }
            });

            $('#uploads-list').on('click', '[data-delete-upload]', async function () {
                const id = this.getAttribute('data-delete-upload');
                if (!window.confirm('Excluir este arquivo?')) {
                    return;
                }
                this.disabled = true;
                try {
                    await Api.del('/api/uploads/' + encodeURIComponent(id));
                    UI.toast('Arquivo removido.', 'success');
                    await loadUploads();
                } catch (error) {
                    UI.toast(error.message || 'Não foi possível excluir.', 'danger');
                    this.disabled = false;
                }
            });
        });
    });
})();
