<template>
    <AppLayout title="Dashboard">
        <div class="page-head">
            <div>
                <h2>Welcome, {{ fullName }}</h2>
                <p class="muted">Here is the attendance overview{{ role === 'Lecturer' ? ' for your classes' : '' }}.</p>
            </div>
            <div class="date-chip">{{ formatDate(todayDate) }}</div>
        </div>

        <section class="stat-grid">
            <div v-for="card in statCards" :key="card.label" class="stat-card" :class="'tone-' + card.tone">
                <span class="stat-label">{{ card.label }}</span>
                <span class="stat-value">{{ card.value }}</span>
            </div>
        </section>

        <div class="two-col">
            <section class="card">
                <div class="card-head">
                    <h3>Today's attendance</h3>
                    <span class="muted small">{{ todaySummary.total || 0 }} record(s) — {{ sessionsMarked }} session(s)</span>
                </div>
                <div class="summary-grid">
                    <div class="summary-tile tile-present"><span class="summary-value">{{ todaySummary.present || 0 }}</span><span class="summary-label">Present</span></div>
                    <div class="summary-tile tile-absent"><span class="summary-value">{{ todaySummary.absent || 0 }}</span><span class="summary-label">Absent</span></div>
                    <div class="summary-tile tile-late"><span class="summary-value">{{ todaySummary.late || 0 }}</span><span class="summary-label">Late</span></div>
                    <div class="summary-tile tile-excused"><span class="summary-value">{{ todaySummary.excused || 0 }}</span><span class="summary-label">Excused</span></div>
                </div>
                <div class="progress-track" title="Attendance rate today">
                    <div class="progress-fill" :style="{ width: (todaySummary.rate || 0) + '%' }"></div>
                </div>
                <p class="muted small">Attendance rate today: <strong>{{ pct(todaySummary.rate || 0) }}</strong> (Present + Late / Total)</p>
            </section>

            <section class="card">
                <div class="card-head"><h3>Attendance by subject</h3></div>
                <div v-if="subjects.length" class="bar-list">
                    <div v-for="(s, i) in subjects" :key="i" class="bar-row">
                        <div class="bar-meta">
                            <span class="bar-name" :title="s.subject_name">{{ s.subject_name }}</span>
                            <span class="bar-value">{{ pct(s.rate) }}</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" :class="rateClass(s.rate)" :style="{ width: s.rate + '%' }"></div>
                        </div>
                        <span class="bar-sub">{{ s.class_name }} — {{ s.attended }}/{{ s.total }}</span>
                    </div>
                </div>
                <div v-else-if="loading" class="loading"><span class="spinner"></span><span>Loading subjects…</span></div>
                <div v-else class="empty-state"><p>No attendance data yet.</p></div>
            </section>
        </div>

        <section class="card">
            <div class="card-head"><h3>Recent attendance records</h3></div>
            <div v-if="recent.length" class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th><th>Student</th><th>Subject</th><th>Class</th><th>Status</th><th>Session</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in recent" :key="r.attendance_id">
                            <td>{{ formatDate(r.attendance_date) }}</td>
                            <td><span class="strong">{{ r.student_name }}</span><br /><span class="muted small">{{ r.student_code }}</span></td>
                            <td>{{ r.subject_name }}</td>
                            <td>{{ r.class_name }}</td>
                            <td><span class="badge" :class="'badge-' + statusClass(r.status)">{{ r.status }}</span></td>
                            <td>{{ r.session }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else-if="loading" class="loading"><span class="spinner"></span><span>Loading recent records…</span></div>
            <div v-else class="empty-state">
                <p>No attendance recorded yet.</p>
                <small>Head to "Mark Attendance" to get started.</small>
            </div>
        </section>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import { api } from '../lib/api.js';
import { formatDate, pct, rateClass, statusClass, todayStr, handleError } from '../lib/ui.js';

const page = usePage();
const authUser = computed(() => page.props.auth?.user || {});
const loading = ref(true);
const data = ref(null);

const fullName = computed(() => data.value?.full_name || authUser.value.full_name || authUser.value.username || '');
const role = computed(() => data.value?.role || authUser.value.role || '');
const todayDate = computed(() => data.value?.today?.date || todayStr());
const todaySummary = computed(() => data.value?.today?.summary || { total: 0, present: 0, absent: 0, late: 0, excused: 0, rate: 0 });
const sessionsMarked = computed(() => data.value?.today?.sessions_marked || 0);
const subjects = computed(() => data.value?.attendance_by_subject || []);
const recent = computed(() => data.value?.recent_records || []);

const statCards = computed(() => {
    const c = data.value?.counts || {};
    return [
        { label: 'Students', value: c.students || 0, tone: 'blue' },
        { label: 'Majors', value: c.majors || 0, tone: 'indigo' },
        { label: 'Subjects', value: c.subjects || 0, tone: 'teal' },
        { label: 'Lecturers', value: c.lecturers || 0, tone: 'amber' },
        { label: 'Classes', value: c.classes || 0, tone: 'rose' },
        { label: 'Assignments', value: c.assignments || 0, tone: 'slate' },
    ];
});

onMounted(async () => {
    try {
        data.value = await api.get('/dashboard');
    } catch (err) {
        handleError(err);
    } finally {
        loading.value = false;
    }
});
</script>
