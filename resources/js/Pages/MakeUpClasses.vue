<template>
    <AppLayout title="Make-up Classes">
        <div class="page-head">
            <div>
                <h2>Make-up Classes</h2>
                <p class="muted">
                    {{ isAdmin
                        ? 'Review and approve make-up class requests submitted by lecturers.'
                        : 'Request a make-up class and follow its approval status.' }}
                </p>
            </div>
            <div class="date-chip">{{ pendingCount }} pending</div>
        </div>

        <section v-if="isLecturer" class="card">
            <div class="card-head">
                <h3>Request a make-up class</h3>
                <span class="muted small">Approval is required before attendance can be recorded.</span>
            </div>

            <div v-if="!assignments.length && !loading" class="empty-state">
                <p>No subjects are assigned to you yet.</p>
                <small>Ask an administrator to assign classes and subjects.</small>
            </div>

            <form v-else @submit.prevent="submitRequest">
                <div class="filter-grid">
                    <label class="field">
                        <span>Proposed date</span>
                        <input v-model="form.proposed_date" type="date" :min="today" @change="scheduleAvailabilityCheck" />
                    </label>
                    <label class="field">
                        <span>Start time</span>
                        <input v-model="form.start_time" type="time" @change="scheduleAvailabilityCheck" />
                    </label>
                    <label class="field">
                        <span>End time</span>
                        <input v-model="form.end_time" type="time" @change="scheduleAvailabilityCheck" />
                    </label>

                    <div v-if="availabilityMessage" class="makeup-notice" :class="{ 'makeup-notice-error': availabilityError }" style="grid-column: 1 / -1">
                        <span v-if="availabilityLoading">Checking teacher, class, and room availability…</span>
                        <span v-else>{{ availabilityMessage }}</span>
                    </div>

                    <label class="field" style="grid-column: 1 / -1">
                        <span>Class &amp; subject</span>
                        <select v-model="form.assignment_id" :disabled="availabilityLoading" @change="onAssignmentChange">
                            <option value="">
                                {{ availability ? 'Select an available class and subject' : 'Select class and subject' }}
                            </option>
                            <option
                                v-for="a in suggestedAssignments"
                                :key="a.assignment_id"
                                :value="String(a.assignment_id)"
                                :disabled="a.available === false"
                            >
                                {{ assignmentLabel(a) }}{{ a.available === false ? ' — unavailable: ' + a.reason : '' }}
                            </option>
                        </select>
                    </label>
                    <label class="field">
                        <span>Room (optional)</span>
                        <select v-model="form.room_id" :disabled="availabilityLoading">
                            <option value="" :disabled="regularRoomUnavailable">{{ regularRoomOptionLabel }}</option>
                            <option
                                v-for="room in suggestedRooms"
                                :key="room.id"
                                :value="String(room.id)"
                                :disabled="room.available === false"
                            >
                                {{ roomOptionLabel(room) }}
                            </option>
                        </select>
                    </label>
                    <label class="field" style="grid-column: 1 / -1">
                        <span>Reason</span>
                        <textarea
                            v-model="form.reason"
                            rows="3"
                            maxlength="2000"
                            placeholder="Explain why this class needs a make-up session"
                        ></textarea>
                    </label>
                </div>
                <div class="form-error" role="alert">{{ formError }}</div>
                <div class="sheet-footer">
                    <span class="muted small">
                        Choose the date and time first. Available classes and rooms are suggested automatically; overlapping times for teacher, class, or room are blocked.
                    </span>
                    <button class="btn btn-primary" type="submit" :disabled="submitting || availabilityLoading">
                        {{ submitting ? 'Submitting…' : 'Submit request' }}
                    </button>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h3>Requests <span class="muted small">({{ rows.length }})</span></h3>
                <select v-model="statusFilter" class="inline-select">
                    <option value="">All statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </div>

            <div class="tabs">
                <button class="tab" type="button" :class="{ active: timeFilter === 'upcoming' }" @click="timeFilter = 'upcoming'">
                    Upcoming ({{ upcomingCount }})
                </button>
                <button class="tab" type="button" :class="{ active: timeFilter === 'past' }" @click="timeFilter = 'past'">
                    Past ({{ pastCount }})
                </button>
                <button class="tab" type="button" :class="{ active: timeFilter === 'all' }" @click="timeFilter = 'all'">
                    All ({{ rows.length }})
                </button>
            </div>

            <div v-if="loading && !rows.length" class="loading">
                <span class="spinner"></span><span>Loading make-up class requests…</span>
            </div>

            <div v-else-if="!filteredRows.length" class="empty-state">
                <p>No make-up class requests found.</p>
                <small v-if="isLecturer">Submit a request above to get started.</small>
                <small v-else>Try changing the status or time filter.</small>
            </div>

            <div v-else class="request-list">
                <article v-for="r in filteredRows" :key="r.id" class="request-item">
                    <div class="request-main">
                        <div class="request-title">
                            <strong>{{ r.subject_code ? r.subject_code + ' · ' : '' }}{{ r.subject_name }}</strong>
                            <span class="badge" :class="'badge-' + statusClass(r.status)">{{ r.status }}</span>
                        </div>
                        <p class="muted small">
                            {{ r.class_name }}<template v-if="r.major_name"> · {{ r.major_name }}</template><template v-if="r.year_label"> · {{ r.year_label }}</template>
                        </p>
                        <p class="request-when">
                            {{ formatDate(r.proposed_date) }} · {{ r.start_time }}–{{ r.end_time }}
                            <span v-if="r.room" class="room-chip">Room {{ r.room_label || r.room }}</span>
                            <span v-if="r.is_upcoming" class="pill pill-rate">Upcoming</span>
                            <span v-else class="pill pill-muted">Past</span>
                        </p>
                        <p v-if="isAdmin" class="muted small">
                            Lecturer: {{ r.lecturer_name || '—' }} · Requested by {{ r.requested_by_name || '—' }}
                        </p>
                        <p class="request-reason">{{ r.reason }}</p>
                        <p v-if="r.decided_at" class="muted small">
                            Decided by {{ r.decided_by_name || '—' }} on {{ formatWhen(r.decided_at) }}<template v-if="r.decision_note"> — {{ r.decision_note }}</template>
                        </p>
                    </div>

                    <div class="request-actions">
                        <template v-if="isAdmin && r.status === 'Pending'">
                            <input v-model="decisionNotes[r.id]" class="note-input" placeholder="Optional decision note" />
                            <div class="request-buttons">
                                <button
                                    class="btn btn-primary btn-sm"
                                    type="button"
                                    :disabled="!!busy[r.id]"
                                    @click="decide(r, 'approve')"
                                >
                                    Approve
                                </button>
                                <button
                                    class="btn btn-danger-ghost btn-sm"
                                    type="button"
                                    :disabled="!!busy[r.id]"
                                    @click="decide(r, 'reject')"
                                >
                                    Reject
                                </button>
                            </div>
                        </template>
                        <a v-if="r.status === 'Approved'" class="btn btn-primary btn-sm" :href="attendanceLink(r)">
                            Mark attendance
                        </a>
                    </div>
                </article>
            </div>
        </section>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import { api } from '../lib/api.js';
import { formatDate, formatWhen, handleError, statusClass, toast, todayStr } from '../lib/ui.js';

const page = usePage();
const role = computed(() => page.props.auth?.user?.role || '');
const isAdmin = computed(() => role.value === 'Admin');
const isLecturer = computed(() => role.value === 'Lecturer');
const today = todayStr();

const loading = ref(true);
const rows = ref([]);
const assignments = ref([]);
const rooms = ref([]);
const statusFilter = ref('');
const timeFilter = ref('upcoming');
const decisionNotes = reactive({});
const busy = reactive({});

const form = reactive({
    assignment_id: '',
    room_id: '',
    proposed_date: '',
    start_time: '',
    end_time: '',
    reason: '',
});
const formError = ref('');
const submitting = ref(false);

const availability = ref(null);
const availabilityLoading = ref(false);
const availabilityError = ref(false);
const availabilityMessage = ref('');
let availabilitySeq = 0;
let availabilityTimer = null;

const suggestedAssignments = computed(() => {
    if (availability.value) return availability.value.assignments;
    return assignments.value.map((a) => ({ ...a, available: true, reason: '' }));
});

const suggestedRooms = computed(() => {
    if (availability.value) return availability.value.rooms;
    return rooms.value.map((r) => ({ ...r, available: true, reason: '' }));
});

const selectedAssignment = computed(
    () => suggestedAssignments.value.find((a) => String(a.assignment_id) === String(form.assignment_id)) || null
);

const regularRoomUnavailable = computed(() => {
    if (!availability.value || !selectedAssignment.value) return false;
    return selectedAssignment.value.regular_room_available === false;
});

const regularRoomOptionLabel = computed(() => {
    if (!availability.value || !selectedAssignment.value) return 'Use regular class room';
    const chosen = selectedAssignment.value;
    if (chosen.regular_room_available === false) {
        return `Regular room unavailable (${chosen.regular_room_reason || 'occupied'}) — choose another room`;
    }
    return chosen.room_label ? `Use regular class room (${chosen.room_label})` : 'Use regular class room';
});

const pendingCount = computed(() => rows.value.filter((r) => r.status === 'Pending').length);
const upcomingCount = computed(() => rows.value.filter((r) => r.is_upcoming).length);
const pastCount = computed(() => rows.value.filter((r) => !r.is_upcoming).length);

const filteredRows = computed(() =>
    rows.value.filter((r) => {
        if (statusFilter.value && r.status !== statusFilter.value) return false;
        if (timeFilter.value === 'upcoming') return !!r.is_upcoming;
        if (timeFilter.value === 'past') return !r.is_upcoming;
        return true;
    })
);

function assignmentLabel(a) {
    const subject = [a.subject_code, a.subject_name].filter(Boolean).join(' ');
    const schedule = [
        a.shift_label ? `${a.shift_label} class` : '',
        a.day_of_week,
        a.start_time && a.end_time ? `${a.start_time}–${a.end_time}` : '',
        a.room_label || a.room ? `Room ${a.room_label || a.room}` : '',
    ]
        .filter(Boolean)
        .join(' · ');
    const extra = [schedule, a.semester_name].filter(Boolean).join(' · ');
    return `${a.class_name} — ${subject}${extra ? ` (${extra})` : ''}`;
}

function roomOptionLabel(room) {
    const base = `${room.label || room.code}${room.building ? ' · ' + room.building : ''}`;
    if (room.available === false) return `${base} — ${room.reason || 'unavailable'}`;
    return base;
}

function scheduleAvailabilityCheck() {
    window.clearTimeout(availabilityTimer);
    availabilityTimer = window.setTimeout(checkAvailability, 250);
}

async function checkAvailability() {
    const date = form.proposed_date;
    const start = form.start_time;
    const end = form.end_time;

    if (!date || !start || !end) {
        availability.value = null;
        availabilityLoading.value = false;
        availabilityError.value = false;
        availabilityMessage.value = '';
        return;
    }
    if (start >= end) {
        availability.value = null;
        availabilityLoading.value = false;
        availabilityError.value = true;
        availabilityMessage.value = 'End time must be after start time.';
        return;
    }

    const seq = ++availabilitySeq;
    availabilityLoading.value = true;
    availabilityError.value = false;
    try {
        const query = new URLSearchParams({ date, start_time: start, end_time: end });
        const data = await api.get(`/makeup-classes/availability?${query.toString()}`);
        if (seq !== availabilitySeq) return;
        applyAvailability(data);
    } catch (err) {
        if (seq !== availabilitySeq) return;
        availability.value = null;
        availabilityError.value = true;
        availabilityMessage.value = err.message || 'Could not check availability for this time.';
    } finally {
        if (seq === availabilitySeq) availabilityLoading.value = false;
    }
}

function applyAvailability(data) {
    availability.value = data;
    const availableCount = data.assignments.filter((a) => a.available !== false).length;
    const roomCount = data.rooms.filter((r) => r.available !== false).length;
    const messages = [
        `${data.day_of_week} ${data.start_time}–${data.end_time}: ${availableCount} available class${availableCount === 1 ? '' : 'es'}, ${roomCount} available room${roomCount === 1 ? '' : 's'}.`,
    ];

    if (form.assignment_id) {
        const chosen = data.assignments.find((a) => String(a.assignment_id) === String(form.assignment_id));
        if (chosen && chosen.available === false) {
            form.assignment_id = '';
            form.room_id = '';
            messages.push(`The previously selected class is unavailable: ${chosen.reason}`);
        }
    }

    if (form.room_id) {
        const room = data.rooms.find((r) => String(r.id) === String(form.room_id));
        if (room && room.available === false) {
            form.room_id = '';
            messages.push(`Room ${room.label || room.code} is unavailable: ${room.reason}`);
        }
    }

    if (availableCount === 0 && data.assignments.length) {
        const reasons = [...new Set(data.assignments.map((a) => a.reason).filter(Boolean))];
        if (reasons.length) messages.push(reasons.slice(0, 2).join(' '));
    }

    availabilityError.value = availableCount === 0;
    availabilityMessage.value = messages.join(' ');
}

function onAssignmentChange() {
    const chosen = suggestedAssignments.value.find((a) => String(a.assignment_id) === String(form.assignment_id));
    if (!chosen) return;

    if (!availability.value) {
        if (chosen.room_id) form.room_id = String(chosen.room_id);
        return;
    }

    const regular = chosen.room_id
        ? availability.value.rooms.find((r) => String(r.id) === String(chosen.room_id))
        : null;
    if (regular && regular.available !== false) {
        form.room_id = String(chosen.room_id);
        return;
    }

    const fallback = availability.value.rooms.find((r) => r.available !== false);
    form.room_id = fallback ? String(fallback.id) : '';
}

watch(
    () => [form.proposed_date, form.start_time, form.end_time],
    () => {
        scheduleAvailabilityCheck();
    }
);

function attendanceLink(r) {
    const params = new URLSearchParams({
        assignment_id: String(r.assignment_id),
        date: r.proposed_date,
        session: r.session,
        makeup_class_id: String(r.id),
        makeup_label: `${r.subject_code ? r.subject_code + ' · ' : ''}${r.subject_name} — ${r.class_name}`,
    });
    return '/attendance?' + params.toString();
}

async function loadRows() {
    loading.value = true;
    try {
        rows.value = await api.get('/makeup-classes');
    } catch (err) {
        handleError(err);
        rows.value = [];
    } finally {
        loading.value = false;
    }
}

async function loadAssignments() {
    if (!isLecturer.value) return;
    try {
        const [assignmentRows, roomRows] = await Promise.all([api.get('/assignments'), api.get('/rooms')]);
        assignments.value = assignmentRows;
        rooms.value = roomRows;
    } catch (err) {
        handleError(err);
        assignments.value = [];
        rooms.value = [];
    }
}

async function submitRequest() {
    formError.value = '';
    if (!form.assignment_id || !form.proposed_date || !form.start_time || !form.end_time || !form.reason.trim()) {
        formError.value = 'Please choose a class and subject, date, start and end time, and provide a reason.';
        return;
    }
    if (form.start_time >= form.end_time) {
        formError.value = 'End time must be after start time.';
        return;
    }
    if (availabilityLoading.value) {
        formError.value = 'Still checking availability. Please wait a moment.';
        return;
    }
    if (availability.value && selectedAssignment.value && selectedAssignment.value.available === false) {
        formError.value = 'Selected class is not available at this time: ' + selectedAssignment.value.reason;
        return;
    }
    if (regularRoomUnavailable.value && !form.room_id) {
        formError.value = 'The regular room is unavailable at this time. Please choose another available room.';
        return;
    }
    if (availability.value && form.room_id) {
        const room = availability.value.rooms.find((r) => String(r.id) === String(form.room_id));
        if (room && room.available === false) {
            formError.value = 'Selected room is not available at this time: ' + room.reason;
            return;
        }
    }

    submitting.value = true;
    try {
        await api.post('/makeup-classes', {
            assignment_id: form.assignment_id,
            room_id: form.room_id || null,
            proposed_date: form.proposed_date,
            start_time: form.start_time,
            end_time: form.end_time,
            reason: form.reason,
        });
        toast('Make-up class request submitted for approval.', 'success');
        form.assignment_id = '';
        form.room_id = '';
        form.proposed_date = '';
        form.start_time = '';
        form.end_time = '';
        form.reason = '';
        availability.value = null;
        availabilityMessage.value = '';
        timeFilter.value = 'upcoming';
        await loadRows();
    } catch (err) {
        formError.value = err.message || 'Could not submit the request.';
    } finally {
        submitting.value = false;
    }
}

async function decide(row, decision) {
    if (busy[row.id]) return;
    if (decision === 'reject' && !window.confirm('Reject this make-up class request?')) return;

    busy[row.id] = true;
    try {
        const result = await api.post(`/makeup-classes/${row.id}/decide`, {
            decision,
            note: decisionNotes[row.id] || '',
        });
        if (result.updated === false) {
            toast(result.message || 'This request has already been decided.', 'info');
        } else {
            toast(decision === 'approve' ? 'Make-up class approved.' : 'Make-up class rejected.', 'success');
        }
        delete decisionNotes[row.id];
        await loadRows();
    } catch (err) {
        handleError(err);
    } finally {
        delete busy[row.id];
    }
}

onMounted(async () => {
    await Promise.all([loadRows(), loadAssignments()]);
});
</script>
