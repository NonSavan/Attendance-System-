<template>
    <AppLayout title="My Classes">
        <div class="page-head">
            <div>
                <h2>My Classes</h2>
                <p class="muted">Your teaching schedule with subject, day, time, and room. Open a class to see enrolled students.</p>
            </div>
            <div class="date-chip">{{ classes.length }} class{{ classes.length === 1 ? '' : 'es' }}</div>
        </div>

        <section v-if="loading" class="card">
            <div class="loading"><span class="spinner"></span><span>Loading your classes…</span></div>
        </section>

        <section v-else-if="!classes.length" class="card">
            <div class="empty-state">
                <p>No classes are assigned to you yet.</p>
                <small>Ask an administrator to assign classes, subjects, and room schedules.</small>
            </div>
        </section>

        <div v-else class="class-grid">
            <section v-for="c in classes" :key="c.class_id" class="card class-card">
                <div class="card-head class-card-head">
                    <div>
                        <h3>{{ c.name }}</h3>
                        <p class="muted small">
                            {{ c.major_name }}<template v-if="c.year_label"> · {{ c.year_label }}</template>
                        </p>
                    </div>
                    <span class="badge badge-approved">{{ c.student_count }} students</span>
                    <span v-if="c.shift_label" class="badge badge-muted">{{ c.shift_label }} class</span>
                </div>
                <p v-if="c.description" class="muted small class-desc">{{ c.description }}</p>

                <div v-if="c.assignments.length" class="class-schedule">
                    <div v-for="a in c.assignments" :key="a.assignment_id" class="schedule-row">
                        <div class="schedule-main">
                            <span class="strong">
                                {{ a.subject_code ? a.subject_code + ' · ' : '' }}{{ a.subject_name }}
                            </span>
                            <span class="muted small">
                                {{ a.day_of_week || 'Day not set' }} · {{ timeRange(a) }}
                            </span>
                        </div>
                        <span class="room-chip">{{ a.room_label || a.room ? 'Room ' + (a.room_label || a.room) : 'Room TBA' }}</span>
                    </div>
                </div>
                <div v-else class="class-subjects">
                    <span v-for="s in c.subjects" :key="s.assignment_id" class="pill pill-muted">
                        {{ s.subject_code ? s.subject_code + ' · ' : '' }}{{ s.subject_name }}
                    </span>
                </div>

                <div class="class-card-actions">
                    <button class="btn btn-primary btn-sm" type="button" @click="openClass(c)">View class &amp; students</button>
                    <a v-if="c.assignments.length" class="btn btn-ghost btn-sm" :href="attendanceLink(c.assignments[0])">
                        Mark attendance
                    </a>
                </div>
            </section>
        </div>

        <Modal v-if="detailOpen" :title="detail?.class?.name || 'Class details'" :wide="true" @close="closeDetail">
            <div v-if="detailLoading" class="loading"><span class="spinner"></span><span>Loading class…</span></div>
            <template v-else-if="detail">
                <div class="class-detail-meta">
                    <div class="profile-row"><span>Major</span><strong>{{ detail.class.major_name || '—' }}</strong></div>
                    <div class="profile-row"><span>Academic year</span><strong>{{ detail.class.year_label || '—' }}</strong></div>
                    <div class="profile-row">
                        <span>Study class</span>
                        <strong>{{ detail.class.shift_label || 'Morning' }} class</strong>
                    </div>
                    <div class="profile-row"><span>Students</span><strong>{{ detail.class.student_count }}</strong></div>
                    <div v-if="detail.class.description" class="profile-row">
                        <span>Description</span><strong>{{ detail.class.description }}</strong>
                    </div>
                </div>

                <h4 class="detail-heading">Teaching schedule</h4>
                <div v-if="detail.assignments.length" class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Room</th>
                                <th>Semester</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="a in detail.assignments" :key="a.assignment_id">
                                <td>
                                    <span class="strong">
                                        {{ a.subject_code ? a.subject_code + ' · ' : '' }}{{ a.subject_name }}
                                    </span>
                                </td>
                                <td>{{ a.day_of_week || '—' }}</td>
                                <td>{{ timeRange(a) }}</td>
                                <td>
                                    <span v-if="a.room_label || a.room" class="room-chip">{{ a.room_label || a.room }}</span>
                                    <span v-else class="muted">TBA</span>
                                </td>
                                <td>{{ a.semester_name || '—' }}</td>
                                <td class="row-actions">
                                    <a class="btn btn-sm btn-primary" :href="attendanceLink(a)">Mark attendance</a>
                                    <a class="btn btn-sm btn-ghost" :href="notesLink(a)">Notes</a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="empty-state"><p>No subjects assigned for this class.</p></div>

                <h4 class="detail-heading">
                    Enrolled students <span class="muted small">({{ detail.students.length }})</span>
                </h4>
                <div v-if="detail.students.length" class="table-wrap class-students-table">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 44px">#</th>
                                <th>Student</th>
                                <th>Code</th>
                                <th>Gender</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(st, i) in detail.students" :key="st.student_id">
                                <td class="muted">{{ i + 1 }}</td>
                                <td>
                                    <span class="strong" :class="{ 'khmer-name': st.full_name_kh }">
                                        {{ st.full_name_kh || st.full_name }}
                                    </span>
                                    <template v-if="st.full_name_kh">
                                        <br /><span class="muted small">{{ st.full_name }}</span>
                                    </template>
                                </td>
                                <td class="muted">{{ st.student_code || '—' }}</td>
                                <td>{{ st.gender || '—' }}</td>
                                <td class="muted small">
                                    <template v-if="st.email">{{ st.email }}<br /></template>
                                    {{ st.phone || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="empty-state"><p>No active students in this class.</p></div>
            </template>
            <div v-else class="empty-state"><p>Unable to load class details.</p></div>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import Modal from '../Components/Modal.vue';
import { api } from '../lib/api.js';
import { handleError } from '../lib/ui.js';

const loading = ref(true);
const classes = ref([]);
const detailOpen = ref(false);
const detailLoading = ref(false);
const detail = ref(null);

function timeRange(assignment) {
    if (assignment.start_time && assignment.end_time) {
        return assignment.start_time + '–' + assignment.end_time;
    }
    return assignment.start_time || assignment.end_time || 'Time TBA';
}

function attendanceLink(assignment) {
    return '/attendance?assignment_id=' + encodeURIComponent(assignment.assignment_id);
}

function notesLink(assignment) {
    return '/teaching-notes?assignment_id=' + encodeURIComponent(assignment.assignment_id);
}

async function loadClasses() {
    loading.value = true;
    try {
        classes.value = await api.get('/my-classes');
    } catch (err) {
        handleError(err);
        classes.value = [];
    } finally {
        loading.value = false;
    }
}

async function openClass(item) {
    detailOpen.value = true;
    detailLoading.value = true;
    detail.value = null;
    try {
        detail.value = await api.get('/my-classes/' + item.class_id);
    } catch (err) {
        handleError(err);
        detail.value = null;
    } finally {
        detailLoading.value = false;
    }
}

function closeDetail() {
    detailOpen.value = false;
    detail.value = null;
}

onMounted(loadClasses);
</script>
