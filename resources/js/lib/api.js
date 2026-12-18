import axios from 'axios';

function readCookie(name) {
    if (typeof document === 'undefined') return null;
    const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : null;
}

const http = axios.create({
    baseURL: '/api',
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    },
    withCredentials: true,
});

http.interceptors.request.use((config) => {
    const token = readCookie('XSRF-TOKEN');
    if (token) {
        config.headers['X-XSRF-TOKEN'] = token;
    }
    return config;
});

http.interceptors.response.use(
    (response) => response,
    (error) => {
        const response = error.response;
        const status = response ? response.status : 0;
        const payload = response && response.data ? response.data : {};
        const err = new Error(payload.message || (status === 0 ? 'Cannot reach the server. Please try again.' : 'Request failed.'));
        err.status = status;
        err.code = payload.code || (status === 401 ? 'UNAUTHORIZED' : status === 403 ? 'FORBIDDEN' : status === 429 ? 'RATE_LIMITED' : 'ERROR');
        err.errors = payload.errors || null;

        // First validation error message is more helpful than the generic one.
        if (err.errors) {
            const first = Object.values(err.errors)[0];
            if (Array.isArray(first) && first.length) err.message = first[0];
        }

        if (status === 401 && typeof window !== 'undefined' && !window.location.pathname.startsWith('/login')) {
            window.location.href = '/login';
        }
        if (status === 419) {
            err.message = 'Your session has expired. Please refresh the page and try again.';
        }

        return Promise.reject(err);
    }
);

export const api = {
    get(url, params) {
        return http.get(url, { params }).then((r) => r.data);
    },
    post(url, data) {
        return http.post(url, data || {}).then((r) => r.data);
    },
    put(url, data) {
        return http.put(url, data || {}).then((r) => r.data);
    },
    patch(url, data) {
        return http.patch(url, data || {}).then((r) => r.data);
    },
    delete(url) {
        return http.delete(url).then((r) => r.data);
    },
};

export default http;
