<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);
const dialog = ref();
const showSlot = ref(props.show);

watch(
    () => props.show,
    () => {
        if (props.show) {
            document.body.style.overflow = 'hidden';
            showSlot.value = true;

            dialog.value?.showModal();
        } else {
            document.body.style.overflow = '';

            setTimeout(() => {
                dialog.value?.close();
                showSlot.value = false;
            }, 200);
        }
    },
);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const closeOnEscape = (e) => {
    if (e.key === 'Escape') {
        e.preventDefault();

        if (props.show) {
            close();
        }
    }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);

    document.body.style.overflow = '';
});

const maxWidthClass = computed(() => {
    return {
        sm: 'modal-max-sm',
        md: 'modal-max-md',
        lg: 'modal-max-lg',
        xl: 'modal-max-xl',
        '2xl': 'modal-max-2xl',
        '3xl': 'modal-max-3xl',
        '4xl': 'modal-max-4xl',
        '5xl': 'modal-max-5xl',
        '6xl': 'modal-max-6xl',
        '7xl': 'modal-max-7xl',
        full: 'modal-max-full',
    }[props.maxWidth];
});
</script>

<template>
    <dialog
        class="modal-dialog"
        ref="dialog"
    >
        <div
            class="modal-frame"
            scroll-region
        >
            <Transition
                enter-active-class="modal-fade-enter-active"
                enter-from-class="modal-fade-enter-from"
                enter-to-class="modal-fade-enter-to"
                leave-active-class="modal-fade-leave-active"
                leave-from-class="modal-fade-leave-from"
                leave-to-class="modal-fade-leave-to"
            >
                <div
                    v-show="show"
                    class="modal-overlay"
                    @click="close"
                >
                    <div
                        class="modal-overlay-backdrop"
                    />
                </div>
            </Transition>

            <Transition
                enter-active-class="modal-panel-enter-active"
                enter-from-class="modal-panel-enter-from"
                enter-to-class="modal-panel-enter-to"
                leave-active-class="modal-panel-leave-active"
                leave-from-class="modal-panel-leave-from"
                leave-to-class="modal-panel-leave-to"
            >
                <div
                    v-show="show"
                    class="modal-panel"
                    :class="maxWidthClass"
                    @click.stop
                >
                    <slot v-if="showSlot" />
                </div>
            </Transition>
        </div>
    </dialog>
</template>
