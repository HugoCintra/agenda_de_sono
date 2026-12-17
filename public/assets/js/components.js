(function () {
    'use strict';

    const WEEKDAYS = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
    const QUALITY_LABELS = {
        1: 'Muito ruim',
        2: 'Ruim',
        3: 'Regular',
        4: 'Boa',
        5: 'Muito boa'
    };

    function escape(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toast(message, type) {
        const container = document.getElementById('toast-container');
        if (!container) {
            return;
        }
        const tone = type || 'success';
        const element = document.createElement('div');
        element.className = 'toast align-items-center border-0';
        element.setAttribute('role', 'alert');
        element.setAttribute('aria-live', 'assertive');
        element.setAttribute('aria-atomic', 'true');
        element.innerHTML = '<div class="d-flex">'
            + '<div class="toast-body text-bg-' + tone + ' rounded">' + escape(message) + '</div>'
            + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fechar"></button>'
            + '</div>';
        container.appendChild(element);
        const instance = new bootstrap.Toast(element, { delay: 4500 });
        element.addEventListener('hidden.bs.toast', function () { element.remove(); });
        instance.show();
    }

    function formatDateTime(iso, timeZone) {
        if (!iso) {
            return '—';
        }
        try {
            const options = { dateStyle: 'short', timeStyle: 'short' };
            if (timeZone) {
                options.timeZone = timeZone;
            }
            return new Intl.DateTimeFormat('pt-BR', options).format(new Date(iso));
        } catch (error) {
            return String(iso);
        }
    }

    function formatDate(iso, timeZone) {
        if (!iso) {
            return '—';
        }
        try {
            const options = { dateStyle: 'short' };
            if (timeZone) {
                options.timeZone = timeZone;
            }
            return new Intl.DateTimeFormat('pt-BR', options).format(new Date(iso));
        } catch (error) {
            return String(iso);
        }
    }

    function formatDuration(minutes) {
        const total = Math.max(0, Number(minutes) || 0);
        const hours = Math.floor(total / 60);
        const mins = total % 60;
        if (hours <= 0) {
            return mins + ' min';
        }
        return hours + ' h ' + mins + ' min';
    }

    function formatHours(minutes) {
        const total = Number(minutes) || 0;
        return (total / 60).toFixed(1).replace('.', ',') + ' h';
    }

    function renderNav(user) {
        const host = document.getElementById('app-nav');
        if (!host) {
            return;
        }
        const page = document.body.dataset.page || '';
        const items = [
            ['dashboard', '/dashboard', 'Dashboard'],
            ['agenda', '/agenda', 'Agenda'],
            ['record', '/record', 'Registrar sono'],
            ['history', '/history', 'Histórico'],
            ['profile', '/profile', 'Perfil']
        ];
        let links = items.map(function (item) {
            const active = page === item[0] ? ' active' : '';
            return '<li class="nav-item"><a class="nav-link' + active + '" href="' + item[1] + '">' + item[2] + '</a></li>';
        }).join('');

        if (user && user.perfil === 'admin') {
            const active = page === 'admin' || page === 'admin-users' ? ' active' : '';
            links += '<li class="nav-item"><a class="nav-link' + active + '" href="/admin">Administração</a></li>';
        }

        host.innerHTML = '<nav class="navbar navbar-expand-lg navbar-agenda">'
            + '<div class="container">'
            + '<a class="navbar-brand" href="/dashboard">Agenda de Sono</a>'
            + '<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav-main" aria-controls="nav-main" aria-expanded="false" aria-label="Abrir menu"><span class="navbar-toggler-icon"></span></button>'
            + '<div class="collapse navbar-collapse" id="nav-main">'
            + '<ul class="navbar-nav me-auto mb-2 mb-lg-0">' + links + '</ul>'
            + '<span class="navbar-text small me-3">' + escape(user ? user.nome : '') + '</span>'
            + '<button type="button" class="btn btn-outline-secondary btn-sm" data-logout>Sair</button>'
            + '</div></div></nav>';
    }

    async function ready(callback) {
        try {
            const response = await Api.get('/api/auth/me', { skipAuthRedirect: true });
            const user = response.data.user;
            window.currentUser = user;
            renderNav(user);
            if (typeof callback === 'function') {
                await callback(user);
            }
        } catch (error) {
            if (error.status === 401) {
                window.location.assign('/login');
                return;
            }
            toast(error.message || 'Não foi possível carregar a sessão.', 'danger');
        }
    }

    async function redirectIfAuthenticated() {
        try {
            const response = await Api.get('/api/auth/me', { skipAuthRedirect: true });
            if (response.data && response.data.user) {
                window.location.assign('/dashboard');
            }
        } catch (error) {
            // Não autenticado: permanece na tela de login/cadastro.
        }
    }

    function guardAdmin(user) {
        if (!user || user.perfil !== 'admin') {
            window.location.assign('/dashboard');
            return false;
        }
        return true;
    }

    document.addEventListener('click', async function (event) {
        const logout = event.target.closest('[data-logout]');
        if (!logout) {
            return;
        }
        event.preventDefault();
        logout.disabled = true;
        try {
            await Api.post('/api/auth/logout', {});
        } catch (error) {
            // Mesmo com falha, encerra a navegação local.
        }
        window.location.assign('/login');
    });

    window.Components = {
        WEEKDAYS,
        QUALITY_LABELS,
        escape,
        toast,
        formatDateTime,
        formatDate,
        formatDuration,
        formatHours,
        renderNav,
        ready,
        redirectIfAuthenticated,
        guardAdmin
    };
})();
