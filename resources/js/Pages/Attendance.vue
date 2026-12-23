<template>
    <AppLayout title="Mark Attendance">
        <div class="page-head">
            <div>
                <h2>Mark Attendance</h2>
                <p class="muted">Select a class and subject, then record attendance for the session.</p>
            </div>
            <div class="date-chip">{{ formatDate(date || today) }}</div>
        </div>

        <section v-if="initialLoading" class="card">
            <div class="loading"><span class="spinner"></span><span>Loading your classes…</span></div>
        </section>

        <section v-else-if="!assignments.length" class="card">
            <div class="empty-state">
                <p>No subjects are assigned to you yet.</p>
                <small>Ask an administrator to assign subjects and classes.</small>
            </div>
        </section>

        <template v-else>
            <section class="card filter-card">
                <div v-if="isMakeup" class="makeup-notice">
                    <strong>Make-up class attendance</strong>
                    <span v-if="makeupLabel">{{ makeupLabel }}</span>
                    <span v-else>Recording attendance for the approved make-up session.</span>
                    <span class="muted small">Date and session are locked to the approved make-up request.</span>
                </div>
                <div class="filter-grid">
                    <label class="field">
                        <span>Major</span>
                        <select v-model="filters.major_id" :disabled="isMakeup" @change="onFilterChange">
                            <option value="">Select major</option>
                            <option v-for="o in majorOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Academic Year</span>
                        <select v-model="filters.year_id" :disabled="isMakeup" @change="onFilterChange">
                            <option value="">Select year</option>
                            <option v-for="o in yearOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Semester</span>
                        <select v-model="filters.semester_id" :disabled="isMakeup" @change="onFilterChange">
                            <option value="">Select semester</option>
                            <option v-for="o in semesterOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Class</span>
                        <select v-model="filters.class_id" :disabled="isMakeup" @change="onFilterChange">
                            <option value="">Select class</option>
                            <option v-for="o in classOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Subject</span>
                        <select v-model="filters.subject_id" :disabled="isMakeup" @change="onFilterChange">
                            <option value="">Select subject</option>
                            <option v-for="o in subjectOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Attendance Date</span>
                        <input v-model="date" type="date" :disabled="isMakeup" @change="onDateSessionChange" />
                    </label>
                    <label class="field">
                        <span>Session (from study class)</span>
                        <input
                            v-model="session"
                            type="text"
                            readonly
                            title="Session is selected automatically from the class's study shift"
                        />
                    </label>
                </div>
            </section>

            <section v-if="!selectedAssignment" class="card">
                <div class="empty-state">
                    <p>Select major, year, semester, class and subject.</p>
                    <small>Students will appear here once a class is chosen.</small>
                </div>
            </section>

            <section v-else-if="loadingSheet && !sheet" class="card">
                <div class="loading"><span class="spinner"></span><span>Loading students…</span></div>
            </section>

            <section v-else-if="sheet" class="card">
                <div class="card-head sheet-head">
                    <div>
                        <h3>{{ selectedAssignment.subject_name }}</h3>
                        <p class="muted small">
                            {{ selectedAssignment.class_name }} · {{ selectedAssignment.lecturer_name }} ·
                            {{ formatDate(sheet.date) }} · Session: {{ sheet.session }}
                            <template v-if="selectedAssignment.shift_label"> · Study class: {{ selectedAssignment.shift_label }}</template>
                        </p>
                    </div>
                    <div class="sheet-actions">
                        <button class="btn btn-ghost" type="button" @click="markAllPresent">Mark all present</button>
                        <button class="btn btn-ghost" type="button" @click="clearAll">Clear</button>
                        <button class="btn btn-ghost" type="button" title="Let students check themselves in with a QR code" @click="openQr">QR check-in</button>
                        <button v-if="isLecturer" class="btn btn-ghost" type="button" title="Record what was taught in this session" @click="openTeachingNote">
                            Record a teaching note
                        </button>
                        <button class="btn btn-primary" type="button" title="Open a printable report; choose Save as PDF" @click="printPdf">Print / PDF</button>
                    </div>
                </div>

                <div class="sheet-summary">
                    <span class="pill pill-present">Present {{ summary.Present }}</span>
                    <span class="pill pill-absent">Absent {{ summary.Absent }}</span>
                    <span class="pill pill-late">Late {{ summary.Late }}</span>
                    <span class="pill pill-excused">Excused {{ summary.Excused }}</span>
                    <span class="pill pill-muted">Unmarked {{ summary.unmarked }}</span>
                    <span class="pill pill-rate">Attendance {{ rate }}%</span>
                </div>

                <template v-if="sheet.students.length">
                    <div class="table-wrap">
                        <table class="data-table attendance-table">
                            <thead>
                                <tr>
                                    <th style="width: 56px">#</th>
                                    <th>Student</th>
                                    <th style="width: 150px">Code</th>
                                    <th style="width: 320px">Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(st, i) in sheet.students" :key="st.student_id">
                                    <td class="muted">{{ i + 1 }}</td>
                                    <td>
                                        <span class="strong" :class="{ 'khmer-name': st.full_name_kh }">{{ st.full_name_kh || st.full_name }}</span>
                                        <template v-if="st.full_name_kh">
                                            <br /><span class="muted small">{{ st.full_name }}</span>
                                        </template>
                                    </td>
                                    <td class="muted">{{ st.student_code }}</td>
                                    <td>
                                        <div class="status-group">
                                            <button
                                                v-for="s in STATUSES"
                                                :key="s"
                                                type="button"
                                                class="status-btn"
                                                :class="['st-' + s.toLowerCase(), { active: statuses[st.student_id] === s }]"
                                                @click="setStatus(st.student_id, s)"
                                            >
                                                {{ s }}
                                            </button>
                                        </div>
                                        <template v-if="statuses[st.student_id] === 'Late' && Number(lateMinutes[st.student_id]) > 0">
                                            <span class="pill pill-late">{{ Number(lateMinutes[st.student_id]) }} min late</span>
                                        </template>
                                    </td>
                                    <td>
                                        <input
                                            v-model="notes[st.student_id]"
                                            class="note-input"
                                            placeholder="Optional note"
                                            @input="dirty = true"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="sheet-footer">
                        <span class="muted small">{{ markedCount }} of {{ sheet.students.length }} marked</span>
                        <button class="btn btn-primary" type="button" :disabled="saving" @click="save">
                            {{ saving ? 'Saving…' : 'Save attendance' }}
                        </button>
                    </div>
                </template>
                <div v-else class="empty-state">
                    <p>No active students in this class.</p>
                </div>
            </section>
        </template>

        <Modal v-if="noteOpen" title="Record a teaching note" :wide="true" :persistent="true" @close="closeTeachingNote">
            <div v-if="selectedAssignment" class="makeup-notice">
                <strong>{{ selectedAssignment.subject_code ? selectedAssignment.subject_code + ' · ' : '' }}{{ selectedAssignment.subject_name }}</strong>
                <span>
                    {{ selectedAssignment.class_name }} · {{ selectedAssignment.lecturer_name }}
                    <template v-if="selectedAssignment.shift_label"> · Study class: {{ selectedAssignment.shift_label }}</template>
                </span>
                <span v-if="selectedAssignment.room_label || selectedAssignment.room" class="room-chip">
                    Room {{ selectedAssignment.room_label || selectedAssignment.room }}
                </span>
            </div>
            <div class="filter-grid">
                <label class="field">
                    <span>Date</span>
                    <input v-model="noteForm.note_date" type="date" />
                </label>
                <label class="field">
                    <span>Start time</span>
                    <input v-model="noteForm.start_time" type="time" />
                </label>
                <label class="field">
                    <span>End time</span>
                    <input v-model="noteForm.end_time" type="time" />
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span>Lesson topic</span>
                    <input v-model="noteForm.topic" type="text" maxlength="255" placeholder="e.g. Static routing and default routes" />
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span>Lesson points taught</span>
                    <textarea
                        v-model="noteForm.lesson_points"
                        rows="4"
                        maxlength="10000"
                        placeholder="List the main concepts, exercises, or activities covered in this session"
                    ></textarea>
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span>Additional notes (optional)</span>
                    <textarea
                        v-model="noteForm.notes"
                        rows="2"
                        maxlength="10000"
                        placeholder="Homework, reminders, or follow-up items"
                    ></textarea>
                </label>
            </div>
            <div class="form-error" role="alert">{{ noteError }}</div>
            <div class="modal-actions">
                <button class="btn btn-ghost" type="button" @click="closeTeachingNote">Close</button>
                <button class="btn btn-primary" type="button" :disabled="noteSaving" @click="saveTeachingNote">
                    {{ noteSaving ? 'Saving…' : 'Save teaching note' }}
                </button>
            </div>
        </Modal>

        <Modal v-if="qrOpen" title="QR check-in" :wide="true" @close="closeQr">
            <div v-if="qrStage === 'setup'" class="qr-setup">
                <p class="muted">Choose how long students can scan this QR. You can change it while the session is open.</p>
                <label class="field">
                    <span>Scan window</span>
                    <select v-model.number="lastQrTtl">
                        <option v-for="m in QR_TTL_OPTIONS" :key="m" :value="m">{{ ttlLabel(m) }}</option>
                    </select>
                </label>
                <p class="qr-hint">
                    <strong>Evening sessions:</strong> use Session “Evening”. Scans through 5:45 PM are on time;
                    later scans are Late by the minutes since 5:30 PM. Check-in closes automatically at 8:30 PM.
                </p>
                <div class="modal-actions">
                    <button type="button" class="btn btn-primary" @click="startQr">Start check-in</button>
                </div>
            </div>

            <div v-else-if="qrStage === 'loading'" class="loading">
                <span class="spinner"></span><span>Starting check-in…</span>
            </div>

            <div v-else-if="qrStage === 'error'" class="empty-state">
                <p>{{ qrError || 'Could not start check-in.' }}</p>
                <button type="button" class="btn btn-ghost" @click="qrStage = 'setup'">Try again</button>
            </div>

            <div v-else-if="qrCheckin" class="qr-panel">
                <div class="qr-head">
                    <div>
                        <h4>Scan to check in</h4>
                        <p class="muted small">
                            {{ qrCheckin.subject_code ? qrCheckin.subject_code + ' · ' + qrCheckin.subject_name : qrCheckin.subject_name }}
                        </p>
                        <p class="muted small">
                            {{ qrCheckin.class_name }} · {{ formatDate(qrCheckin.attendance_date) }} · Session: {{ qrCheckin.session }}
                        </p>
                    </div>
                    <div class="qr-controls">
                        <label class="qr-window-field">
                            <span>Scan window</span>
                            <select v-model.number="qrCheckin.ttl_minutes" @change="changeQrTtl">
                                <option v-for="m in QR_TTL_OPTIONS" :key="m" :value="m">{{ ttlLabel(m) }}</option>
                            </select>
                        </label>
                        <span class="pill pill-rate">{{ qrRemaining }}</span>
                    </div>
                </div>

                <div class="qr-body">
                    <div v-if="qrDataUrl" class="qr-image">
                        <img :src="qrDataUrl" alt="Check-in QR code" width="240" height="240" />
                    </div>
                    <div class="qr-meta">
                        <p class="qr-code-label">Check-in code</p>
                        <p class="qr-code" style="white-space: normal">{{ qrCheckin.code }}</p>
                        <button type="button" class="btn btn-ghost btn-sm" @click="copyLink">Copy link</button>
                        <p class="muted small">
                            Students can scan with their phone camera, or open the app → Check In and enter the code.
                        </p>
                        <p class="qr-link" :title="qrUrl">{{ qrUrl }}</p>
                    </div>
                </div>

                <div class="qr-section">
                    <div class="qr-section-head">
                        <div>
                            <h4>Requests</h4>
                            <span class="muted small">
                                {{ qrSummary.pending || 0 }} pending · {{ qrSummary.approved || 0 }} approved · {{ qrSummary.rejected || 0 }} rejected
                            </span>
                        </div>
                        <button
                            type="button"
                            class="btn btn-primary btn-sm"
                            :disabled="qrAllBusy || !pendingQrRequests.length"
                            @click="approveAllQr"
                        >
                            {{ qrAllBusy ? 'Approving all…' : `Approve all (${pendingQrRequests.length})` }}
                        </button>
                    </div>
                    <div class="qr-requests">
                        <div v-if="!qrRequests.length" class="empty-state">
                            <p>No check-in requests yet.</p>
                            <small>Students will appear here after they scan.</small>
                        </div>
                        <div
                            v-for="r in qrRequests"
                            :key="r.request_id"
                            class="qr-request"
                            :class="{ decided: r.status !== 'Pending' }"
                        >
                            <div class="qr-request-info">
                                <strong>{{ r.student_name }}</strong>
                                <span class="muted small">{{ r.student_code }}</span>
                                <span v-if="Number(r.late_minutes) > 0" class="pill pill-late">{{ Number(r.late_minutes) }} min late</span>
                            </div>
                            <div v-if="r.status === 'Pending'" class="qr-request-actions">
                                <select v-model="qrDecision[r.request_id]" class="qr-status">
                                    <option value="Present">Present</option>
                                    <option value="Late">
                                        Late{{ Number(r.late_minutes) > 0 ? ' · ' + Number(r.late_minutes) + ' min' : '' }}
                                    </option>
                                </select>
                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm"
                                    :disabled="!!qrBusy[r.request_id]"
                                    @click="decide(r, 'approve')"
                                >
                                    Approve
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-sm"
                                    :disabled="!!qrBusy[r.request_id]"
                                    @click="decide(r, 'reject')"
                                >
                                    Reject
                                </button>
                            </div>
                            <span v-else class="badge" :class="'badge-' + String(r.status || '').toLowerCase()">{{ r.status }}</span>
                        </div>
                    </div>
                </div>

                <div class="modal-actions qr-actions">
                    <button type="button" class="btn btn-ghost" @click="endQr">End check-in</button>
                    <button type="button" class="btn btn-primary" @click="closeQr">Done</button>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import AppLayout from '../Layouts/AppLayout.vue';
import Modal from '../Components/Modal.vue';
import { api } from '../lib/api.js';
import { handleError, toast, todayStr, formatDate } from '../lib/ui.js';
import { printAttendanceReport } from '../lib/report.js';

const STATUSES = ['Present', 'Absent', 'Late', 'Excused'];
const QR_TTL_OPTIONS = [15, 30, 60];
const today = todayStr();
const page = usePage();
const isLecturer = computed(() => page.props.auth?.user?.role === 'Lecturer');
const initialQuery = new URLSearchParams((page.url.split('?')[1] || ''));

const makeupClassId = ref(Number(initialQuery.get('makeup_class_id')) || null);
const makeupLabel = ref(initialQuery.get('makeup_label') || '');
const isMakeup = computed(() => !!makeupClassId.value);

const assignments = ref([]);
const initialLoading = ref(true);
const filters = reactive({
    major_id: '',
    year_id: '',
    semester_id: '',
    class_id: '',
    subject_id: '',
});
const date = ref(initialQuery.get('date') || today);
const session = ref(initialQuery.get('session') || '');

const sheet = ref(null);
const loadingSheet = ref(false);
const saving = ref(false);
const dirty = ref(false);
const statuses = ref({});
const notes = ref({});
const lateMinutes = ref({});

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

function poolFor(field, value) {
    if (!value) return assignments.value;
    return assignments.value.filter((a) => String(a[field]) === String(value));
}

const majorOptions = computed(() => uniqueBy(assignments.value, 'major_id', (a) => a.major_name || a.major_id));
const yearOptions = computed(() =>
    uniqueBy(poolFor('major_id', filters.major_id), 'year_id', (a) => a.year_label || a.year_id)
);
const semesterOptions = computed(() =>
    uniqueBy(
        poolFor('year_id', filters.year_id).filter((a) => !filters.major_id || String(a.major_id) === String(filters.major_id)),
        'semester_id',
        (a) => a.semester_name || a.semester_id
    )
);
const classOptions = computed(() =>
    uniqueBy(
        classesPool(),
        'class_id',
        (a) => a.class_name || a.class_id
    )
);
const subjectOptions = computed(() =>
    uniqueBy(
        subjectsPool(),
        'subject_id',
        (a) => (a.subject_code ? a.subject_code + ' · ' + a.subject_name : a.subject_name)
    )
);

function classesPool() {
    return assignments.value.filter(
        (a) =>
            (!filters.major_id || String(a.major_id) === String(filters.major_id)) &&
            (!filters.year_id || String(a.year_id) === String(filters.year_id)) &&
            (!filters.semester_id || String(a.semester_id) === String(filters.semester_id))
    );
}

function subjectsPool() {
    return classesPool().filter((a) => !filters.class_id || String(a.class_id) === String(filters.class_id));
}

const selectedAssignment = computed(() => {
    const f = filters;
    if (!f.major_id || !f.year_id || !f.semester_id || !f.class_id || !f.subject_id) return null;
    return (
        assignments.value.find(
            (a) =>
                String(a.major_id) === String(f.major_id) &&
                String(a.year_id) === String(f.year_id) &&
                String(a.semester_id) === String(f.semester_id) &&
                String(a.class_id) === String(f.class_id) &&
                String(a.subject_id) === String(f.subject_id)
        ) || null
    );
});

function ensureSelection(key, options) {
    const current = filters[key];
    if (current && options.some((o) => o.id === String(current))) {
        filters[key] = String(current);
        return;
    }
    filters[key] = options.length === 1 ? options[0].id : '';
}

function syncFilters() {
    ensureSelection('major_id', majorOptions.value);
    ensureSelection('year_id', yearOptions.value);
    ensureSelection('semester_id', semesterOptions.value);
    ensureSelection('class_id', classOptions.value);
    ensureSelection('subject_id', subjectOptions.value);
}

let loadSeq = 0;

function applySheet(data) {
    sheet.value = data;
    statuses.value = {};
    notes.value = {};
    lateMinutes.value = {};
    for (const st of data.students || []) {
        if (st.status) statuses.value[st.student_id] = st.status;
        if (st.notes) notes.value[st.student_id] = st.notes;
        if (Number(st.late_minutes) > 0) lateMinutes.value[st.student_id] = Number(st.late_minutes);
    }
    dirty.value = false;
}

function selectedShift() {
    const a = selectedAssignment.value;
    return a?.study_shift || 'Morning';
}

function syncSessionFromAssignment() {
    if (isMakeup.value) return;
    if (selectedAssignment.value) {
        session.value = selectedShift();
    }
}

watch(selectedAssignment, (a) => {
    if (isMakeup.value || !a) return;
    session.value = a.study_shift || 'Morning';
});

async function loadSheet() {
    const a = selectedAssignment.value;
    if (!a) {
        sheet.value = null;
        return;
    }
    const seq = ++loadSeq;
    loadingSheet.value = true;
    try {
        const data = await api.get('/attendance/sheet', {
            assignment_id: a.assignment_id,
            date: date.value || today,
            session: (session.value || '').trim() || a.study_shift || 'Morning',
        });
        if (seq !== loadSeq) return;
        applySheet(data);
    } catch (err) {
        if (seq !== loadSeq) return;
        handleError(err);
        sheet.value = null;
    } finally {
        if (seq === loadSeq) loadingSheet.value = false;
    }
}

function onFilterChange() {
    syncFilters();
    syncSessionFromAssignment();
    dirty.value = false;
    loadSheet();
}

function onDateSessionChange() {
    if (!date.value) date.value = todayStr();
    if (!isMakeup.value && !String(session.value || '').trim()) {
        session.value = selectedShift();
    }
    dirty.value = false;
    loadSheet();
}

onMounted(async () => {
    try {
        assignments.value = await api.get('/assignments');
        const assignmentId = initialQuery.get('assignment_id');
        if (assignmentId) {
            const chosen = assignments.value.find((a) => String(a.assignment_id) === String(assignmentId));
            if (chosen) {
                filters.major_id = String(chosen.major_id);
                filters.year_id = String(chosen.year_id);
                filters.semester_id = String(chosen.semester_id);
                filters.class_id = String(chosen.class_id);
                filters.subject_id = String(chosen.subject_id);
            }
        }
        syncFilters();
        syncSessionFromAssignment();
        if (selectedAssignment.value) await loadSheet();
    } catch (err) {
        handleError(err);
    } finally {
        initialLoading.value = false;
    }
});

const summary = computed(() => {
    const out = { Present: 0, Absent: 0, Late: 0, Excused: 0, unmarked: 0 };
    for (const st of sheet.value?.students || []) {
        const s = statuses.value[st.student_id];
        if (s && out[s] !== undefined) out[s]++;
        else out.unmarked++;
    }
    return out;
});

const markedCount = computed(() => {
    const total = sheet.value?.students?.length || 0;
    return total - summary.value.unmarked;
});

const rate = computed(() => {
    const total = sheet.value?.students?.length || 0;
    if (!total) return 0;
    return Math.round(((summary.value.Present + summary.value.Late) / total) * 100);
});

function setStatus(studentId, status) {
    statuses.value[studentId] = status;
    dirty.value = true;
}

function markAllPresent() {
    for (const st of sheet.value?.students || []) statuses.value[st.student_id] = 'Present';
    dirty.value = true;
}

function clearAll() {
    for (const st of sheet.value?.students || []) delete statuses.value[st.student_id];
    dirty.value = true;
}

async function save() {
    if (saving.value || !sheet.value) return;
    const records = (sheet.value.students || [])
        .filter((st) => statuses.value[st.student_id])
        .map((st) => ({
            student_id: st.student_id,
            status: statuses.value[st.student_id],
            notes: notes.value[st.student_id] || '',
        }));

    if (!records.length) {
        toast('Mark at least one student before saving.', 'error');
        return;
    }
    const unmarked = (sheet.value.students || []).length - records.length;
    if (unmarked > 0 && !window.confirm(`${unmarked} student(s) are unmarked and will be skipped. Continue?`)) {
        return;
    }

    saving.value = true;
    try {
        const result = await api.post('/attendance/save', {
            assignment_id: selectedAssignment.value.assignment_id,
            date: sheet.value.date || date.value,
            session: sheet.value.session || 'Regular',
            makeup_class_id: makeupClassId.value || undefined,
            records,
        });
        toast(`Attendance saved — ${result.created} new, ${result.updated} updated.`, 'success');
        dirty.value = false;
        await loadSheet();
    } catch (err) {
        handleError(err);
    } finally {
        saving.value = false;
    }
}

function printPdf() {
    const a = selectedAssignment.value;
    if (!a || !sheet.value) return;
    const students = (sheet.value.students || []).map((st) => ({
        studentCode: st.student_code,
        fullName: st.full_name,
        fullNameKh: st.full_name_kh || '',
        status: statuses.value[st.student_id] || '',
        checkInAt: st.check_in_at || '',
        checkOutAt: st.check_out_at || '',
        lateMinutes: Number(st.late_minutes) || Number(lateMinutes.value[st.student_id]) || 0,
    }));
    if (!students.length) {
        toast('No students to print.', 'error');
        return;
    }
    printAttendanceReport({
        faculty: 'Computer Science',
        major: a.major_name || '',
        yearLabel: a.year_label || '',
        className: a.class_name,
        subjectName: a.subject_name,
        date: sheet.value.date || date.value,
        session: sheet.value.session || 'Regular',
        students,
    });
}

// ---------------------------------------------------------------------------
// Teaching note from the current attendance session
// ---------------------------------------------------------------------------
const noteOpen = ref(false);
const noteSaving = ref(false);
const noteError = ref('');
const noteForm = reactive({
    assignment_id: '',
    note_date: '',
    start_time: '',
    end_time: '',
    topic: '',
    lesson_points: '',
    notes: '',
});

function sessionTimeRange(sessionText, assignment) {
    const text = String(sessionText || '');
    const makeup = text.match(/(\d{2}:\d{2})\s*[-–]\s*(\d{2}:\d{2})/);
    if (makeup) return [makeup[1], makeup[2]];
    if (/evening|night/i.test(text) || assignment?.study_shift === 'Evening') return ['17:30', '20:30'];
    if (assignment?.start_time && assignment?.end_time) return [assignment.start_time, assignment.end_time];
    if (assignment?.shift_start_time && assignment?.shift_end_time) {
        return [assignment.shift_start_time, assignment.shift_end_time];
    }
    return ['', ''];
}

function openTeachingNote() {
    const a = selectedAssignment.value;
    if (!a) return;
    const [start, end] = sessionTimeRange(sheet.value?.session || session.value, a);
    noteError.value = '';
    noteForm.assignment_id = String(a.assignment_id);
    noteForm.note_date = sheet.value?.date || date.value || todayStr();
    noteForm.start_time = start;
    noteForm.end_time = end;
    noteForm.topic = '';
    noteForm.lesson_points = '';
    noteForm.notes = '';
    noteOpen.value = true;
}

function closeTeachingNote() {
    noteOpen.value = false;
    noteError.value = '';
}

async function saveTeachingNote() {
    noteError.value = '';
    if (!noteForm.assignment_id || !noteForm.note_date || !noteForm.start_time || !noteForm.end_time || !noteForm.topic.trim() || !noteForm.lesson_points.trim()) {
        noteError.value = 'Please complete the date, time, lesson topic, and lesson points.';
        return;
    }
    if (noteForm.start_time >= noteForm.end_time) {
        noteError.value = 'End time must be after start time.';
        return;
    }

    noteSaving.value = true;
    try {
        await api.post('/teaching-notes', {
            assignment_id: noteForm.assignment_id,
            note_date: noteForm.note_date,
            start_time: noteForm.start_time,
            end_time: noteForm.end_time,
            topic: noteForm.topic,
            lesson_points: noteForm.lesson_points,
            notes: noteForm.notes,
        });
        toast('Teaching note saved.', 'success');
        noteOpen.value = false;
    } catch (err) {
        noteError.value = err.message || 'Could not save the teaching note.';
    } finally {
        noteSaving.value = false;
    }
}

// ---------------------------------------------------------------------------
// QR self check-in
// ---------------------------------------------------------------------------
const qrOpen = ref(false);
const qrStage = ref('setup'); // setup | loading | active | error
const qrError = ref('');
const lastQrTtl = ref(15);
const qrCheckin = ref(null);
const qrUrl = ref('');
const qrDataUrl = ref('');
const qrRequests = ref([]);
const qrSummary = ref({ pending: 0, approved: 0, rejected: 0, expired: 0 });
const qrDecision = reactive({});
const qrBusy = reactive({});
const qrAllBusy = ref(false);
const qrRemaining = ref('');
const pendingQrRequests = computed(() => qrRequests.value.filter((r) => r.status === 'Pending'));

let qrCountdown = null;
let qrPoller = null;

function ttlLabel(minutes) {
    return Number(minutes) >= 60 ? '1 hour' : Number(minutes) + ' minutes';
}

function formatRemaining(expiresAt) {
    if (!expiresAt) return '';
    const ms = new Date(expiresAt).getTime() - Date.now();
    if (!(ms > 0)) return 'Expired';
    const total = Math.floor(ms / 1000);
    const m = Math.floor(total / 60);
    const s = total % 60;
    return m + ':' + String(s).padStart(2, '0');
}

function updateRemaining() {
    if (qrCheckin.value) qrRemaining.value = formatRemaining(qrCheckin.value.expires_at);
}

function stopQrTimers() {
    if (qrCountdown) {
        clearInterval(qrCountdown);
        qrCountdown = null;
    }
    if (qrPoller) {
        clearInterval(qrPoller);
        qrPoller = null;
    }
}

function openQr() {
    if (!selectedAssignment.value) return;
    stopQrTimers();
    qrStage.value = 'setup';
    qrError.value = '';
    qrCheckin.value = null;
    qrUrl.value = '';
    qrDataUrl.value = '';
    qrRequests.value = [];
    qrSummary.value = { pending: 0, approved: 0, rejected: 0, expired: 0 };
    for (const k of Object.keys(qrDecision)) delete qrDecision[k];
    for (const k of Object.keys(qrBusy)) delete qrBusy[k];
    qrAllBusy.value = false;
    qrRemaining.value = '';
    qrOpen.value = true;
}

function closeQr() {
    stopQrTimers();
    qrOpen.value = false;
    qrCheckin.value = null;
    if (!dirty.value && selectedAssignment.value) loadSheet();
}

function finishQr() {
    stopQrTimers();
    qrOpen.value = false;
    qrCheckin.value = null;
    if (!dirty.value && selectedAssignment.value) loadSheet();
}

async function startQr() {
    if (!selectedAssignment.value) return;
    qrStage.value = 'loading';
    qrError.value = '';
    for (const k of Object.keys(qrDecision)) delete qrDecision[k];
    try {
        const ttl = Number(lastQrTtl.value) || 15;
        const checkin = await api.post('/checkin/start', {
            assignment_id: selectedAssignment.value.assignment_id,
            date: date.value || todayStr(),
            session: (session.value || '').trim() || selectedShift(),
            ttl_minutes: ttl,
        });
        qrCheckin.value = checkin;
        lastQrTtl.value = Number(checkin.ttl_minutes) || ttl;
        qrUrl.value = window.location.origin + '/checkin/' + encodeURIComponent(checkin.token);
        try {
            qrDataUrl.value = await QRCode.toDataURL(qrUrl.value, {
                width: 440,
                margin: 1,
                errorCorrectionLevel: 'M',
            });
        } catch {
            qrDataUrl.value = '';
        }
        qrStage.value = 'active';
        updateRemaining();
        qrCountdown = setInterval(updateRemaining, 1000);
        qrPoller = setInterval(refreshQrRequests, 5000);
        refreshQrRequests();
    } catch (err) {
        qrStage.value = 'error';
        qrError.value = err.message || 'Could not start check-in.';
    }
}

async function refreshQrRequests() {
    const checkin = qrCheckin.value;
    if (!checkin) return;
    try {
        const data = await api.get('/checkin/requests', { checkin_session_id: checkin.checkin_session_id });
        if (!qrOpen.value || !qrCheckin.value || qrCheckin.value.checkin_session_id !== checkin.checkin_session_id) return;
        qrRequests.value = data.requests || [];
        qrSummary.value = data.summary || { pending: 0, approved: 0, rejected: 0, expired: 0 };
        if (data.checkin_session && data.checkin_session.expires_at) {
            qrCheckin.value.expires_at = data.checkin_session.expires_at;
        }
        for (const r of qrRequests.value) {
            if (r.status === 'Pending' && !qrDecision[r.request_id]) {
                qrDecision[r.request_id] = r.suggested_status === 'Late' ? 'Late' : 'Present';
            }
        }
        updateRemaining();
    } catch {
        // Polling errors are transient; keep the modal usable.
    }
}

async function decide(request, act) {
    if (qrBusy[request.request_id]) return;
    const status = qrDecision[request.request_id] || request.suggested_status || 'Present';
    qrBusy[request.request_id] = true;
    try {
        const result = await api.post('/checkin/decide', {
            request_id: request.request_id,
            decision: act === 'approve' ? 'approve' : 'reject',
            status,
        });
        if (result.status === 'Approved') {
            if (sheet.value) {
                statuses.value[request.student_id] = status;
                if (status === 'Late') {
                    lateMinutes.value[request.student_id] = Number(result.late_minutes) || 0;
                } else {
                    delete lateMinutes.value[request.student_id];
                }
            }
            toast(`Approved ${status.toLowerCase()} for the student.`, 'success');
        } else if (result.status === 'Rejected') {
            toast('Check-in rejected.', 'info');
        } else {
            toast(result.message || 'Request already decided.', 'info');
        }
        await refreshQrRequests();
    } catch (err) {
        handleError(err);
    } finally {
        delete qrBusy[request.request_id];
    }
}

async function approveAllQr() {
    const pending = pendingQrRequests.value;
    if (!pending.length || qrAllBusy.value || !qrCheckin.value) return;

    const selectedStatuses = {};
    for (const r of pending) {
        selectedStatuses[r.request_id] = qrDecision[r.request_id] || r.suggested_status || 'Present';
    }

    qrAllBusy.value = true;
    try {
        const result = await api.post('/checkin/approve-all', {
            checkin_session_id: qrCheckin.value.checkin_session_id,
            statuses: selectedStatuses,
        });
        if (sheet.value) {
            for (const r of pending) {
                const decided = (result.results || []).find((x) => x.request_id === r.request_id);
                if (decided?.status === 'Approved') {
                    const status = selectedStatuses[r.request_id];
                    statuses.value[r.student_id] = status;
                    if (status === 'Late') {
                        lateMinutes.value[r.student_id] = Number(decided.late_minutes) || 0;
                    } else {
                        delete lateMinutes.value[r.student_id];
                    }
                }
            }
        }
        const count = Number(result.approved) || 0;
        toast(`Approved ${count} check-in request${count === 1 ? '' : 's'}.`, 'success');
        await refreshQrRequests();
    } catch (err) {
        handleError(err);
    } finally {
        qrAllBusy.value = false;
    }
}

async function changeQrTtl() {
    const checkin = qrCheckin.value;
    if (!checkin) return;
    const ttl = Number(checkin.ttl_minutes) || 15;
    const previous = lastQrTtl.value;
    try {
        const updated = await api.post('/checkin/update-duration', {
            checkin_session_id: checkin.checkin_session_id,
            ttl_minutes: ttl,
        });
        qrCheckin.value = { ...checkin, ...updated };
        lastQrTtl.value = Number(updated.ttl_minutes) || ttl;
        updateRemaining();
        toast(`Scan window set to ${ttlLabel(lastQrTtl.value)}.`, 'success');
    } catch (err) {
        handleError(err);
        checkin.ttl_minutes = previous;
    }
}

async function copyLink() {
    try {
        await navigator.clipboard.writeText(qrUrl.value);
        toast('Check-in link copied.', 'success');
    } catch {
        toast('Copy failed — select the link manually.', 'error');
    }
}

async function endQr() {
    const checkin = qrCheckin.value;
    if (!checkin) return;
    if (!window.confirm('End this check-in session? Pending requests will expire.')) return;
    try {
        await api.post('/checkin/close', { checkin_session_id: checkin.checkin_session_id });
        toast('Check-in session ended.', 'info');
        finishQr();
    } catch (err) {
        handleError(err);
    }
}

onUnmounted(() => stopQrTimers());
</script>
