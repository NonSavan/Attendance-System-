<template>
    <AppLayout title="My Attendance">
        <div class="page-head">
            <div>
                <h2 :class="{ 'khmer-name': student.full_name_kh }">{{ student.full_name_kh || student.full_name || fullName }}</h2>
                <p v-if="student.full_name_kh" class="muted small">{{ student.full_name || fullName }}</p>
                <p class="muted">
                    {{ student.student_code || '—' }}<template v-if="student.class_name"> — {{ student.class_name }}</template>
                </p>
            </div>
            <div class="date-chip">Attendance overview</div>
        </div>

        <section class="stat-grid">
            <div class="stat-card tone-blue"><span class="stat-label">Overall rate</span><span class="stat-value">{{ pct(overall.rate || 0) }}</span></div>
            <div class="stat-card tone-teal"><span class="stat-label">Present</span><span class="stat-value">{{ overall.present || 0 }}</span></div>
            <div class="stat-card tone-rose"><span class="stat-label">Absent</span><span class="stat-value">{{ overall.absent || 0 }}</span></div>
            <div class="stat-card tone-amber"><span class="stat-label">Late</span><span class="stat-value">{{ overall.late || 0 }}</span></div>
            <div class="stat-card tone-indigo"><span class="stat-label">Excused</span><span class="stat-value">{{ overall.excused || 0 }}</span></div>
            <div class="stat-card tone-slate"><span class="stat-label">Records</span><span class="stat-value">{{ overall.total || 0 }}</span></div>
        </section>

        <section class="card">
            <div class="card-head"><h3>Attendance by subject</h3></div>
            <div v-if="subjects.length" class="bar-list">
                <div v-for="(r, i) in subjects" :key="i" class="bar-row">
                    <div class="bar-meta">
                        <span class="bar-name">{{ r.subject_name }}</span>
                        <span class="bar-value">{{ pct(r.rate) }}</span>
                    </div>
                    <div class="bar-track"><div class="bar-fill" :class="rateClass(r.rate)" :style="{ width: r.rate + '%' }"></div></div>
                    <span class="bar-sub">{{ r.subject_code }} — {{ r.present }} present — {{ r.absent }} absent — {{ r.late }} late — {{ r.excused }} excused</span>
                </div>
            </div>
            <div v-else-if="loading" class="loading"><span class="spinner"></span><span>Loading subjects…</span></div>
            <div v-else class="empty-state"><p>No attendance recorded yet.</p></div>
        </section>

        <section class="card">
            <div class="card-head"><h3>Attendance history</h3></div>
            <div v-if="history.length" class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Date</th><th>Subject</th><th>Session</th><th>Status</th><th>Notes</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in history" :key="r.attendance_id">
                            <td>{{ formatDate(r.attendance_date) }}</td>
                            <td>{{ r.subject_name }}</td>
                            <td>{{ r.session }}</td>
                            <td>
                                <span class="badge" :class="'badge-' + statusClass(r.status)">{{ r.status }}</span>
                                <template v-if="Number(r.late_minutes) > 0"><br /><span class="muted small">{{ Number(r.late_minutes) }} min late</span></template>
                            </td>
                            <td class="muted">{{ r.notes || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else-if="loading" class="loading"><span class="spinner"></span><span>Loading history…</span></div>
            <div v-else class="empty-state"><p>No attendance history yet.</p></div>
        </section>
    </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import { api } from '../lib/api.js';
import { formatDate, pct, rateClass, statusClass, handleError } from '../lib/ui.js';

const page = usePage();
const authUser = computed(() => page.props.auth?.user || {});
const fullName = computed(() => authUser.value.full_name || authUser.value.username || '');

const loading = ref(true);
const data = ref(null);

const student = computed(() => data.value?.student || {
    full_name: fullName.value,
    student_code: authUser.value.username || '',
    class_name: '',
});
const overall = computed(() => data.value?.overall || { total: 0, present: 0, absent: 0, late: 0, excused: 0, rate: 0 });
const subjects = computed(() => data.value?.subjects || []);
const history = computed(() => data.value?.history || []);

onMounted(async () => {
    try {
        data.value = await api.get('/attendance/student');
    } catch (err) {
        handleError(err);
    } finally {
        loading.value = false;
    }
});
</script>
