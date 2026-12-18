<template>
    <AppLayout title="Check In">
        <div class="page-head">
            <div>
                <h2>Check In</h2>
                <p class="muted">Self check-in for a lecturer's attendance session.</p>
            </div>
            <div v-if="mode === 'session' && cs" class="date-chip">{{ formatDate(cs.attendance_date) }}</div>
        </div>

        <!-- Loading -->
        <section v-if="mode === 'loading'" class="card checkin-card">
            <div class="loading"><span class="spinner"></span><span>Checking this session…</span></div>
        </section>

        <!-- Code entry -->
        <section v-else-if="mode === 'code'" class="card checkin-card checkin-compact">
            <h3>Enter check-in code</h3>
            <form class="checkin-form" @submit.prevent="submitCode">
                <label class="field">
                    <span>Code</span>
                    <input
                        v-model="codeInput"
                        name="code"
                        maxlength="12"
                        autocomplete="one-time-code"
                        autocapitalize="characters"
                        spellcheck="false"
                        placeholder="e.g. K7M2QX"
                        required
                    />
                </label>
                <button class="btn btn-primary btn-block" type="submit" :disabled="codeChecking">
                    {{ codeChecking ? 'Checking…' : 'Continue' }}
                </button>
            </form>
            <p class="muted small">If you scanned a QR and it did not open, ask your lecturer for the code.</p>
        </section>

        <!-- Error -->
        <section v-else-if="mode === 'error'" class="card checkin-card">
            <div class="checkin-state state-error">
                <div class="state-icon">!</div>
                <h4>Check-in unavailable</h4>
                <p>{{ errorMessage }}</p>
                <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap">
                    <button v-if="query && query.code" class="btn btn-primary" type="button" @click="showCodeEntry('')">
                        Enter a different code
                    </button>
                    <button class="btn btn-ghost" type="button" @click="showCodeEntry('')">Enter code manually</button>
                </div>
            </div>
        </section>

        <!-- Session -->
        <section v-else-if="mode === 'session' && data" class="card checkin-card">
            <div class="checkin-top">
                <div class="checkin-icon">&#10003;</div>
                <div>
                    <h3>{{ cs.subject_code ? cs.subject_code + ' · ' + cs.subject_name : cs.subject_name }}</h3>
                    <p class="muted small">{{ cs.class_name }} · Session: {{ cs.session }}</p>
                    <p class="muted small">Lecturer: {{ cs.lecturer_name || '—' }}</p>
                    <p class="muted small">
                        <span class="badge" :class="'badge-' + String(cs.status || '').toLowerCase()">{{ cs.status }}</span>
                        <template v-if="cs.status === 'Open'"> · closes in {{ remaining }}</template>
                    </p>
                </div>
            </div>

            <div class="checkin-student">
                <div class="avatar">{{ String(student.full_name || '?').charAt(0).toUpperCase() }}</div>
                <div>
                    <strong>{{ student.full_name || '' }}</strong>
                    <span class="muted small">{{ student.student_code || '' }}</span>
                </div>
            </div>

            <!-- Already recorded -->
            <div v-if="data.already_recorded" class="checkin-state state-ok">
                <div class="state-icon">&#10003;</div>
                <h4>Already recorded</h4>
                <p>Attendance already exists for you in this session.</p>
            </div>

            <!-- Approved -->
            <div v-else-if="request && request.status === 'Approved'" class="checkin-state state-ok">
                <div class="state-icon">&#10003;</div>
                <h4>Attendance recorded</h4>
                <p>Your lecturer approved this check-in.</p>
                <p v-if="Number(request.late_minutes) > 0" class="muted small">
                    Recorded as <strong>Late ({{ Number(request.late_minutes) }} min)</strong>.
                </p>
            </div>

            <!-- Rejected -->
            <div v-else-if="request && request.status === 'Rejected'" class="checkin-state state-error">
                <div class="state-icon">!</div>
                <h4>Check-in rejected</h4>
                <p>Your lecturer did not approve this request.</p>
            </div>

            <!-- Pending -->
            <div v-else-if="request && request.status === 'Pending'" class="checkin-state state-pending">
                <div class="state-icon"><span class="spinner"></span></div>
                <h4>Waiting for approval</h4>
                <p>Your request was sent. Keep this page open — it updates automatically.</p>
                <p v-if="Number(request.late_minutes) > 0" class="muted small">
                    You are <strong>{{ Number(request.late_minutes) }} min late</strong> (evening class started 5:30 PM).
                </p>
                <button class="btn btn-ghost" type="button" @click="refreshSession">Refresh status</button>
            </div>

            <!-- Confirm -->
            <div v-else class="checkin-confirm">
                <label class="field">
                    <span>Note for the lecturer (optional)</span>
                    <input v-model="note" maxlength="120" placeholder="e.g. Arrived late" />
                </label>
                <button class="btn btn-primary btn-block" type="button" :disabled="submitting" @click="confirmCheckin">
                    {{ submitting ? 'Submitting…' : 'Confirm attendance' }}
                </button>
                <p class="muted small">Your lecturer still needs to approve this check-in.</p>
            </div>
        </section>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { api } from '../lib/api.js';
import { formatDate, handleError, toast } from '../lib/ui.js';

const props = defineProps({
    token: { type: String, default: null },
    code: { type: String, default: null },
});

const mode = ref('loading'); // loading | code | error | session
const data = ref(null);
const query = ref(null);
const errorMessage = ref('');
const codeInput = ref('');
const codeChecking = ref(false);
const note = ref('');
const submitting = ref(false);
const remaining = ref('');

let pollTimer = null;
let tickTimer = null;

const cs = computed(() => data.value?.checkin_session || null);
const student = computed(() => data.value?.student || {});
const request = computed(() => data.value?.request || null);

function stopTimers() {
    if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
    }
    if (tickTimer) {
        clearInterval(tickTimer);
        tickTimer = null;
    }
}

function stopPolling() {
    if (pollTimer) {
        clearTimeout(pollTimer);
        pollTimer = null;
    }
}

function updateRemaining() {
    const expires = cs.value?.expires_at;
    if (!expires) {
        remaining.value = '';
        return;
    }
    const ms = new Date(expires).getTime() - Date.now();
    if (!(ms > 0)) {
        remaining.value = 'expired';
        return;
    }
    const total = Math.floor(ms / 1000);
    const m = Math.floor(total / 60);
    const s = total % 60;
    remaining.value = m + ':' + String(s).padStart(2, '0');
}

function startTicker() {
    if (tickTimer) clearInterval(tickTimer);
    updateRemaining();
    tickTimer = setInterval(updateRemaining, 1000);
}

async function load(q, silent = false) {
    stopPolling();
    query.value = q;
    if (!silent) {
        mode.value = 'loading';
        errorMessage.value = '';
    }
    try {
        const res = await api.get('/checkin/session', q);
        data.value = res;
        mode.value = 'session';
        if (!tickTimer) startTicker();
        updateRemaining();
        if (res.request && res.request.status === 'Pending') {
            schedulePoll();
        }
    } catch (err) {
        if (['CHECKIN_NOT_FOUND', 'CHECKIN_CLOSED', 'NOT_IN_CLASS', 'FORBIDDEN', 'CHECKIN_REJECTED'].includes(err.code)) {
            stopTimers();
            errorMessage.value = err.message;
            mode.value = 'error';
        } else if (silent) {
            schedulePoll();
        } else {
            handleError(err);
            stopTimers();
            errorMessage.value = 'Unable to reach the check-in service. Please try again.';
            mode.value = 'error';
        }
    }
}

function schedulePoll() {
    stopPolling();
    pollTimer = setTimeout(() => {
        pollTimer = null;
        if (mode.value !== 'session' || !query.value) return;
        load(query.value, true);
    }, 6000);
}

function showCodeEntry(value = '') {
    stopTimers();
    codeInput.value = value;
    errorMessage.value = '';
    data.value = null;
    query.value = null;
    mode.value = 'code';
}

function submitCode() {
    const code = String(codeInput.value || '').trim().toUpperCase();
    if (!code) return;
    codeChecking.value = true;
    load({ code }).finally(() => {
        codeChecking.value = false;
    });
}

function refreshSession() {
    if (!query.value) return;
    load(query.value);
}

async function confirmCheckin() {
    if (submitting.value || !query.value) return;
    submitting.value = true;
    try {
        const result = await api.post('/checkin/submit', { ...query.value, note: note.value.trim() });
        if (result.status === 'Rejected') {
            toast('Your check-in was rejected.', 'error');
        } else if (result.status === 'Pending') {
            toast('Check-in sent. Waiting for your lecturer to approve.', 'success');
        } else {
            toast('Attendance recorded.', 'success');
        }
        await load(query.value);
    } catch (err) {
        if (err.code === 'CHECKIN_CLOSED' || err.code === 'CHECKIN_REJECTED') {
            stopTimers();
            errorMessage.value = err.message;
            mode.value = 'error';
        } else {
            handleError(err);
        }
    } finally {
        submitting.value = false;
    }
}

function startFromProps() {
    note.value = '';
    if (props.token) {
        load({ token: props.token });
    } else if (props.code) {
        load({ code: props.code });
    } else {
        showCodeEntry('');
    }
}

onMounted(startFromProps);

watch(
    () => [props.token, props.code],
    () => {
        if (props.token || props.code) startFromProps();
    }
);

onUnmounted(() => stopTimers());
</script>
