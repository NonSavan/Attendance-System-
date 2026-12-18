import { reactive } from 'vue';

export const toasts = reactive([]);
let toastId = 0;

export function toast(message, type = 'info', ms = 4000) {
    const id = ++toastId;
    toasts.push({ id, message, type });
    if (ms > 0) {
        setTimeout(() => dismissToast(id), ms);
    }
    return id;
}

export function dismissToast(id) {
    const idx = toasts.findIndex((t) => t.id === id);
    if (idx !== -1) toasts.splice(idx, 1);
}

export function formatDate(value) {
    if (!value) return '';
    const s = String(value);
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return s;
    const d = new Date(m[1] + '-' + m[2] + '-' + m[3] + 'T00:00:00');
    return d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

export function todayStr() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, '0');
    return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
}

export function pct(value) {
    const n = Number(value) || 0;
    return (Math.round(n * 10) / 10) + '%';
}

export function rateClass(rate) {
    const r = Number(rate) || 0;
    if (r >= 85) return 'good';
    if (r >= 60) return 'warn';
    return 'bad';
}

export function statusClass(status) {
    const key = String(status || '').toLowerCase();
    return ['present', 'absent', 'late', 'excused', 'pending', 'approved', 'rejected', 'expired'].includes(key) ? key : 'muted';
}

export function formatWhen(value) {
    if (!value) return '';
    const d = new Date(value);
    if (isNaN(d.getTime())) return String(value);
    return d.toLocaleString();
}

export function downloadCSV(filename, headers, rows) {
    const escapeCell = (v) => {
        const s = v === null || v === undefined ? '' : String(v);
        return /[",\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
    };
    const lines = [headers.map(escapeCell).join(',')];
    rows.forEach((row) => lines.push(row.map(escapeCell).join(',')));
    const blob = new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
}

export function handleError(err) {
    if (!err) return;
    if (err.code === 'UNAUTHORIZED' || err.code === 'SESSION_EXPIRED') return;
    toast(err.message || 'Something went wrong.', 'error');
}
