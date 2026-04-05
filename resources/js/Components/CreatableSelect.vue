<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    modelValue: [String, Number],
    options: {
        type: Array,
        required: true, // Expects [{ id: 1, name: '...' }]
    },
    placeholder: {
        type: String,
        default: 'Select or type new...',
    },
});

const emit = defineEmits(['update:modelValue']);

const searchQuery = ref('');
const isOpen = ref(false);
const containerRef = ref(null);

// Initialize search query based on modelValue
const initialize = () => {
    if (!props.modelValue) {
        searchQuery.value = '';
        return;
    }
    const selectedOption = props.options.find(opt => opt.id == props.modelValue);
    if (selectedOption) {
        searchQuery.value = selectedOption.name;
    } else {
        searchQuery.value = props.modelValue.toString(); 
    }
};

watch(() => props.modelValue, initialize);
onMounted(initialize);

// Close dropdown when clicking outside
const handleClickOutside = (event) => {
    if (containerRef.value && !containerRef.value.contains(event.target)) {
        if (!isOpen.value) return; // Only act if currently open
        
        isOpen.value = false;
        // If query doesn't match a selected ID, revert to nothing or keep as new?
        // Let's rely on explicit selection. If they typed something but didn't select,
        // we might want to emit it?
        // Ideally, we emit on 'blur' or explicit selection. 
        // For simplicity: If valid selection, keep. If new text, emit text.
        
        // Find if current query matches an existing person exactly
        const exactMatch = props.options.find(
            opt => opt.name.toLowerCase() === searchQuery.value.toLowerCase()
        );

        if (exactMatch) {
            emit('update:modelValue', exactMatch.id);
        } else if (searchQuery.value.trim()) {
            // New Person Name
            emit('update:modelValue', searchQuery.value.trim());
        } else {
            // Empty
            emit('update:modelValue', '');
        }
    }
};

onMounted(() => document.addEventListener('click', handleClickOutside));
onUnmounted(() => document.removeEventListener('click', handleClickOutside));

const filteredOptions = computed(() => {
    if (!searchQuery.value) return props.options;
    const query = searchQuery.value.toLowerCase();
    return props.options.filter(opt => opt.name.toLowerCase().includes(query));
});

const selectOption = (option) => {
    searchQuery.value = option.name;
    emit('update:modelValue', option.id);
    isOpen.value = false;
};

const selectNew = () => {
    if (!searchQuery.value.trim()) return;
    const name = searchQuery.value.trim();
    emit('update:modelValue', name);
    isOpen.value = false;
};

const onInput = () => {
    isOpen.value = true;
    // Emit current text as we type? 
    // Usually better to wait for selection, but standard input behavior suggests updating model.
    // However, validation expects ID if existing.
    // Let's NOT emit on every keystroke to avoid confusing parent with partial names vs IDs.
    // Unless parent handles partials. 
    // Better strategy: Only emit on selection/blur.
};

const onFocus = () => {
    isOpen.value = true;
};
</script>

<template>
    <div class="creatable-select" ref="containerRef">
        <input
            type="text"
            v-model="searchQuery"
            @input="onInput"
            @focus="onFocus"
            class="creatable-select-input"
            :placeholder="placeholder"
        />
        
        <div v-if="isOpen" class="creatable-select-menu">
            <ul class="creatable-select-list">
                <!-- Existing Options -->
                <li v-for="option in filteredOptions" :key="option.id">
                    <button 
                        type="button" 
                        @click="selectOption(option)" 
                        class="creatable-select-option"
                    >
                        <span>{{ option.name }}</span>
                        <span v-if="option.role" class="creatable-select-role">{{ option.role }}</span>
                    </button>
                </li>

                <!-- Create New Option -->
                <li v-if="searchQuery && !filteredOptions.some(o => o.name.toLowerCase() === searchQuery.toLowerCase())">
                    <button 
                        type="button" 
                        @click="selectNew" 
                        class="creatable-select-create"
                    >
                        + Create "{{ searchQuery }}"
                    </button>
                </li>

                <!-- No Results -->
                <li v-if="!searchQuery && filteredOptions.length === 0" class="creatable-select-empty">
                    No people found.
                </li>
            </ul>
        </div>
    </div>
</template>
