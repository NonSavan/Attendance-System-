<template>
    <div class="auth-layout">
        <div class="auth-hero">
            <div class="auth-hero-inner">
                <div class="auth-logo"><img src="/img/logo.png" alt="NPIC logo" /></div>
                <h1>NPIC</h1>
                <p class="auth-sub">National Polytechnic Institute of Cambodia — Faculty of Computer Science</p>
                <p>Streamlined attendance for the Network Engineering department — and every major that follows.</p>
                <ul class="auth-points">
                    <li>Role-based access for administrators, lecturers and students</li>
                    <li>Real-time attendance with Present, Absent, Late and Excused</li>
                    <li>Printable NPIC reports you can save as PDF</li>
                </ul>
            </div>
        </div>
        <div class="auth-panel">
            <form class="auth-card" autocomplete="on" @submit.prevent="submit">
                <h2>Sign in</h2>
                <p class="muted">Use your university account to continue.</p>
                <label class="field">
                    <span>Username / Email</span>
                    <input
                        v-model="form.username"
                        type="text"
                        name="username"
                        autocomplete="username"
                        required
                        autofocus
                        placeholder="Username or email"
                    />
                </label>
                <label class="field">
                    <span>Password</span>
                    <input
                        v-model="form.password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        placeholder="Your password"
                    />
                </label>
                <div class="form-error" role="alert">{{ errorMessage }}</div>
                <button class="btn btn-primary btn-block" type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Signing in…' : 'Sign in' }}
                </button>
                <p class="auth-note">Accounts are managed by the department administrator.</p>
                <p class="auth-credit">Built by <strong>Mr. Non Savan</strong></p>
            </form>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    username: '',
    password: '',
});

const errorMessage = computed(() => form.errors.username || form.errors.password || '');

function submit() {
    form.clearErrors();
    form.post('/login', {
        onFinish: () => {
            form.reset('password');
        },
    });
}

onMounted(() => {
    document.body.className = 'auth-body';
    document.title = 'Sign in — NPIC Attendance System';
});

onUnmounted(() => {
    document.body.className = '';
});
</script>
