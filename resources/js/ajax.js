/**
 * Helper AJAX leger base sur axios (deja configure dans bootstrap.js).
 *
 * Toutes les reponses du backend AjaxController suivent la forme :
 *   { ok: bool, message: string|null, data: any, errors: object|null }
 *
 * Usage rapide :
 *   import { Ajax } from './ajax';
 *   const res = await Ajax.get('/ajax/users/search', { q: 'jean' });
 *   if (res.ok) console.log(res.data);
 */

// Recupere automatiquement le token CSRF depuis la balise <meta name="csrf-token">
const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

if (window.axios) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
    window.axios.defaults.headers.common['Accept'] = 'application/json';
}

async function request(method, url, payload = null, options = {}) {
    try {
        const config = {
            method,
            url,
            ...options,
        };

        if (method === 'GET' || method === 'DELETE') {
            config.params = payload ?? {};
        } else {
            config.data = payload ?? {};
        }

        const { data } = await window.axios.request(config);
        return data; // { ok, message, data, errors }
    } catch (error) {
        // Erreur de validation Laravel (422)
        if (error.response && error.response.status === 422) {
            return error.response.data;
        }

        // Autre erreur reseau / serveur
        return {
            ok: false,
            message:
                error.response?.data?.message ??
                error.message ??
                'Erreur reseau inconnue.',
            data: null,
            errors: null,
        };
    }
}

export const Ajax = {
    get:    (url, params = {})  => request('GET',    url, params),
    post:   (url, data   = {})  => request('POST',   url, data),
    put:    (url, data   = {})  => request('PUT',    url, data),
    delete: (url, params = {})  => request('DELETE', url, params),
};

/* ---------------------------------------------------------------------
 | Helpers session
 | --------------------------------------------------------------------- */
export const Session = {
    get:    (key = '')          => Ajax.get('/ajax/session', key ? { key } : {}),
    set:    (key, value)        => Ajax.post('/ajax/session', { key, value }),
    forget: (key)               => Ajax.delete('/ajax/session', { key }),
};

/* ---------------------------------------------------------------------
 | Select dependant declaratif :
 |   <select data-depends-on="#user_id"
 |           data-source-url="/ajax/bases/by-user"
 |           data-source-param="user_id"
 |           data-placeholder="-- choisir --">
 |   </select>
 | --------------------------------------------------------------------- */
export function initDependentSelects(root = document) {
    root.querySelectorAll('select[data-depends-on]').forEach((child) => {
        const parent = document.querySelector(child.dataset.dependsOn);
        if (!parent) return;

        const url   = child.dataset.sourceUrl;
        const param = child.dataset.sourceParam || 'id';
        const placeholder = child.dataset.placeholder || '-- choisir --';

        const reload = async () => {
            child.innerHTML = `<option value="">Chargement...</option>`;
            child.disabled = true;

            const res = await Ajax.get(url, { [param]: parent.value });
            child.innerHTML = `<option value="">${placeholder}</option>`;

            if (res.ok && Array.isArray(res.data)) {
                res.data.forEach((item) => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name ?? item.label ?? item.id;
                    child.appendChild(opt);
                });
            }
            child.disabled = false;
        };

        parent.addEventListener('change', reload);
        if (parent.value) reload();
    });
}

// Expose globalement pour utilisation directe dans des scripts inline
window.Ajax = Ajax;
window.Session = Session;
window.initDependentSelects = initDependentSelects;

document.addEventListener('DOMContentLoaded', () => initDependentSelects());
