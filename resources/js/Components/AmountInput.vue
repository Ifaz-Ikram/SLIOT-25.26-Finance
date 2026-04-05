<script setup>
import { onMounted, ref, watch } from 'vue';

const props = defineProps({
    formatOnInput: {
        type: Boolean,
        default: true,
    },
});

// Allow Number or String for the model since calculations result in numbers
const model = defineModel({
    type: [String, Number],
    required: true,
});

const input = ref(null);
const displayValue = ref('');
const isFocused = ref(false);

// Format a value with commas, e.g. 1000 -> "1,000"
// Returns original string if it's not a valid number
const formatNumber = (value) => {
    if (value === null || value === undefined || value === '') return '';
    // Check if it's a simple number (negatives, decimals allowed)
    // We allow standard number format: -1234.56
    // We do NOT format if it looks like a math expression or incomplete decimal
    const clean = value.toString().replace(/,/g, '');
    
    // Regex for Valid Number: optional minus, digits, optional dot, optional decimals
    // We strictly check so we don't mess up expressions
    if (/^-?\d+(\.\d*)?$/.test(clean)) {
        const parts = clean.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        return parts.join('.');
    }
    return value;
};

// Sync model changes to display (e.g. from parent or calc)
watch(model, (newVal) => {
    if (isFocused.value) return;
    const formatted = formatNumber(newVal);
    if (displayValue.value !== formatted) {
        displayValue.value = formatted;
    }
}, { immediate: true });

const handleInput = (e) => {
    const val = e.target.value;

    if (!props.formatOnInput) {
        displayValue.value = val;

        if (/[+\-*/]/.test(val)) {
            model.value = val;
            return;
        }

        const raw = val.replace(/,/g, '');
        if (/^-?\d*\.?\d*$/.test(raw)) {
            model.value = raw;
        } else {
            model.value = raw;
        }
        return;
    }

    // Live format with commas while typing
    if (/[+\-*/]/.test(val)) {
        displayValue.value = val;
        model.value = val;
        return;
    }

    const raw = val.replace(/,/g, '');
    if (/^-?\d*\.?\d*$/.test(raw)) {
        model.value = raw;
        if (!val.endsWith('.') && !val.endsWith('.0') && !val.includes('.00')) {
            displayValue.value = formatNumber(raw);
        } else {
            displayValue.value = val;
        }
    } else {
        displayValue.value = val;
        model.value = raw;
    }
};

const calculate = () => {
    let val = displayValue.value;
    if (!val) return;

    // Remove commas before evaluation so "5,000 + 100" becomes "5000 + 100"
    val = val.toString().replace(/,/g, '');
    val = val.replace(/=$/, ''); // Remove trailing =

    // Allow digits, operators, parens, dot, whitespace
    if (/^[0-9+\-*/().\s]+$/.test(val)) {
        try {
            const result = new Function('return ' + val)();
            if (isFinite(result) && !isNaN(result)) {
                // Update model with the number
                model.value = result;
                // Force display update to formatted result
                displayValue.value = formatNumber(result);
            }
        } catch (e) {
            // ignore syntax errors
        }
    }
};

const handleKeydown = (e) => {
    if (e.key === 'Enter') {
        // If it looks like an equation, calculate first
        if (/[+\-*/]/.test(displayValue.value)) {
             e.preventDefault(); 
             calculate();
        }
    }
};

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
    // Initialize display
    displayValue.value = formatNumber(model.value);
});

const handleFocus = () => {
    isFocused.value = true;
    if (!props.formatOnInput) {
        if (model.value === null || model.value === undefined || model.value === '') {
            displayValue.value = '';
            return;
        }
        displayValue.value = model.value.toString().replace(/,/g, '');
    }
};

const handleBlur = () => {
    isFocused.value = false;
    calculate();
    displayValue.value = formatNumber(model.value);
};

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="amount-input"
        v-model="displayValue"
        @input="handleInput"
        ref="input"
        @focus="handleFocus"
        @blur="handleBlur"
        @keydown="handleKeydown"
        type="text" 
    />
</template>
