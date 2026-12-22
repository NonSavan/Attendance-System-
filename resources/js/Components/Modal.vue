<template>
    <Teleport to="body">
        <div class="modal-overlay" @pointerdown="onPointerDown" @click="onClick">
            <div class="modal" :class="{ 'modal-wide': wide }" role="dialog" aria-modal="true">
                <div class="modal-head">
                    <h3>{{ title }}</h3>
                    <button class="modal-close" type="button" aria-label="Close" @click="$emit('close')">&times;</button>
                </div>
                <div class="modal-body">
                    <slot />
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    title: { type: String, default: '' },
    wide: { type: Boolean, default: false },
    persistent: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const backdropPressed = ref(false);

function onPointerDown(e) {
    if (props.persistent) {
        backdropPressed.value = false;
        return;
    }
    backdropPressed.value = e.target.classList.contains('modal-overlay');
}

function onClick(e) {
    if (props.persistent) {
        backdropPressed.value = false;
        return;
    }
    if (backdropPressed.value && e.target.classList.contains('modal-overlay')) {
        emit('close');
    }
    backdropPressed.value = false;
}

function onKey(e) {
    if (props.persistent) return;
    if (e.key === 'Escape' || e.key === 'Esc') emit('close');
}

onMounted(() => document.addEventListener('keydown', onKey));
onUnmounted(() => document.removeEventListener('keydown', onKey));
</script>
