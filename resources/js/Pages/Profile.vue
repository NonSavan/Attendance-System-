<template>
    <AppLayout title="My Profile">
        <div class="page-head">
            <div>
                <h2>My Profile</h2>
                <p class="muted">Manage your account security.</p>
            </div>
        </div>

        <div class="two-col">
            <section class="card">
                <div class="card-head"><h3>Account details</h3></div>
                <div class="profile-rows">
                    <div class="profile-row"><span>Full name</span><strong>{{ user.full_name || '—' }}</strong></div>
                    <div class="profile-row"><span>Username</span><strong>{{ user.username || '—' }}</strong></div>
                    <div class="profile-row"><span>Role</span><strong>{{ user.role }}</strong></div>
                    <div class="profile-row"><span>Email</span><strong>{{ user.email || '—' }}</strong></div>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h3>Change password</h3></div>
                <form @submit.prevent="submit">
                    <label class="field">
                        <span>Current password</span>
                        <input v-model="form.current_password" type="password" autocomplete="current-password" required />
                    </label>
                    <label class="field">
                        <span>New password</span>
                        <input v-model="form.new_password" type="password" autocomplete="new-password" required minlength="6" />
                    </label>
                    <label class="field">
                        <span>Confirm new password</span>
                        <input v-model="form.confirm_password" type="password" autocomplete="new-password" required minlength="6" />
                    </label>
                    <div class="form-error" role="alert">{{ error }}</div>
                    <button class="btn btn-primary" type="submit" :disabled="saving">{{ saving ? 'Updating…' : 'Update password' }}</button>
                </form>
            </section>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';
import { api } from '../lib/api.js';
import { toast, handleError } from '../lib/ui.js';

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const form = reactive({ current_password: '', new_password: '', confirm_password: '' });
const error = ref('');
const saving = ref(false);

async function submit() {
    error.value = '';
    if (form.new_password !== form.confirm_password) {
        error.value = 'New passwords do not match.';
        return;
    }
    saving.value = true;
    try {
        await api.post('/auth/change-password', {
            current_password: form.current_password,
            new_password: form.new_password,
        });
        form.current_password = '';
        form.new_password = '';
        form.confirm_password = '';
        toast('Password updated. Your other sessions were signed out.', 'success');
    } catch (err) {
        if (err.code === 'BAD_CREDENTIALS' || err.code === 'VALIDATION') {
            error.value = err.message;
        } else {
            handleError(err);
        }
    } finally {
        saving.value = false;
    }
}
</script>
