import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Configuration CSRF pour Axios
const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
if (csrfTokenMeta) {
    const token = csrfTokenMeta.getAttribute('content');
    if (token) {
        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
    }
}

// Intercepteur : redirection vers login si session expirée (419/401)
window.axios.interceptors.response.use(
    response => response,
    error => {
        if (error.response && (error.response.status === 419 || error.response.status === 401)) {
            window.location.href = '/login';
        }
        return Promise.reject(error);
    }
);

// Intercepteur fetch pour sessions expirées (fallback natif)
(function() {
    if (!window.fetch) {
        return;
    }

    const _fetch = window.fetch.bind(window);

    window.fetch = function(resource, init = {}) {
        const options = { ...init };

        // Injecter le token CSRF automatiquement sur les requêtes non-GET
        const method = (options.method || 'GET').toUpperCase();
        if (method !== 'GET' && method !== 'HEAD') {
            const tokenElement = document.querySelector('meta[name="csrf-token"]');
            const token = tokenElement ? tokenElement.getAttribute('content') : null;
            if (token) {
                options.headers = options.headers || {};
                if (options.headers instanceof Headers) {
                    if (!options.headers.has('X-CSRF-TOKEN')) {
                        options.headers.set('X-CSRF-TOKEN', token);
                    }
                } else {
                    options.headers['X-CSRF-TOKEN'] = options.headers['X-CSRF-TOKEN'] || token;
                }
            }
        }

        return _fetch(resource, options).then(response => {
            if (response.status === 419 || response.status === 401) {
                window.location.href = '/login';
            }
            return response;
        });
    };
})();
