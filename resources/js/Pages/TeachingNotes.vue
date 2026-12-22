<template>
    <AppLayout title="Teaching Notes">
        <div class="page-head">
            <div>
                <h2>Teaching Notes</h2>
                <p class="muted">View and manage the lesson notes you recorded for each teaching session.</p>
            </div>
            <div class="date-chip">{{ rows.length }} note{{ rows.length === 1 ? '' : 's' }}</div>
        </div>

        <section class="card">
            <div class="card-head">
                <h3>Saved notes <span class="muted small">({{ rows.length }})</span></h3>
                <div class="export-actions">
                    <button
                        class="btn btn-sm btn-ghost"
                        type="button"
                        :disabled="!rows.length"
                        @click="exportPdf"
                    >
                        Export PDF
                    </button>
                    <button
                        class="btn btn-sm btn-ghost"
                        type="button"
                        :disabled="!rows.length"
                        @click="exportDocument"
                    >
                        Export Document
                    </button>
                </div>
            </div>

            <div class="filter-grid">
                <label class="field">
                    <span>Search</span>
                    <input v-model="filters.search" type="text" placeholder="Topic, points, or notes" />
                </label>
                <label class="field">
                    <span>Class &amp; subject</span>
                    <select v-model="filters.assignment_id">
                        <option value="">All classes</option>
                        <option v-for="a in assignments" :key="a.assignment_id" :value="String(a.assignment_id)">
                            {{ assignmentLabel(a) }}
                        </option>
                    </select>
                </label>
                <label class="field">
                    <span>From date</span>
                    <input v-model="filters.date_from" type="date" />
                </label>
                <label class="field">
                    <span>To date</span>
                    <input v-model="filters.date_to" type="date" />
                </label>
            </div>

            <div v-if="loading && !rows.length" class="loading">
                <span class="spinner"></span><span>Loading teaching notes…</span>
            </div>

            <div v-else-if="!rows.length" class="empty-state">
                <p>No teaching notes found.</p>
                <small v-if="isLecturer">Use Mark Attendance → Record a teaching note to add a note.</small>
                <small v-else>Try changing the filters.</small>
            </div>

            <div v-else class="request-list notes-list">
                <article v-for="r in rows" :key="r.id" class="request-item">
                    <div class="request-main">
                        <div class="request-title">
                            <strong>{{ r.subject_code ? r.subject_code + ' · ' : '' }}{{ r.subject_name }}</strong>
                            <span class="badge badge-approved">{{ r.class_name }}</span>
                            <span v-if="r.shift_label" class="badge badge-muted">{{ r.shift_label }}</span>
                        </div>
                        <p class="request-when">
                            {{ formatDate(r.note_date) }} · {{ r.start_time }}–{{ r.end_time }}
                            <span v-if="r.room_label || r.room" class="room-chip">Room {{ r.room_label || r.room }}</span>
                        </p>
                        <p class="note-topic">{{ r.topic }}</p>
                        <div class="note-block">
                            <span class="note-label">Lesson points</span>
                            <p
                                class="request-reason"
                                :class="{ 'note-preview': noteHasMore(r) && !isExpanded(r) }"
                            >{{ r.lesson_points }}</p>
                            <template v-if="isExpanded(r) && r.notes">
                                <div class="note-block note-block-extra">
                                    <span class="note-label">Additional notes</span>
                                    <p class="request-reason">{{ r.notes }}</p>
                                </div>
                            </template>
                            <button
                                v-if="noteHasMore(r)"
                                class="btn btn-sm btn-ghost note-more-btn"
                                type="button"
                                @click="toggleExpanded(r)"
                            >
                                {{ isExpanded(r) ? 'Show less' : 'View more' }}
                            </button>
                        </div>
                        <p class="muted small">
                            <template v-if="r.updated_at">Updated {{ formatWhen(r.updated_at) }}</template>
                            <template v-if="r.updated_by_name"> by {{ r.updated_by_name }}</template>
                        </p>
                    </div>

                    <div v-if="isLecturer" class="request-actions">
                        <div class="request-buttons">
                            <button class="btn btn-sm btn-ghost" type="button" @click="openEdit(r)">Edit</button>
                            <button class="btn btn-sm btn-danger-ghost" type="button" @click="removeNote(r)">Delete</button>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <Modal v-if="editOpen" title="Edit teaching note" :wide="true" @close="editOpen = false">
            <div class="filter-grid">
                <label class="field" style="grid-column: 1 / -1">
                    <span>Class &amp; subject</span>
                    <select v-model="editForm.assignment_id" @change="onEditAssignmentChange">
                        <option value="">Select class and subject</option>
                        <option v-for="a in assignments" :key="a.assignment_id" :value="String(a.assignment_id)">
                            {{ assignmentLabel(a) }}
                        </option>
                    </select>
                </label>
                <label class="field">
                    <span>Date</span>
                    <input v-model="editForm.note_date" type="date" />
                </label>
                <label class="field">
                    <span>Start time</span>
                    <input v-model="editForm.start_time" type="time" />
                </label>
                <label class="field">
                    <span>End time</span>
                    <input v-model="editForm.end_time" type="time" />
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span>Lesson topic</span>
                    <input v-model="editForm.topic" type="text" maxlength="255" />
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span>Lesson points taught</span>
                    <textarea v-model="editForm.lesson_points" rows="4" maxlength="10000"></textarea>
                </label>
                <label class="field" style="grid-column: 1 / -1">
                    <span>Additional notes (optional)</span>
                    <textarea v-model="editForm.notes" rows="2" maxlength="10000"></textarea>
                </label>
            </div>
            <div class="form-error" role="alert">{{ editError }}</div>
            <div class="modal-actions">
                <button class="btn btn-ghost" type="button" @click="editOpen = false">Cancel</button>
                <button class="btn btn-primary" type="button" :disabled="editSaving" @click="saveEdit">
                    {{ editSaving ? 'Saving…' : 'Save changes' }}
                </button>
            </div>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import Modal from '../Components/Modal.vue';
import { api } from '../lib/api.js';
import { formatDate, formatWhen, handleError, toast } from '../lib/ui.js';
import { exportTeachingNotesDocument, exportTeachingNotesPdf } from '../lib/teachingNotesReport.js';

const page = usePage();
const role = computed(() => page.props.auth?.user?.role || '');
const isLecturer = computed(() => role.value === 'Lecturer');
const lecturerName = computed(() => page.props.auth?.user?.full_name || page.props.auth?.user?.username || '');

const loading = ref(true);
const rows = ref([]);
const assignments = ref([]);

const filters = reactive({
    search: '',
    assignment_id: '',
    date_from: '',
    date_to: '',
});

const editOpen = ref(false);
const editSaving = ref(false);
const editError = ref('');
const editId = ref(null);
const editForm = reactive({
    assignment_id: '',
    note_date: '',
    start_time: '',
    end_time: '',
    topic: '',
    lesson_points: '',
    notes: '',
});

let filterTimer = null;
let notesSeq = 0;
const expandedNotes = reactive({});

function isExpanded(row) {
    return !!expandedNotes[row.id];
}

function toggleExpanded(row) {
    expandedNotes[row.id] = !expandedNotes[row.id];
}

function noteHasMore(row) {
    const points = String(row.lesson_points || '');
    const lines = points.split(/\r?\n/);
    while (lines.length && lines[lines.length - 1].trim() === '') lines.pop();
    return lines.length > 3 || points.length > 240 || !!String(row.notes || '').trim();
}

function timeRange(a) {
    if (a.start_time && a.end_time) return `${a.start_time}–${a.end_time}`;
    return a.start_time || a.end_time || 'Time TBA';
}

function assignmentLabel(a) {
    const subject = [a.subject_code, a.subject_name].filter(Boolean).join(' ');
    const schedule = [
        a.shift_label ? `${a.shift_label} class` : '',
        a.day_of_week,
        timeRange(a),
        a.room_label || a.room ? `Room ${a.room_label || a.room}` : '',
    ]
        .filter(Boolean)
        .join(' · ');
    const extra = [schedule, a.semester_name].filter(Boolean).join(' · ');
    return `${a.class_name} — ${subject}${extra ? ` (${extra})` : ''}`;
}

function applyShiftTimes(target, assignment) {
    if (!assignment) return;
    if (assignment.study_shift === 'Evening') {
        target.start_time = '17:30';
        target.end_time = '20:30';
        return;
    }
    if (assignment.start_time && assignment.end_time) {
        target.start_time = assignment.start_time;
        target.end_time = assignment.end_time;
        return;
    }
    if (assignment.shift_start_time && assignment.shift_end_time) {
        target.start_time = assignment.shift_start_time;
        target.end_time = assignment.shift_end_time;
    }
}

function onEditAssignmentChange() {
    const chosen = assignments.value.find((a) => String(a.assignment_id) === String(editForm.assignment_id));
    applyShiftTimes(editForm, chosen);
}

async function loadAssignments() {
    try {
        assignments.value = await api.get('/assignments');
    } catch (err) {
        handleError(err);
        assignments.value = [];
    }
}

async function loadNotes() {
    const seq = ++notesSeq;
    loading.value = true;
    try {
        const query = new URLSearchParams();
        if (filters.search.trim()) query.set('search', filters.search.trim());
        if (filters.assignment_id) query.set('assignment_id', filters.assignment_id);
        if (filters.date_from) query.set('date_from', filters.date_from);
        if (filters.date_to) query.set('date_to', filters.date_to);
        const suffix = query.toString() ? `?${query.toString()}` : '';
        const data = await api.get(`/teaching-notes${suffix}`);
        if (seq !== notesSeq) return;
        rows.value = data;
    } catch (err) {
        if (seq !== notesSeq) return;
        handleError(err);
        rows.value = [];
    } finally {
        if (seq === notesSeq) loading.value = false;
    }
}

function scheduleFilterReload() {
    window.clearTimeout(filterTimer);
    filterTimer = window.setTimeout(loadNotes, 250);
}

watch(
    () => [filters.search, filters.assignment_id, filters.date_from, filters.date_to],
    scheduleFilterReload
);

function exportPdf() {
    if (!rows.value.length) {
        toast('Nothing to export.', 'error');
        return;
    }
    exportTeachingNotesPdf(rows.value, { lecturerName: lecturerName.value });
}

function exportDocument() {
    if (!rows.value.length) {
        toast('Nothing to export.', 'error');
        return;
    }
    exportTeachingNotesDocument(rows.value, { lecturerName: lecturerName.value });
    toast('Teaching notes document downloaded.', 'success');
}

function openEdit(row) {
    editId.value = row.id;
    editError.value = '';
    editForm.assignment_id = row.assignment_id ? String(row.assignment_id) : '';
    editForm.note_date = row.note_date;
    editForm.start_time = row.start_time;
    editForm.end_time = row.end_time;
    editForm.topic = row.topic;
    editForm.lesson_points = row.lesson_points;
    editForm.notes = row.notes || '';
    editOpen.value = true;
}

async function saveEdit() {
    editError.value = '';
    if (!editForm.assignment_id || !editForm.note_date || !editForm.start_time || !editForm.end_time || !editForm.topic.trim() || !editForm.lesson_points.trim()) {
        editError.value = 'Please complete the class, date, time, topic, and lesson points.';
        return;
    }
    if (editForm.start_time >= editForm.end_time) {
        editError.value = 'End time must be after start time.';
        return;
    }

    editSaving.value = true;
    try {
        await api.put(`/teaching-notes/${editId.value}`, {
            assignment_id: editForm.assignment_id,
            note_date: editForm.note_date,
            start_time: editForm.start_time,
            end_time: editForm.end_time,
            topic: editForm.topic,
            lesson_points: editForm.lesson_points,
            notes: editForm.notes,
        });
        toast('Teaching note updated.', 'success');
        editOpen.value = false;
        await loadNotes();
    } catch (err) {
        editError.value = err.message || 'Could not update the teaching note.';
    } finally {
        editSaving.value = false;
    }
}

async function removeNote(row) {
    if (!window.confirm('Delete this teaching note permanently?')) return;
    try {
        await api.delete(`/teaching-notes/${row.id}`);
        toast('Teaching note deleted.', 'success');
        await loadNotes();
    } catch (err) {
        handleError(err);
    }
}

onMounted(async () => {
    const params = new URLSearchParams(window.location.search);
    const presetAssignment = params.get('assignment_id');
    if (presetAssignment) {
        filters.assignment_id = presetAssignment;
    }
    await Promise.all([loadAssignments(), loadNotes()]);
});
</script>
