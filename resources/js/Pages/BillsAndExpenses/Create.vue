<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    budgetLines: Array,
    suggestedCode: {
        type: String,
        default: '',
    },
    peopleNames: Array,
});

const form = useForm({
    expense_code: props.suggestedCode,
    title: '',
    category: '', // Main category (for folder naming)
    date: new Date().toISOString().substr(0, 10),
    person_name: '',
    proof_files: [],
    items: [
        {
            description: '',
            budget_line_id: '',
            category: '', // Item specific category (optional, defaults to budget line cat)
            amount_rs: '',
        }
    ]
});

const { clearDraft } = useLocalDraft({
    key: 'expenses.create',
    form,
    exclude: ['proof_files'],
});

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
};

// Calculate total amount
const totalAmount = computed(() => {
    return form.items.reduce((sum, item) => sum + (parseFloat(item.amount_rs) || 0), 0);
});

const itemCategories = computed(() => {
    const categories = new Set();
    form.items.forEach(item => {
        if (item.budget_line_id) {
            const line = props.budgetLines.find(l => l.id === item.budget_line_id);
            if (line?.category) {
                categories.add(line.category);
            }
        } else {
            categories.add('Unallocated');
        }
    });
    return Array.from(categories);
});

const autoCategory = computed(() => {
    if (itemCategories.value.length === 1) {
        return itemCategories.value[0];
    }
    if (itemCategories.value.length > 1) {
        return 'Various';
    }
    return '';
});

let lastAutoCategory = '';
watch(autoCategory, (value) => {
    if (!value) {
        return;
    }
    if (!form.category || form.category === lastAutoCategory || form.category === 'Various') {
        form.category = value;
    }
    lastAutoCategory = value;
}, { immediate: true });

const handleFileSelect = (event) => {
    const files = Array.from(event.target.files);
    const maxSize = 10 * 1024 * 1024; // 10MB limit

    files.forEach(file => {
        if (file.size > maxSize) {
            alert(`File "${file.name}" is too large access 10MB limit. Please upload a smaller file.`);
            return;
        }
        // Prevent duplicates based on name and size
        if (!form.proof_files.some(f => f.name === file.name && f.size === file.size)) {
            form.proof_files.push(file);
        }
    });
    // Reset input so same file can be selected again if needed
    event.target.value = '';
};

const removeFile = (index) => {
    form.proof_files.splice(index, 1);
};

const addItem = () => {
    form.items.push({
        description: '',
        budget_line_id: '',
        category: '',
        amount_rs: '',
    });
};

const removeItem = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

// Auto-fill item category when budget line is selected
const onBudgetLineChange = (item) => {
    if (item.budget_line_id) {
        const line = props.budgetLines.find(l => l.id === item.budget_line_id);
        if (line) {
            item.category = line.category;
        }
    } else {
        item.category = '';
    }
};

const getBudgetLine = (id) => {
    return props.budgetLines.find(l => l.id === id);
};

const buildBudgetLineLabel = (line) => `${line.code} | ${line.category} | ${line.name}`;

const formatBudgetLineLabel = (line, maxNameLength = 36) => {
    const rawName = line?.name ?? '';
    const compactName = rawName.length <= maxNameLength
        ? rawName
        : `${rawName.slice(0, maxNameLength - 1).trimEnd()}…`;
    const categoryPart = line?.category ? `${line.category} | ` : '';
    return `${line.code} | ${categoryPart}${compactName}`;
};

const submit = () => {
    // Transform items to cents
    form.transform((data) => ({
        ...data,
        items: data.items.map(item => ({
            ...item,
            amount: item.amount_rs,
            amount_cents: Math.round((item.amount_rs || 0) * 100),
        })),
        total_amount_cents: Math.round(totalAmount.value * 100),
    })).post(route('expenses.store'), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
        },
    });
};

</script>

<template>
    <Head title="Create Expense" />

    <AuthenticatedLayout>
        <template #header>
             <div class="ui-header-left">
                <Link :href="route('expenses.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Create <span class="ui-text-cyan">Expense</span>
                    </h2>
                    <p class="ui-subtitle">
                        Record a new payment or expenditure.
                    </p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
                <div class="ui-container ui-container--spacious form-record-create-container">
                
                <!-- Guide Section (Top) -->
               <div class="shared-detail-grid">
                    <div class="ui-guide form-expense-create-guide-card form-guide-card-accent form-span-full">
                        <div class="ui-guide-accent form-expense-create-guide-accent brand-accent-y"></div>
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon form-icon-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts">
                                <h3 class="ui-guide-title form-guide-title">Recording Expenses</h3>
                                <p class="ui-guide-text form-record-create-guide-text">
                                    Enter details for <strong class="shared-color-cyan">goods or services purchased</strong>.
                                    Expenses can be split into multiple line items against different budget codes.
                                </p>
                                <ul class="form-list-stack form-list-stack--guide">
                                    <li class="form-record-create-guide-item">
                                        <span class="form-record-create-guide-bullet">•</span>
                                        <span>Upload clear proof (bills/invoices) for audit purposes.</span>
                                    </li>
                                    <li class="form-record-create-guide-item">
                                        <span class="form-record-create-guide-bullet">•</span>
                                        <span>Ensure the Date matches the actual transaction date.</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
               </div>

                <!-- Main Content (Form) -->
                <div class="form-entry-card">
                    <!-- Top gradient line -->
                    <div class="form-card-accent brand-accent-x"></div>
                    
                    <form @submit.prevent="submit" class="form-record-edit-form">
                        <!-- Header Section -->
                        <div class="form-grid-2 form-record-create-grid">
                            <div class="form-span-third">
                                <InputLabel for="expense_code" value="Expense Code" />
                                <TextInput
                                    id="expense_code"
                                    type="text"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.expense_code"
                                    placeholder="BnE006"
                                    required
                                />
                                <InputError class="form-expense-create-error" :message="form.errors.expense_code" />
                            </div>

                            <div class="form-span-third">
                                <InputLabel for="date" value="Date" />
                                <TextInput
                                    id="date"
                                    type="date"
                                    class="text-input form-base-input form-input-date"
                                    v-model="form.date"
                                    required
                                />
                                <InputError class="form-expense-create-error" :message="form.errors.date" />
                            </div>

                            <div class="form-span-third">
                                <InputLabel for="person_name" value="Expense Done By" />
                                <TextInput
                                    id="person_name"
                                    type="text"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.person_name"
                                    list="people-list"
                                    placeholder="Type name..."
                                    required
                                />
                                <datalist id="people-list">
                                    <option v-for="name in peopleNames" :key="name" :value="name"></option>
                                </datalist>
                                <InputError class="form-expense-create-error" :message="form.errors.person_name" />
                            </div>

                            <div class="form-span-full">
                                <InputLabel for="title" value="Main Title" />
                                <TextInput
                                    id="title"
                                    type="text"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.title"
                                    placeholder="Brief title (e.g. Event Material from Pettah)"
                                    required
                                />
                                <InputError class="form-expense-create-error" :message="form.errors.title" />
                            </div>
                        </div>

                        <!-- Divider -->
                        <div class="form-record-edit-divider">
                            <div class="form-record-edit-divider-line" aria-hidden="true">
                                <div class="form-record-edit-divider-border"></div>
                            </div>
                            <div class="form-record-edit-divider-content">
                                <span class="form-record-divider-label form-record-divider-label--loose">Expense Items</span>
                            </div>
                        </div>

                        <!-- Items Section -->
                        <div class="shared-detail-info-col">
                            <div v-for="(item, index) in form.items" :key="index" class="form-record-item-card form-record-item-card--fixed-radius">
                                <div class="form-record-item-header">
                                    <h4 class="form-record-item-title form-record-item-title--wide">Item {{ index + 1 }}</h4>
                                    <button 
                                        v-if="form.items.length > 1"
                                        type="button" 
                                        @click="removeItem(index)"
                                        class="form-record-create-item-remove"
                                    >
                                        Remove
                                    </button>
                                </div>
                                
                                <div class="form-grid-2 form-record-create-grid">
                                    <div class="form-span-half">
                                        <label class="form-record-field-label form-record-field-label--wide">Description</label>
                                        <TextInput
                                            type="text" 
                                            v-model="item.description"
                                            class="text-input form-base-input form-input-ref"
                                            placeholder="Description (e.g. Backdrop)"
                                            required
                                        />
                                    </div>
                                    <div class="form-span-third">
                                        <label class="form-record-field-label form-record-field-label--wide">Budget Line</label>
                                        <select 
                                            v-model="item.budget_line_id" 
                                            @change="onBudgetLineChange(item)"
                                            class="form-record-payout-create-select"
                                        >
                                            <option value="">No Budget Line</option>
                                            <option
                                                v-for="line in budgetLines"
                                                :key="line.id"
                                                :value="line.id"
                                                :title="buildBudgetLineLabel(line)"
                                            >
                                                {{ formatBudgetLineLabel(line) }}
                                            </option>
                                        </select>
                                        <!-- Mini Budget Details -->
                                        <div v-if="item.budget_line_id && getBudgetLine(item.budget_line_id)" class="form-record-allocation-mini form-record-allocation-mini--fixed-radius">
                                            <div class="form-row-split">
                                                <span class="form-record-edit-allocation-mini-label">Allocated</span>
                                                <span class="shared-mono-muted">{{ $formatMoney(getBudgetLine(item.budget_line_id).allocated) }}</span>
                                            </div>
                                            <div class="form-record-edit-allocation-mini-divider"></div>
                                            <div class="form-row-split shared-detail-align-right">
                                                <span class="form-record-edit-allocation-mini-label">Balance</span>
                                                <span class="shared-mono-muted shared-detail-variance--positive">{{ $formatMoney(getBudgetLine(item.budget_line_id).balance) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-span-small">
                                        <label class="form-record-field-label form-record-field-label--wide">Amount (LKR)</label>
                                        <div class="form-amount-value">
                                            <span class="form-record-currency form-record-currency--center">Rs</span>
                                            <AmountInput
                                                v-model="item.amount_rs"
                                                class="text-input form-base-input form-input-ref"
                                                placeholder="0.00"
                                                required
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-record-create-item-actions">
                                <button 
                                    type="button" 
                                    @click="addItem" 
                                    class="form-record-create-add-item"
                                >
                                    + Add Item
                                </button>
                                <div class="form-record-create-total">
                                    <span class="form-record-total-label form-record-total-label--wide">Total Amount:</span>
                                    <span class="form-record-edit-total-value">{{ $formatMoney(totalAmount) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Main Category (Auto) -->
                        <div class="shared-detail-grid form-record-create-grid">
                            <div class="form-span-full">
                                <InputLabel for="category" value="Main Category (Auto)" />
                                <TextInput
                                    id="category"
                                    type="text"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.category"
                                    placeholder="Logistics, Food, etc."
                                    required
                                />
                                <InputError class="form-expense-create-error" :message="form.errors.category" />
                                <div class="form-record-edit-categories-block">
                                    <p class="form-record-create-categories-label">Detected Categories</p>
                                    <div class="form-record-edit-categories">
                                        <span
                                            v-for="category in itemCategories"
                                            :key="category"
                                            class="form-record-category-pill form-record-category-pill--loose"
                                        >
                                            {{ category }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="ui-proof-header ui-proof-header--compact">
                                <div class="ui-proof-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-proof-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <h4 class="ui-proof-title">Bill / Invoice / Receipt</h4>
                                <p class="ui-proof-subtitle">Upload receipt, deposit slip, or screen capture</p>
                            </div>
                            
                            <!-- Pending Files List -->
                            <div v-if="form.proof_files.length > 0" class="form-record-create-files">
                                <div v-for="(file, index) in form.proof_files" :key="index" class="form-record-create-file">
                                    <div class="form-record-file-info">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="form-record-create-file-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <div class="form-record-create-file-meta">
                                            <span class="form-record-file-name form-record-file-name--medium">{{ file.name }}</span>
                                            <span class="form-record-edit-file-size">{{ (file.size / 1024).toFixed(1) }} KB</span>
                                        </div>
                                    </div>
                                    <button type="button" @click="removeFile(index)" class="form-record-create-file-remove">✕</button>
                                </div>
                            </div>

                            <div 
                                class="form-payout-dropzone form-payout-dropzone--create"
                                @click="$refs.fileInput.click()"
                            >
                                <div class="shared-party-th--center">
                                    <div class="form-payout-dropzone-icon-wrap">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-edit-dropzone-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                        </svg>
                                    </div>
                                    <span class="form-record-payout-create-dropzone-title">Upload Documents</span>
                                    <p class="form-record-payout-create-dropzone-subtitle">
                                        {{ form.proof_files.length ? `${form.proof_files.length} file(s) selected` : 'Max 10MB per file' }}
                                    </p>
                                </div>
                            </div>
                                <input 
                                    type="file" 
                                    ref="fileInput"
                                    @change="handleFileSelect" 
                                    class="ui-file-input" 
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    multiple
                                />
                            <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="form-record-create-progress"></progress>
                        </div>

                        <div class="form-footer">
                            <Link :href="route('expenses.index')" class="form-cancel">
                                Cancel
                            </Link>
                            <button type="button" @click="clearDraftAndReset" class="form-clear">
                                Clear Draft
                            </button>
                            <PrimaryButton 
                                class="form-submit"
                                :class="{ 'form-submit--processing': form.processing }"
                                :disabled="form.processing"
                            >
                                Create Expense ({{ form.items.length }})
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
                
            </div>
    </AuthenticatedLayout>
</template>
