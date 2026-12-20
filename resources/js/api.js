import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    withCredentials: true,
    withXSRFToken: true,
    headers: { Accept: 'application/json' },
});

let csrfReady = null;

export function resetCsrf() {
    csrfReady = null;
}

function ensureCsrf() {
    if (!csrfReady) {
        csrfReady = axios.get('/sanctum/csrf-cookie', { withCredentials: true }).catch((err) => {
            csrfReady = null;
            throw err;
        });
    }
    return csrfReady;
}

api.interceptors.request.use(async (config) => {
    if (config.method && config.method.toLowerCase() !== 'get') {
        await ensureCsrf();
    }
    return config;
});

api.interceptors.response.use(
    (res) => res,
    async (error) => {
        const cfg = error.config;
        if (error.response?.status === 419 && cfg && !cfg._csrfRetried) {
            cfg._csrfRetried = true;
            resetCsrf();
            await ensureCsrf();
            return api(cfg);
        }
        return Promise.reject(error);
    },
);

export function errMsg(e) {
    const d = e.response?.data;
    if (d?.errors) return Object.values(d.errors).flat().join(' ');
    return d?.message || 'Terjadi kesalahan. Coba lagi.';
}

export default api;
