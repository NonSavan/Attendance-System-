<template>
    <AppLayout title="History &amp; Reports">
        <div class="page-head">
            <div>
                <h2>History &amp; Reports</h2>
                <p class="muted">Review attendance, export reports and correct records.</p>
            </div>
        </div>

        <section class="card filter-card">
            <div class="filter-grid">
                <label class="field">
                    <span>Class</span>
                    <select v-model="filters.class_id">
                        <option value="">All classes</option>
                        <option v-for="o in classOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                    </select>
                </label>
                <label class="field">
                    <span>Subject</span>
                    <select v-model="filters.subject_id">
                        <option value="">All subjects</option>
                        <option v-for="o in subjectOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                    </select>
                </label>
                <label class="field"><span>From</span><input v-model="filters.from" type="date" /></label>
                <label class="field"><span>To</span><input v-model="filters.to" type="date" /></label>
                <div class="field field-actions" style="grid-column: 1 / -1">
                    <button class="btn btn-primary" type="button" @click="applyFilters">Apply</button>
                    <button class="btn btn-ghost" type="button" @click="resetFilters">Reset</button>
                    <button class="btn btn-ghost" type="button" title="Fetch the latest data from the server" @click="refresh">Refresh</button>
                    <button class="btn btn-ghost" type="button" :disabled="exporting" @click="exportCsv">
                        {{ exporting ? 'Exporting…' : 'Export CSV' }}
                    </button>
                    <button class="btn btn-primary" type="button" title="Open a printable report; choose Save as PDF" :disabled="preparingPdf" @click="downloadPdf">
                        {{ preparingPdf ? 'Preparing…' : 'Download PDF' }}
                    </button>
                </div>
            </div>
        </section>

        <!-- Attendance summary -->
        <section class="card">
            <div class="card-head">
                <h3>Attendance summary</h3>
                <span v-if="reportLoading" class="muted small">Loading…</span>
            </div>
            <div class="summary-grid">
                <div class="summary-tile tile-muted"><span class="summary-value">{{ overall.total }}</span><span class="summary-label">Records</span></div>
                <div class="summary-tile tile-present"><span class="summary-value">{{ overall.present }}</span><span class="summary-label">Present</span></div>
                <div class="summary-tile tile-absent"><span class="summary-value">{{ overall.absent }}</span><span class="summary-label">Absent</span></div>
                <div class="summary-tile tile-late"><span class="summary-value">{{ overall.late }}</span><span class="summary-label">Late</span></div>
                <div class="summary-tile tile-excused"><span class="summary-value">{{ overall.excused }}</span><span class="summary-label">Excused</span></div>
                <div class="summary-tile tile-rate"><span class="summary-value">{{ pct(overall.rate) }}</span><span class="summary-label">Rate</span></div>
            </div>

            <template v-if="pagedReportRows.length">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Subject</th><th>Class</th><th>Generation</th><th>Records</th>
                                <th>Present</th><th>Absent</th><th>Late</th><th>Excused</th><th>Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(r, i) in pagedReportRows" :key="i">
                                <td>{{ r.subject_name }}</td>
                                <td>{{ r.class_name }}</td>
                                <td>{{ r.year_label || '—' }}</td>
                                <td>{{ r.total }}</td>
                                <td>{{ r.present }}</td>
                                <td>{{ r.absent }}</td>
                                <td>{{ r.late }}</td>
                                <td>{{ r.excused }}</td>
                                <td><span class="rate" :class="rateClass(r.rate)">{{ pct(r.rate) }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="reportRows.length > PAGE_SIZE" class="pager">
                    <span class="muted small">
                        Showing {{ reportFrom }}–{{ reportTo }} of {{ reportRows.length }} · Page {{ reportPage }} of {{ reportTotalPages }}
                    </span>
                    <div class="pager-btns">
                        <button class="page-btn" type="button" title="Previous page" aria-label="Previous page" :disabled="reportPage <= 1" @click="reportPage--">&lt;</button>
                        <button class="page-btn" type="button" title="Next page" aria-label="Next page" :disabled="reportPage >= reportTotalPages" @click="reportPage++">&gt;</button>
                    </div>
                </div>
            </template>
            <div v-else-if="reportLoading" class="loading"><span class="spinner"></span><span>Loading summary…</span></div>
            <div v-else class="empty-state"><p>No attendance data for these filters.</p></div>
        </section>

        <!-- Attendance records -->
        <section class="card">
            <div class="card-head">
                <h3>Attendance records <span class="muted small">({{ recordsTotal }})</span></h3>
                <span v-if="recordsLoading" class="muted small">Loading…</span>
            </div>

            <template v-if="records.length">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th><th>Student</th><th>Subject</th><th>Class</th>
                                <th>Session</th><th>Status</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="r in records" :key="r.attendance_id">
                                <td>{{ formatDate(r.attendance_date) }}</td>
                                <td>
                                    <span class="strong" :class="{ 'khmer-name': r.student_name_kh }">{{ r.student_name_kh || r.student_name }}</span><br />
                                    <span class="muted small">{{ r.student_code }}<template v-if="r.student_name_kh"> · {{ r.student_name }}</template></span>
                                </td>
                                <td>{{ r.subject_name }}</td>
                                <td>{{ r.class_name }}</td>
                                <td>{{ r.session }}</td>
                                <td>
                                    <span class="badge" :class="'badge-' + statusClass(r.status)">{{ r.status }}</span>
                                    <template v-if="Number(r.late_minutes) > 0">
                                        <br /><span class="muted small">{{ Number(r.late_minutes) }} min late</span>
                                    </template>
                                </td>
                                <td class="row-actions">
                                    <button class="btn btn-sm btn-ghost" type="button" @click="openEdit(r)">Edit</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <div v-else-if="recordsLoading" class="loading"><span class="spinner"></span><span>Loading records…</span></div>
            <div v-else class="empty-state">
                <p>No records found.</p>
                <small>Try adjusting the filters.</small>
            </div>

            <div class="pager">
                <span class="muted small">{{ pageInfo }}</span>
                <div class="pager-btns">
                    <button class="page-btn" type="button" title="Previous page" aria-label="Previous page" :disabled="recordsLoading || recordsPage <= 1" @click="loadRecords(recordsPage - 1)">&lt;</button>
                    <button class="page-btn" type="button" title="Next page" aria-label="Next page" :disabled="recordsLoading || recordsPage >= recordsTotalPages" @click="loadRecords(recordsPage + 1)">&gt;</button>
                </div>
            </div>
        </section>

        <Modal v-if="editOpen" title="Correct attendance" @close="editOpen = false">
            <p class="muted small">
                {{ editing?.student_name_kh || editing?.student_name }} · {{ editing?.subject_name }} · {{ formatDate(editing?.attendance_date) }}
            </p>
            <label class="field">
                <span>Status</span>
                <select v-model="editForm.status">
                    <option v-for="s in STATUSES" :key="s" :value="s">{{ s }}</option>
                </select>
            </label>
            <label class="field">
                <span>Notes</span>
                <input v-model="editForm.notes" type="text" />
            </label>
            <label class="field">
                <span>Reason for change</span>
                <input v-model="editForm.reason" type="text" placeholder="Required for the audit log" />
            </label>
            <div class="form-error" role="alert">{{ editError }}</div>
            <div class="modal-actions">
                <button class="btn btn-ghost" type="button" @click="editOpen = false">Cancel</button>
                <button class="btn btn-primary" type="button" :disabled="editSaving" @click="saveEdit">
                    {{ editSaving ? 'Saving…' : 'Save correction' }}
                </button>
            </div>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import Modal from '../Components/Modal.vue';
import { api } from '../lib/api.js';
import { downloadCSV, formatDate, handleError, pct, rateClass, statusClass, toast } from '../lib/ui.js';
import { printRecordsReport } from '../lib/report.js';

const STATUSES = ['Present', 'Absent', 'Late', 'Excused'];
const PAGE_SIZE = 22;
const ZERO_OVERALL = { total: 0, present: 0, absent: 0, late: 0, excused: 0, rate: 0 };

const assignments = ref([]);
const filters = reactive({ class_id: '', subject_id: '', from: '', to: '' });

function uniqueBy(items, idKey, labelFn) {
    const seen = new Set();
    const out = [];
    for (const it of items) {
        const id = it[idKey];
        if (id === null || id === undefined || id === '') continue;
        const key = String(id);
        if (seen.has(key)) continue;
        seen.add(key);
        out.push({ id: key, label: labelFn(it) });
    }
    return out.sort((a, b) => String(a.label).localeCompare(String(b.label)));
}

const classOptions = computed(() => uniqueBy(assignments.value, 'class_id', (a) => a.class_name || a.class_id));
const subjectOptions = computed(() =>
    uniqueBy(assignments.value, 'subject_id', (a) => (a.subject_code ? a.subject_code + ' · ' + a.subject_name : a.subject_name))
);

// ---- Report ---------------------------------------------------------------
const report = ref(null);
const reportLoading = ref(true);
const reportPage = ref(1);

const reportRows = computed(() => report.value?.rows || []);
const overall = computed(() => report.value?.overall || ZERO_OVERALL);
const reportTotalPages = computed(() => Math.max(1, Math.ceil(reportRows.value.length / PAGE_SIZE)));
const pagedReportRows = computed(() => {
    const start = (reportPage.value - 1) * PAGE_SIZE;
    return reportRows.value.slice(start, start + PAGE_SIZE);
});
const reportFrom = computed(() => (reportRows.value.length ? (reportPage.value - 1) * PAGE_SIZE + 1 : 0));
const reportTo = computed(() => Math.min(reportRows.value.length, reportPage.value * PAGE_SIZE));

watch(reportTotalPages, (max) => {
    if (reportPage.value > max) reportPage.value = max;
});

function filterParams() {
    const p = {};
    if (filters.class_id) p.class_id = filters.class_id;
    if (filters.subject_id) p.subject_id = filters.subject_id;
    if (filters.from) p.from = filters.from;
    if (filters.to) p.to = filters.to;
    return p;
}

async function loadReport() {
    reportLoading.value = true;
    reportPage.value = 1;
    try {
        report.value = await api.get('/attendance/report', filterParams());
    } catch (err) {
        report.value = null;
        handleError(err);
    } finally {
        reportLoading.value = false;
    }
}

// ---- Records --------------------------------------------------------------
const records = ref([]);
const recordsLoading = ref(false);
const recordsTotal = ref(0);
const recordsPage = ref(1);
const recordsPageSize = ref(PAGE_SIZE);
const recordsTotalPages = ref(1);

const pageInfo = computed(() => {
    if (!recordsTotal.value) {
        return `Page ${recordsPage.value} of ${recordsTotalPages.value} · 0 records`;
    }
    const from = (recordsPage.value - 1) * recordsPageSize.value + 1;
    const to = Math.min(recordsTotal.value, recordsPage.value * recordsPageSize.value);
    return `Showing ${from}–${to} of ${recordsTotal.value} · Page ${recordsPage.value} of ${recordsTotalPages.value}`;
});

async function loadRecords(page = 1) {
    if (page < 1) return;
    recordsLoading.value = true;
    try {
        const data = await api.get('/attendance/history', {
            ...filterParams(),
            page,
            page_size: PAGE_SIZE,
        });
        records.value = data.records || [];
        recordsTotal.value = Number(data.total) || 0;
        recordsPageSize.value = Number(data.page_size) || PAGE_SIZE;
        recordsTotalPages.value = Math.max(1, Number(data.total_pages) || 1);
        recordsPage.value = Math.min(Math.max(1, Number(data.page) || page), recordsTotalPages.value);
    } catch (err) {
        handleError(err);
    } finally {
        recordsLoading.value = false;
    }
}

function applyFilters() {
    loadReport();
    loadRecords(1);
}

function resetFilters() {
    filters.class_id = '';
    filters.subject_id = '';
    filters.from = '';
    filters.to = '';
    loadReport();
    loadRecords(1);
}

function refresh() {
    loadReport();
    loadRecords(recordsPage.value);
}

// ---- Corrections ----------------------------------------------------------
const editOpen = ref(false);
const editing = ref(null);
const editSaving = ref(false);
const editError = ref('');
const editForm = reactive({ status: 'Present', notes: '', reason: '' });

function openEdit(rec) {
    if (!rec) return;
    editing.value = rec;
    editForm.status = rec.status;
    editForm.notes = rec.notes || '';
    editForm.reason = '';
    editError.value = '';
    editOpen.value = true;
}

async function saveEdit() {
    if (editSaving.value || !editing.value) return;
    editSaving.value = true;
    editError.value = '';
    try {
        await api.post('/attendance/update', {
            attendance_id: editing.value.attendance_id,
            status: editForm.status,
            notes: editForm.notes,
            reason: editForm.reason,
        });
        editOpen.value = false;
        toast('Attendance corrected.', 'success');
        await Promise.all([loadReport(), loadRecords(recordsPage.value)]);
    } catch (err) {
        editError.value = err.message || 'Could not save the correction.';
        handleError(err);
    } finally {
        editSaving.value = false;
    }
}

// ---- Export / PDF ---------------------------------------------------------
const exporting = ref(false);
const preparingPdf = ref(false);

async function fetchAllRecords() {
    const data = await api.get('/attendance/history', { ...filterParams(), all: true });
    return Array.isArray(data.records) ? data.records : [];
}

async function exportCsv() {
    if (exporting.value) return;
    exporting.value = true;
    try {
        const all = await fetchAllRecords();
        if (!all.length) {
            toast('Nothing to export.', 'error');
            return;
        }
        downloadCSV(
            'attendance-report.csv',
            ['Date', 'Student Code', 'Student', 'Subject', 'Class', 'Session', 'Status', 'Late Minutes', 'Notes'],
            all.map((r) => [
                r.attendance_date,
                r.student_code,
                r.student_name,
                r.subject_name,
                r.class_name,
                r.session,
                r.status,
                Number(r.late_minutes) || 0,
                r.notes || '',
            ])
        );
        toast('Report exported.', 'success');
    } catch (err) {
        handleError(err);
    } finally {
        exporting.value = false;
    }
}

async function downloadPdf() {
    if (preparingPdf.value) return;
    preparingPdf.value = true;
    try {
        const all = await fetchAllRecords();
        if (!all.length) {
            toast('Nothing to export.', 'error');
            return;
        }
        const sample = assignments.value.find((a) => !filters.class_id || String(a.class_id) === String(filters.class_id));
        printRecordsReport({
            records: all,
            assignments: assignments.value,
            faculty: 'Computer Science',
            major: sample?.major_name || '—',
            yearLabel: sample?.year_label || '',
        });
    } catch (err) {
        handleError(err);
    } finally {
        preparingPdf.value = false;
    }
}

onMounted(async () => {
    loadReport();
    loadRecords(1);

    try {
        assignments.value = await api.get('/assignments');
    } catch {
        // Filters remain empty; report still loads.
    }
});
</script>
