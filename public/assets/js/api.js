(function () {
    'use strict';

    class ApiError extends Error {
        constructor(message, status, errors) {
            super(message);
            this.name = 'ApiError';
            this.status = status || 0;
            this.errors = errors || {};
        }
    }

    let csrfToken = null;

    function setCsrf(token) {
        if (typeof token === 'string' && token.length > 0) {
            csrfToken = token;
        }
    }

    async function csrf() {
        if (csrfToken) {
            return csrfToken;
        }
        const response = await request('GET', '/api/auth/csrf');
        csrfToken = response.data.csrf_token;
        return csrfToken;
    }

    async function request(method, path, body, options) {
        options = options || {};
        const isWrite = !['GET', 'HEAD'].includes(method);

        for (let attempt = 0; attempt < 2; attempt += 1) {
            const headers = {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            };

            if (isWrite) {
                headers['X-CSRF-Token'] = await csrf();
            }

            let payload;
            if (body instanceof FormData) {
                payload = body;
            } else if (body !== undefined && body !== null) {
                headers['Content-Type'] = 'application/json';
                payload = JSON.stringify(body);
            }

            let response;
            try {
                response = await fetch(path, {
                    method,
                    headers,
                    credentials: 'same-origin',
                    body: payload
                });
            } catch (networkError) {
                throw new ApiError('Falha de conexão. Verifique sua internet e tente novamente.', 0);
            }

            const text = await response.text();
            let data = null;
            if (text) {
                try {
                    data = JSON.parse(text);
                } catch (parseError) {
                    throw new ApiError('Resposta inesperada do servidor.', response.status);
                }
            }

            if (response.status === 419 && attempt === 0) {
                csrfToken = null;
                continue;
            }

            if (!response.ok || !data || data.success === false) {
                if (response.status === 401 && !options.skipAuthRedirect) {
                    window.location.assign('/login');
                }
                throw new ApiError(
                    (data && data.message) || 'Não foi possível concluir a operação.',
                    response.status,
                    (data && data.errors) || {}
                );
            }

            if (data.data && data.data.csrf_token) {
                setCsrf(data.data.csrf_token);
            }

            return data;
        }

        throw new ApiError('Não foi possível concluir a operação.', 0);
    }

    window.Api = {
        ApiError,
        csrf,
        setCsrf,
        get: function (path, options) { return request('GET', path, null, options); },
        post: function (path, body, options) { return request('POST', path, body, options); },
        put: function (path, body, options) { return request('PUT', path, body, options); },
        del: function (path, body, options) { return request('DELETE', path, body, options); },
        upload: function (path, formData, options) { return request('POST', path, formData, options); }
    };
})();
