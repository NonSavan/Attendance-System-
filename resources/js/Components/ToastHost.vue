<template>
    <div class="toast-host">
        <div v-for="t in toasts" :key="t.id" class="toast" :class="'toast-' + t.type">
            <span class="toast-msg">{{ t.message }}</span>
            <button class="toast-close" aria-label="Dismiss" type="button" @click="dismissToast(t.id)">&times;</button>
        </div>
    </div>
</template>

<script setup>
import { toasts, dismissToast } from '../lib/ui.js';
</script>
