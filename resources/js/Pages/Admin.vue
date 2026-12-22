<template>
    <AppLayout title="Administration">
        <div class="page-head">
            <div>
                <h2>Administration</h2>
                <p class="muted">Manage the whole academic structure. Changes apply immediately.</p>
            </div>
        </div>

        <div class="tabs">
            <button
                v-for="e in ENTITY_UI"
                :key="e.key"
                class="tab"
                type="button"
                :class="{ active: activeKey === e.key }"
                @click="switchTab(e.key)"
            >
                {{ e.label }}
            </button>
            <button class="tab" type="button" :class="{ active: activeKey === 'backup' }" @click="switchTab('backup')">
                Backup
            </button>
        </div>

        <!-- Entity list -->
        <template v-if="activeKey !== 'backup' && currentUi">
            <section class="card">
                <div class="card-head">
                    <h3>{{ currentUi.label }} <span class="muted small">({{ rows.length }})</span></h3>
                    <button class="btn btn-primary btn-sm" type="button" @click="openForm(currentUi, null)">
                        Add {{ currentUi.singular }}
                    </button>
                </div>

                <div v-if="entityLoading && !rows.length" class="loading">
                    <span class="spinner"></span><span>Loading {{ currentUi.label.toLowerCase() }}…</span>
                </div>

                <template v-else-if="rows.length">
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th v-for="c in currentUi.cols" :key="c.f">{{ c.l }}</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in rows" :key="row.id">
                                    <td v-for="c in currentUi.cols" :key="c.f">{{ cellText(c, row) }}</td>
                                    <td>
                                        <span v-if="row.active" class="badge badge-present">Active</span>
                                        <span v-else class="badge badge-muted">Inactive</span>
                                    </td>
                                    <td class="row-actions">
                                        <button class="btn btn-sm btn-ghost" type="button" @click="openForm(currentUi, row)">Edit</button>
                                        <button
                                            v-if="row.active"
                                            class="btn btn-sm btn-danger-ghost"
                                            type="button"
                                            @click="deactivateRow(row)"
                                        >
                                            Deactivate
                                        </button>
                                        <button
                                            v-if="activeKey === 'rooms'"
                                            class="btn btn-sm btn-danger-ghost"
                                            type="button"
                                            @click="deleteRow(row)"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>

                <div v-else class="empty-state">
                    <p>No {{ currentUi.label.toLowerCase() }} yet.</p>
                    <small>Click "Add" to create the first one.</small>
                </div>
            </section>
        </template>

        <!-- Backup -->
        <template v-if="activeKey === 'backup'">
            <section class="card">
                <div class="card-head">
                    <h3>Database backup</h3>
                    <span v-if="backupInfo" class="muted small">
                        {{ backupInfo.tables.length }} tables · {{ backupTotalRows }} rows
                    </span>
                </div>

                <div v-if="backupLoading && !backupInfo" class="loading">
                    <span class="spinner"></span><span>Loading backup settings…</span>
                </div>

                <div v-else-if="backupInfo" class="backup-body">
                    <p class="muted">
                        Copies every application table (except active login sessions) into a downloadable JSON
                        backup stored on the server. Every run is recorded in the backup history.
                    </p>
                    <div class="backup-actions">
                        <button class="btn btn-primary" type="button" :disabled="backupRunning" @click="runBackup">
                            {{ backupRunning ? 'Backing up…' : 'Back up now' }}
                        </button>
                        <span class="muted small">{{ backupLastText }}</span>
                    </div>

                    <div v-if="backupResult" class="backup-ok">
                        <strong>Backup complete.</strong>
                        <span>{{ backupResult.tables }} tables · {{ backupResult.rows }} rows copied.</span>
                        <a class="btn btn-sm btn-ghost" :href="backupResult.download_url">Download backup</a>
                    </div>

                    <div v-if="backupInfo.backups && backupInfo.backups.length" class="table-wrap" style="margin-top: 18px">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>File</th><th>When</th><th>Tables</th><th>Rows</th><th>Size</th><th>By</th><th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="b in backupInfo.backups" :key="b.id">
                                    <td>{{ b.filename }}</td>
                                    <td>{{ formatWhen(b.created_at) }}</td>
                                    <td>{{ b.tables_count }}</td>
                                    <td>{{ b.rows_count }}</td>
                                    <td>{{ formatSize(b.size_bytes) }}</td>
                                    <td>{{ b.created_by }}</td>
                                    <td class="row-actions">
                                        <a class="btn btn-sm btn-ghost" :href="b.download_url">Download</a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div v-else class="empty-state">
                    <p>Unable to load backup settings.</p>
                    <small>Check your connection and try again.</small>
                </div>
            </section>
        </template>

        <!-- Form modal -->
        <Modal
            v-if="formOpen && formUi"
            :title="(formEditing ? 'Edit ' : 'Add ') + formUi.singular"
            :wide="true"
            @close="formOpen = false"
        >
            <template v-for="f in formUi.fields" :key="f.name">
                <label v-if="f.type === 'select'" class="field">
                    <span>{{ f.label }}</span>
                    <select v-model="form[f.name]">
                        <option value="">— select —</option>
                        <option v-for="o in fieldOptions(f)" :key="o.v" :value="o.v">{{ o.l }}</option>
                    </select>
                </label>
                <label v-else class="field">
                    <span>{{ f.label }}</span>
                    <input
                        v-model="form[f.name]"
                        :type="
                            f.type === 'number'
                                ? 'number'
                                : f.type === 'date'
                                  ? 'date'
                                  : f.type === 'time'
                                    ? 'time'
                                    : f.type === 'email'
                                      ? 'email'
                                      : 'text'
                        "
                        :placeholder="f.placeholder || ''"
                    />
                </label>
            </template>

            <label v-if="formUi.key === 'users'" class="field">
                <span>Linked lecturer/student (for non-admins)</span>
                <select v-model="linkedValue">
                    <option value="">— select —</option>
                    <optgroup label="Lecturers">
                        <option v-for="x in lists.lecturers" :key="'l' + x.id" :value="'lecturer:' + x.id">
                            Lecturer · {{ x.full_name }}
                        </option>
                    </optgroup>
                    <optgroup label="Students">
                        <option v-for="x in lists.students" :key="'s' + x.id" :value="'student:' + x.id">
                            Student · {{ x.full_name }} ({{ x.code }})
                        </option>
                    </optgroup>
                </select>
            </label>

            <p v-if="formUi.key === 'majors'" class="muted small">
                {{
                    genLocked
                        ? 'This major has multiple generations — edit them in the Generations tab.'
                        : "This sets the major's generation (its academic year, e.g. 2025-2026). Reports show it under the major."
                }}
            </p>

            <label v-if="formUi.password" class="field">
                <span>{{ formEditing ? 'New password (leave blank to keep)' : 'Password' }}</span>
                <input v-model="password" type="password" autocomplete="new-password" />
            </label>

            <label class="field field-check">
                <input v-model="activeChecked" type="checkbox" />
                <span>Active</span>
            </label>

            <div class="form-error" role="alert">{{ formError }}</div>
            <div class="modal-actions">
                <button class="btn btn-ghost" type="button" @click="formOpen = false">Cancel</button>
                <button class="btn btn-primary" type="button" :disabled="formSaving" @click="saveForm">
                    {{ formSaving ? 'Saving…' : formEditing ? 'Save changes' : 'Create' }}
                </button>
            </div>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import Modal from '../Components/Modal.vue';
import { api } from '../lib/api.js';
import { toast, handleError, formatWhen } from '../lib/ui.js';

const ENTITY_UI = [
    {
        key: 'majors',
        label: 'Majors',
        singular: 'Major',
        cols: [
            { f: 'code', l: 'Code' },
            { f: 'name', l: 'Name' },
            { f: 'generation', l: 'Generation', display: (row) => majorGenerationLabel(row) },
            { f: 'description', l: 'Description' },
        ],
        fields: [
            { name: 'code', label: 'Major code', type: 'text' },
            { name: 'name', label: 'Major name', type: 'text' },
            { name: 'generation', label: 'Generation (academic year)', type: 'text', placeholder: 'e.g. 2025-2026' },
            { name: 'description', label: 'Description', type: 'text' },
        ],
    },
    {
        key: 'academicYears',
        label: 'Generations',
        singular: 'Generation',
        cols: [
            { f: 'major_id', l: 'Major', map: 'major' },
            { f: 'label', l: 'Generation' },
            { f: 'start_date', l: 'Start' },
            { f: 'end_date', l: 'End' },
        ],
        fields: [
            { name: 'major_id', label: 'Major', type: 'select', ref: 'majors' },
            { name: 'label', label: 'Generation label', type: 'text', placeholder: 'e.g. 2025-2026' },
            { name: 'start_date', label: 'Start date', type: 'date' },
            { name: 'end_date', label: 'End date', type: 'date' },
        ],
    },
    {
        key: 'semesters',
        label: 'Semesters',
        singular: 'Semester',
        cols: [
            { f: 'major_id', l: 'Major', map: 'major' },
            { f: 'academic_year_id', l: 'Year', map: 'year' },
            { f: 'name', l: 'Semester' },
            { f: 'start_date', l: 'Start' },
            { f: 'end_date', l: 'End' },
        ],
        fields: [
            { name: 'major_id', label: 'Major', type: 'select', ref: 'majors' },
            { name: 'academic_year_id', label: 'Academic year', type: 'select', ref: 'years' },
            { name: 'name', label: 'Semester name', type: 'text', placeholder: 'e.g. Semester 1' },
            { name: 'start_date', label: 'Start date', type: 'date' },
            { name: 'end_date', label: 'End date', type: 'date' },
        ],
    },
    {
        key: 'classes',
        label: 'Classes',
        singular: 'Class',
        cols: [
            { f: 'major_id', l: 'Major', map: 'major' },
            { f: 'academic_year_id', l: 'Year', map: 'year' },
            { f: 'name', l: 'Class' },
            { f: 'study_shift', l: 'Study class', display: (row) => shiftLabel(row.study_shift) },
            { f: 'description', l: 'Description' },
        ],
        fields: [
            { name: 'major_id', label: 'Major', type: 'select', ref: 'majors' },
            { name: 'academic_year_id', label: 'Academic year', type: 'select', ref: 'years' },
            { name: 'name', label: 'Class name', type: 'text', placeholder: 'e.g. NE Year 2 - Group A' },
            {
                name: 'study_shift',
                label: 'Study class / shift',
                type: 'select',
                staticOptions: [
                    { v: 'Morning', l: 'Morning' },
                    { v: 'Afternoon', l: 'Afternoon' },
                    { v: 'Evening', l: 'Night (5:30 PM–8:30 PM)' },
                ],
            },
            { name: 'description', label: 'Description', type: 'text' },
        ],
    },
    {
        key: 'students',
        label: 'Students',
        singular: 'Student',
        cols: [
            { f: 'code', l: 'Code' },
            { f: 'full_name', l: 'Name' },
            { f: 'full_name_kh', l: 'Khmer name' },
            { f: 'class_id', l: 'Class', map: 'class' },
            { f: 'major_id', l: 'Major', map: 'major' },
            { f: 'email', l: 'Email' },
        ],
        fields: [
            { name: 'code', label: 'Student code', type: 'text' },
            { name: 'full_name', label: 'Full name', type: 'text' },
            { name: 'full_name_kh', label: 'Khmer name', type: 'text' },
            { name: 'gender', label: 'Gender', type: 'select', staticOptions: ['Male', 'Female', 'Other'] },
            { name: 'email', label: 'Email', type: 'email' },
            { name: 'phone', label: 'Phone', type: 'text' },
            { name: 'major_id', label: 'Major', type: 'select', ref: 'majors' },
            { name: 'class_id', label: 'Class', type: 'select', ref: 'classes' },
        ],
    },
    {
        key: 'lecturers',
        label: 'Lecturers',
        singular: 'Lecturer',
        cols: [
            { f: 'full_name', l: 'Name' },
            { f: 'title', l: 'Title' },
            { f: 'email', l: 'Email' },
            { f: 'phone', l: 'Phone' },
        ],
        fields: [
            { name: 'full_name', label: 'Full name', type: 'text' },
            { name: 'gender', label: 'Gender', type: 'select', staticOptions: ['Male', 'Female', 'Other'] },
            { name: 'title', label: 'Title', type: 'text', placeholder: 'e.g. Lecturer' },
            { name: 'email', label: 'Email', type: 'email' },
            { name: 'phone', label: 'Phone', type: 'text' },
        ],
    },
    {
        key: 'subjects',
        label: 'Subjects',
        singular: 'Subject',
        cols: [
            { f: 'code', l: 'Code' },
            { f: 'name', l: 'Name' },
            { f: 'credits', l: 'Credits' },
            { f: 'major_id', l: 'Major', map: 'major' },
        ],
        fields: [
            { name: 'code', label: 'Subject code', type: 'text' },
            { name: 'name', label: 'Subject name', type: 'text' },
            { name: 'credits', label: 'Credits', type: 'number' },
            { name: 'major_id', label: 'Major', type: 'select', ref: 'majors' },
        ],
    },
    {
        key: 'rooms',
        label: 'Rooms',
        singular: 'Room',
        cols: [
            { f: 'code', l: 'Room number' },
            { f: 'name', l: 'Name' },
            { f: 'building', l: 'Building' },
            { f: 'floor', l: 'Floor' },
            { f: 'capacity', l: 'Capacity' },
        ],
        fields: [
            { name: 'code', label: 'Room number', type: 'text', placeholder: 'e.g. A-201' },
            { name: 'name', label: 'Room name', type: 'text', placeholder: 'e.g. Lecture Room 1' },
            { name: 'building', label: 'Building', type: 'text', placeholder: 'e.g. Building A' },
            { name: 'floor', label: 'Floor', type: 'text', placeholder: 'e.g. 2' },
            { name: 'capacity', label: 'Capacity', type: 'number' },
            { name: 'description', label: 'Description', type: 'text' },
        ],
    },
    {
        key: 'subjectAssignments',
        label: 'Assignments',
        singular: 'Assignment',
        cols: [
            { f: 'class_id', l: 'Class', map: 'class' },
            { f: 'subject_id', l: 'Subject', map: 'subject' },
            { f: 'lecturer_id', l: 'Lecturer', map: 'lecturer' },
            { f: 'day_of_week', l: 'Day' },
            { f: 'start_time', l: 'Start' },
            { f: 'end_time', l: 'End' },
            { f: 'room_id', l: 'Room', map: 'room' },
            { f: 'semester_id', l: 'Semester', map: 'semester' },
        ],
        fields: [
            { name: 'major_id', label: 'Major', type: 'select', ref: 'majors' },
            { name: 'academic_year_id', label: 'Academic year', type: 'select', ref: 'years' },
            { name: 'semester_id', label: 'Semester', type: 'select', ref: 'semesters' },
            { name: 'class_id', label: 'Class', type: 'select', ref: 'classes' },
            { name: 'subject_id', label: 'Subject', type: 'select', ref: 'subjects' },
            { name: 'lecturer_id', label: 'Lecturer', type: 'select', ref: 'lecturers' },
            { name: 'room_id', label: 'Room', type: 'select', ref: 'rooms' },
            {
                name: 'day_of_week',
                label: 'Teaching day',
                type: 'select',
                staticOptions: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            },
            { name: 'start_time', label: 'Start time', type: 'time' },
            { name: 'end_time', label: 'End time', type: 'time' },
        ],
    },
    {
        key: 'users',
        label: 'Users',
        singular: 'User',
        password: true,
        cols: [
            { f: 'username', l: 'Username' },
            { f: 'role', l: 'Role' },
            { f: 'full_name', l: 'Name' },
            { f: 'linked_display', l: 'Linked', display: (row) => linkedLabel(row) },
        ],
        fields: [
            { name: 'username', label: 'Username', type: 'text' },
            { name: 'role', label: 'Role', type: 'select', staticOptions: ['Admin', 'Lecturer', 'Student'] },
            { name: 'full_name', label: 'Full name', type: 'text' },
            { name: 'email', label: 'Email', type: 'email' },
        ],
    },
];

const LIST_KEYS = ['majors', 'academicYears', 'semesters', 'classes', 'subjects', 'lecturers', 'students', 'rooms'];
const lists = reactive({
    majors: [],
    academicYears: [],
    semesters: [],
    classes: [],
    subjects: [],
    lecturers: [],
    students: [],
    rooms: [],
});

const lookupMaps = computed(() => {
    const m = { major: {}, year: {}, semester: {}, class: {}, subject: {}, lecturer: {}, student: {}, room: {} };
    for (const x of lists.majors) m.major[x.id] = x.name;
    for (const x of lists.academicYears) m.year[x.id] = x.label;
    for (const x of lists.semesters) m.semester[x.id] = x.name;
    for (const x of lists.classes) m.class[x.id] = x.name;
    for (const x of lists.subjects) m.subject[x.id] = x.name;
    for (const x of lists.lecturers) m.lecturer[x.id] = x.full_name;
    for (const x of lists.students) m.student[x.id] = x.full_name;
    for (const x of lists.rooms) m.room[x.id] = x.label || x.code;
    return m;
});

function linkedLabel(row) {
    if (!row) return '—';
    if (row.role === 'Lecturer' && row.lecturer_id) return lookupMaps.value.lecturer[row.lecturer_id] || '—';
    if (row.role === 'Student' && row.student_id) {
        const s = lists.students.find((x) => String(x.id) === String(row.student_id));
        return s ? `${s.full_name} (${s.code})` : lookupMaps.value.student[row.student_id] || '—';
    }
    return '—';
}

function yearsForMajor(majorId) {
    return lists.academicYears.filter((y) => String(y.major_id) === String(majorId));
}

function shiftLabel(shift) {
    if (shift === 'Evening') return 'Night (5:30 PM–8:30 PM)';
    if (shift === 'Afternoon') return 'Afternoon';
    return 'Morning';
}

function majorGenerationLabel(row) {
    const years = row ? yearsForMajor(row.id) : [];
    return years.length ? years.map((y) => y.label).join(', ') : '—';
}

const activeKey = ref('majors');
const rows = ref([]);
const entityLoading = ref(false);
let entitySeq = 0;

const currentUi = computed(() => ENTITY_UI.find((e) => e.key === activeKey.value) || null);

async function loadLists() {
    try {
        const res = await Promise.all(LIST_KEYS.map((k) => api.get('/admin/' + k)));
        LIST_KEYS.forEach((k, i) => {
            lists[k] = res[i] || [];
        });
    } catch (err) {
        handleError(err);
    }
}

async function loadRows() {
    if (activeKey.value === 'backup') return;
    const seq = ++entitySeq;
    entityLoading.value = true;
    try {
        const data = await api.get('/admin/' + activeKey.value);
        if (seq !== entitySeq) return;
        rows.value = Array.isArray(data) ? data : [];
    } catch (err) {
        if (seq !== entitySeq) return;
        rows.value = [];
        handleError(err);
    } finally {
        if (seq === entitySeq) entityLoading.value = false;
    }
}

const backupInfo = ref(null);
const backupLoading = ref(false);
const backupRunning = ref(false);
const backupResult = ref(null);

const backupTotalRows = computed(() => {
    const info = backupInfo.value;
    if (!info) return 0;
    const counts = info.counts || {};
    return (info.tables || []).reduce((n, k) => n + (Number(counts[k]) || 0), 0);
});

const backupLastText = computed(() => {
    const i = backupInfo.value;
    if (!i) return '';
    return i.last_backup_at
        ? `Last backup ${formatWhen(i.last_backup_at)} · ${i.last_backup_tables} tables · ${i.last_backup_rows} rows`
        : 'No backup has been run yet.';
});

async function loadBackup(silent = false) {
    if (!silent) backupLoading.value = true;
    try {
        backupInfo.value = await api.get('/backup/info');
    } catch (err) {
        if (!silent) handleError(err);
    } finally {
        backupLoading.value = false;
    }
}

function switchTab(key) {
    if (activeKey.value === key && key !== 'backup') return;
    activeKey.value = key;
    formOpen.value = false;
    backupResult.value = null;
    if (key === 'backup') {
        loadBackup();
    } else {
        rows.value = [];
        loadRows();
    }
}

async function runBackup() {
    if (backupRunning.value) return;
    backupRunning.value = true;
    backupResult.value = null;
    try {
        const res = await api.post('/backup/run');
        backupResult.value = res;
        toast('Database backed up successfully.', 'success');
        await loadBackup(true);
    } catch (err) {
        handleError(err);
    } finally {
        backupRunning.value = false;
    }
}

function formatSize(bytes) {
    const n = Number(bytes) || 0;
    if (n >= 1024 * 1024) return (n / (1024 * 1024)).toFixed(2) + ' MB';
    if (n >= 1024) return (n / 1024).toFixed(1) + ' KB';
    return n + ' B';
}

function cellText(col, row) {
    if (col.display) return col.display(row);
    const raw = row[col.f];
    if (col.map && raw !== null && raw !== undefined && raw !== '') {
        return lookupMaps.value[col.map]?.[raw] ?? raw;
    }
    if (raw === true) return 'Yes';
    if (raw === false) return 'No';
    if (raw === null || raw === undefined) return '';
    return raw;
}

function fieldOptions(field) {
    if (field.staticOptions) {
        return field.staticOptions.map((v) => (typeof v === 'object' ? v : { v, l: v }));
    }
    const m = lookupMaps.value;
    switch (field.ref) {
        case 'majors':
            return lists.majors.map((x) => ({ v: String(x.id), l: x.name }));
        case 'years':
            return lists.academicYears.map((x) => ({
                v: String(x.id),
                l: `${x.label}${x.major_id && m.major[x.major_id] ? ' · ' + m.major[x.major_id] : ''}`,
            }));
        case 'semesters':
            return lists.semesters.map((x) => ({
                v: String(x.id),
                l: `${x.name}${x.academic_year_id && m.year[x.academic_year_id] ? ' · ' + m.year[x.academic_year_id] : ''}`,
            }));
        case 'classes':
            return lists.classes.map((x) => ({
                v: String(x.id),
                l: `${x.name}${x.study_shift ? ' · ' + shiftLabel(x.study_shift) : ''}`,
            }));
        case 'subjects':
            return lists.subjects.map((x) => ({ v: String(x.id), l: `${x.code} · ${x.name}` }));
        case 'lecturers':
            return lists.lecturers.map((x) => ({ v: String(x.id), l: x.full_name }));
        case 'rooms':
            return lists.rooms.map((x) => ({
                v: String(x.id),
                l: `${x.label || x.code}${x.building ? ' · ' + x.building : ''}${x.active === false ? ' (inactive)' : ''}`,
            }));
        default:
            return [];
    }
}

// ---- Form -----------------------------------------------------------------
const formOpen = ref(false);
const formUi = ref(null);
const formEditing = ref(null);
const formSaving = ref(false);
const formError = ref('');
const form = reactive({});
const linkedValue = ref('');
const activeChecked = ref(true);
const password = ref('');
const genLocked = ref(false);

function openForm(ui, row) {
    formUi.value = ui;
    formEditing.value = row || null;
    for (const k of Object.keys(form)) delete form[k];
    for (const f of ui.fields) {
        const v = row ? row[f.name] : '';
        form[f.name] = v === null || v === undefined ? '' : String(v);
    }
    genLocked.value = false;
    if (ui.key === 'classes' && !row) {
        form.study_shift = 'Morning';
    }
    if (ui.key === 'majors' && row) {
        const years = yearsForMajor(row.id);
        genLocked.value = years.length > 1;
        if (years.length) form.generation = years[0].label || '';
    }
    if (ui.key === 'users') {
        linkedValue.value = row
            ? row.lecturer_id
                ? 'lecturer:' + row.lecturer_id
                : row.student_id
                  ? 'student:' + row.student_id
                  : ''
            : '';
    }
    activeChecked.value = row ? row.active !== false : true;
    password.value = '';
    formError.value = '';
    formOpen.value = true;
}

async function saveMajorGeneration(majorId, label) {
    const value = String(label || '').trim();
    if (!majorId || !value) return;
    const existing = yearsForMajor(majorId);
    if (existing.length) {
        const y = existing[0];
        await api.put('/admin/academicYears/' + y.id, {
            record: {
                major_id: Number(majorId),
                label: value,
                start_date: y.start_date || '',
                end_date: y.end_date || '',
                active: y.active !== false,
            },
        });
    } else {
        await api.post('/admin/academicYears', {
            record: {
                major_id: Number(majorId),
                label: value,
                start_date: '',
                end_date: '',
                active: true,
            },
        });
    }
}

async function saveForm() {
    const ui = formUi.value;
    if (!ui || formSaving.value) return;
    formError.value = '';

    const record = {};
    for (const f of ui.fields) {
        const val = form[f.name];
        record[f.name] = val === undefined || val === null ? '' : val;
    }
    if (ui.key === 'users') {
        record.lecturer_id = null;
        record.student_id = null;
        if (String(linkedValue.value).startsWith('lecturer:')) {
            record.lecturer_id = Number(String(linkedValue.value).slice('lecturer:'.length));
        } else if (String(linkedValue.value).startsWith('student:')) {
            record.student_id = Number(String(linkedValue.value).slice('student:'.length));
        }
    }
    record.active = activeChecked.value;
    if (ui.password) record.password = password.value;

    formSaving.value = true;
    try {
        const editing = formEditing.value;
        let saved;
        if (editing) {
            saved = await api.put(`/admin/${ui.key}/${editing.id}`, { record });
        } else {
            saved = await api.post(`/admin/${ui.key}`, { record });
        }
        let genError = null;
        if (ui.key === 'majors' && !genLocked.value) {
            try {
                await saveMajorGeneration(saved?.id || editing?.id, record.generation);
            } catch (err) {
                genError = err;
            }
        }
        const wasEditing = !!editing;
        formOpen.value = false;
        toast(ui.singular + (wasEditing ? ' updated.' : ' created.'), 'success');
        await Promise.all([loadLists(), loadRows()]);
        if (genError) handleError(genError);
    } catch (err) {
        formError.value = err.message || 'Could not save.';
    } finally {
        formSaving.value = false;
    }
}

async function deactivateRow(row) {
    const ui = currentUi.value;
    if (!ui) return;
    if (!window.confirm(`Deactivate this ${ui.singular.toLowerCase()}? It will be hidden from active lists.`)) return;
    try {
        await api.post(`/admin/${ui.key}/${row.id}/deactivate`);
        toast(ui.singular + ' deactivated.', 'success');
        await Promise.all([loadLists(), loadRows()]);
    } catch (err) {
        handleError(err);
    }
}

async function deleteRow(row) {
    const ui = currentUi.value;
    if (!ui) return;
    if (!window.confirm(`Delete this ${ui.singular.toLowerCase()} permanently?`)) return;
    try {
        await api.delete(`/admin/${ui.key}/${row.id}`);
        toast(ui.singular + ' deleted.', 'success');
        await Promise.all([loadLists(), loadRows()]);
    } catch (err) {
        handleError(err);
    }
}

onMounted(() => {
    loadLists();
    loadRows();
});
</script>
