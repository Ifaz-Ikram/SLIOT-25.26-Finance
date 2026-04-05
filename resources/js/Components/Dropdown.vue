<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    align: {
        type: String,
        default: 'right',
    },
    width: {
        type: String,
        default: '48',
    },
    contentClasses: {
        type: String,
        default: 'dropdown-content',
    },
});

const closeOnEscape = (e) => {
    if (open.value && e.key === 'Escape') {
        open.value = false;
    }
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));
onUnmounted(() => document.removeEventListener('keydown', closeOnEscape));

const widthClass = computed(() => {
    return {
        48: 'dropdown-width-48',
    }[props.width.toString()];
});

const alignmentClasses = computed(() => {
    if (props.align === 'left') {
        return 'dropdown-align-left';
    } else if (props.align === 'right') {
        return 'dropdown-align-right';
    } else {
        return 'dropdown-align-top';
    }
});

const open = ref(false);
</script>

<template>
    <div class="dropdown">
        <div @click="open = !open">
            <slot name="trigger" />
        </div>

        <!-- Full Screen Dropdown Overlay -->
        <div
            v-show="open"
            class="dropdown-overlay"
            @click="open = false"
        ></div>

        <Transition
            enter-active-class="dropdown-enter-active"
            enter-from-class="dropdown-enter-from"
            enter-to-class="dropdown-enter-to"
            leave-active-class="dropdown-leave-active"
            leave-from-class="dropdown-leave-from"
            leave-to-class="dropdown-leave-to"
        >
            <div
                v-show="open"
                class="dropdown-menu"
                :class="[widthClass, alignmentClasses]"
                @click="open = false"
            >
                <div
                    class="dropdown-panel"
                    :class="contentClasses"
                >
                    <slot name="content" />
                </div>
            </div>
        </Transition>
    </div>
</template>
