<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    outstandingDetails: Array,
    people: Array,
    suggestedRef: String,
});

// Allocation state
const allocations = ref([]);

// Search state
const searchQuery = ref('');

// Filtered details
const filteredOutstandingDetails = computed(() => {
    if (!searchQuery.value) return props.outstandingDetails;
    
    const query = searchQuery.value.toLowerCase();
    return props.outstandingDetails.filter(detail => {
        return (
            (detail.date && detail.date.toLowerCase().includes(query)) ||
            (detail.detail_code && detail.detail_code.toLowerCase().includes(query)) ||
            (detail.expense_code && detail.expense_code.toLowerCase().includes(query)) ||
            (detail.expense_title && detail.expense_title.toLowerCase().includes(query)) ||
            (detail.description && detail.description.toLowerCase().includes(query)) ||
            (detail.paid_by && detail.paid_by.name.toLowerCase().includes(query)) ||
            (detail.id && detail.id.toString().includes(query))
        );
    });
});

const addAllocation = (detail) => {
    if (!allocations.value.find(a => a.expense_detail_id === detail.id)) {
        allocations.value.push({
            expense_detail_id: detail.id,
            detail_code: detail.detail_code,
            expense_code: detail.expense_code,
            paid_by_name: detail.paid_by.name,
            outstanding: detail.outstanding,
            amount: detail.outstanding, // Initialize in Rupees
        });
    }
};

const removeAllocation = (detailId) => {
    allocations.value = allocations.value.filter(a => a.expense_detail_id !== detailId);
};

const isAllocated = (detailId) => {
    return allocations.value.some(a => a.expense_detail_id === detailId);
};

const parseAmount = (value) => {
    if (value === null || value === undefined || value === '') return NaN;
    if (typeof value === 'number') return value;
    const normalized = value.toString().replace(/,/g, '');
    if (normalized.trim() === '') return NaN;
    const parsed = Number(normalized);
    return Number.isFinite(parsed) ? parsed : NaN;
};

const totalAllocation = computed(() => {
    // Sum in Rupees
    return allocations.value.reduce((sum, a) => {
        const amount = parseAmount(a.amount);
        return sum + (Number.isFinite(amount) ? amount : 0);
    }, 0);
});

const paymentForm = useForm({
    payment_ref: props.suggestedRef || '',
    date: new Date().toISOString().split('T')[0],
    paid_from_person_id: '',
    method: 'bank_transfer',
    proof_files: [],
    notes: '',
});

const { clearDraft } = useLocalDraft({
    key: 'expense-settlements.create',
    form: paymentForm,
    exclude: ['proof_files'],
    extra: [
        {
            key: 'allocations',
            get: () => allocations.value,
            set: (value) => { allocations.value = value || []; },
            default: [],
        },
        {
            key: 'searchQuery',
            get: () => searchQuery.value,
            set: (value) => { searchQuery.value = value || ''; },
            default: '',
        },
    ],
});

const handleFileSelect = (event) => {
    const files = Array.from(event.target.files);
    const maxSize = 10 * 1024 * 1024; // 10MB limit

    files.forEach(file => {
        if (file.size > maxSize) {
            alert(`File "${file.name}" is too large access 10MB limit.`);
            return;
        }
        if (!paymentForm.proof_files.some(f => f.name === file.name && f.size === file.size)) {
            paymentForm.proof_files.push(file);
        }
    });
    event.target.value = '';
};

const removeFile = (index) => {
    paymentForm.proof_files.splice(index, 1);
};

const clearDraftAndReset = () => {
    clearDraft();
    paymentForm.reset();
    paymentForm.clearErrors();
    allocations.value = [];
    searchQuery.value = '';
};

const submit = () => {
    paymentForm.transform((data) => ({
        ...data,
        allocations: allocations.value.map(a => ({
            expense_detail_id: a.expense_detail_id,
            amount: a.amount, // Send Rupees
        })),
    })).post(route('payments.store'), {
        onSuccess: () => {
            clearDraft();
            paymentForm.reset();
            paymentForm.clearErrors();
            allocations.value = [];
            searchQuery.value = '';
        },
    });
};

const isAllocationValid = (allocation) => {
    const amount = parseAmount(allocation.amount);
    return Number.isFinite(amount) && amount > 0 && amount <= (allocation.outstanding + 0.01);
};

const isFormValid = computed(() => {
    return paymentForm.payment_ref && 
           paymentForm.method &&
           allocations.value.length > 0 &&
           allocations.value.every(isAllocationValid);
});
</script>

<template>
    <Head title="Create Expense Settlement" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('payments.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                     <h2 class="ui-title">
                        New <span class="ui-text-cyan">Expense Settlement</span>
                    </h2>
                    <p class="ui-subtitle">Disburse funds to clear outstanding expense claims and reimbursements.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious form-create-container">
                
                <!-- Guide -->
                <div class="ui-guide form-expense-settlement-create-guide">
                    <div class="ui-guide-accent form-expense-settlement-create-guide-accent brand-accent-y"></div>
                    <div class="ui-guide-body form-expense-settlement-create-guide-body">
                        <div class="ui-guide-icon-wrap form-expense-settlement-create-guide-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon form-expense-settlement-create-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts form-expense-settlement-create-guide-content">
                            <h3 class="ui-guide-title form-expense-settlement-create-guide-title">Expense Settlement Workflow</h3>
                            <p class="ui-guide-text form-expense-settlement-create-guide-text">
                                Process payouts to clear verified expense claims. Select items from the **Outstanding Ledger** on the right, 
                                then set the disbursement amount for each allocation in the queue.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Main Grid Layout -->
                <div class="form-grid">
                    
                    <!-- Left: Payment Details -->
                    <div class="form-stack">
                        <div class="form-card">
                            <div class="form-card-accent brand-accent-x"></div>
                            
                            <form @submit.prevent="submit" class="form-stack">
                                <div class="form-record-payout-edit-form-header">
                                    <div class="form-record-payout-create-form-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="form-payout-form-title form-payout-form-title--wide">Settlement Header</h3>
                                        <p class="form-payout-form-subtitle form-payout-form-subtitle--wide">Core Payment Information</p>
                                    </div>
                                </div>

                                    <!-- Reference -->
                                    <div class="form-entry-field form-span-third">
                                        <InputLabel for="payment_ref" value="Payment Reference" />
                                        <TextInput 
                                            id="payment_ref"
                                            type="text" 
                                            v-model="paymentForm.payment_ref"
                                            class="text-input form-base-input form-input-ref"
                                            placeholder="ES-REFERENCE-001"
                                            required
                                        />
                                        <InputError :message="paymentForm.errors.payment_ref" class="form-expense-settlement-create-error" />
                                    </div>

                                    <!-- Date -->
                                    <div class="form-entry-field form-span-third">
                                        <InputLabel for="date" value="Settlement Date" />
                                        <TextInput 
                                            id="date"
                                            type="date" 
                                            v-model="paymentForm.date"
                                            class="text-input form-base-input form-input-date"
                                            required
                                        />
                                        <InputError :message="paymentForm.errors.date" class="form-expense-settlement-create-error" />
                                    </div>

                                    <!-- Method -->
                                    <div class="form-entry-field form-span-third">
                                        <InputLabel value="Disbursement Method" />
                                        <select 
                                            v-model="paymentForm.method"
                                            class="form-record-payout-create-select"
                                            required
                                        >
                                            <option value="bank_transfer">Bank Transfer</option>
                                            <option value="cash">Cash Payment</option>
                                            <option value="cheque">Cheque</option>
                                            <option value="online">Online / Wallet</option>
                                        </select>
                                        <InputError :message="paymentForm.errors.method" class="form-expense-settlement-create-error form-field-error" />
                                    </div>

                                    <!-- Fund Source -->
                                    <div class="form-entry-field form-field form-span-full">
                                        <InputLabel value="Treasury / Paid From" />
                                        <select 
                                            v-model="paymentForm.paid_from_person_id"
                                            class="form-record-payout-create-select"
                                        >
                                            <option value="">Main Treasury Account</option>
                                            <optgroup label="Direct Reimbursements">
                                                <option v-for="person in people" :key="person.id" :value="person.id">
                                                    {{ person.name }}
                                                </option>
                                            </optgroup>
                                        </select>
                                        <InputError :message="paymentForm.errors.paid_from_person_id" class="form-expense-settlement-create-error form-field-error" />
                                    </div>
                             

                                <!-- Notes -->
                                <div class="form-entry-field form-notes-field">
                                    <InputLabel for="notes" value="Notes" />
                                    <textarea 
                                        id="notes"
                                        v-model="paymentForm.notes"
                                        class="form-record-payout-create-textarea form-notes-textarea"
                                        placeholder="Add any details about this settlement..."
                                    ></textarea>
                                    <InputError :message="paymentForm.errors.notes" class="form-notes-error" />
                                </div>

                                <!-- File Selection -->
                                 <div class="shared-donor-receipt-info-list">
                                    <div class="ui-proof-header ui-proof-header--compact">
                                        <div class="ui-proof-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-proof-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <h4 class="ui-proof-title">Payment Proof / Receipts</h4>
                                        <p class="ui-proof-subtitle">Upload receipt, deposit slip, or screen capture</p>
                                    </div>
                                    <div 
                                        class="form-payout-dropzone form-payout-dropzone--create"
                                        @click="$refs.proofInput.click()"
                                    >
                                        <div class="shared-party-th--center">
                                            <div class="form-payout-dropzone-icon-wrap">
                                                 <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-edit-dropzone-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                </svg>
                                            </div>
                                            <span class="form-record-payout-create-dropzone-title">Upload Documents</span>
                                            <p class="form-record-payout-create-dropzone-subtitle">Max 10MB per file</p>
                                        </div>
                                    </div>
                                    <input type="file" ref="proofInput" multiple @change="handleFileSelect" class="form-file-input-hidden" accept="image/*,application/pdf" />
                                    
                                    <!-- Ready Queue -->
                                    <div v-if="paymentForm.proof_files.length > 0" class="form-file-list">
                                        <div v-for="(file, index) in paymentForm.proof_files" :key="index" class="form-record-payout-create-file-chip">
                                            <span class="form-payout-file-name form-payout-file-name--muted">{{ file.name }}</span>
                                            <button @click.stop="removeFile(index)" class="form-record-payout-create-file-remove">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-badge-icon" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Right Column: Ledger Selection -->
                    <div class="form-payout-side">
                        
                         <!-- Ledger List -->
                         <div class="form-record-payout-create-ledger">
                            <div class="form-payout-ledger-header">
                                <div class="form-ledger-title-wrap">
                                    <div class="form-record-payout-create-ledger-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-create-ledger-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="form-payout-ledger-title form-payout-ledger-title--wide">Outstanding Ledger</h3>
                                        <p class="form-record-payout-edit-ledger-subtitle">Verified claims ready for payout</p>
                                    </div>
                                </div>
                                <div class="shared-detail">
                                    <TextInput 
                                        type="text" 
                                        v-model="searchQuery" 
                                        placeholder="Filter records..." 
                                        class="text-input form-base-input form-input-ref"
                                    />
                                </div>
                            </div>

                            <div class="form-record-payout-edit-ledger-body custom-scroll">
                                <table class="form-record-payout-create-table">
                                    <thead class="form-record-payout-edit-thead">
                                        <tr>
                                            <th class="form-payout-th form-payout-th--wide">Claim Details</th>
                                            <th class="form-payout-th form-payout-th--wide shared-detail-align-right">Balance</th>
                                            <th class="form-payout-th form-payout-th--wide form-record-payout-edit-th--center">Select</th>
                                        </tr>
                                    </thead>
                                    <tbody class="form-record-payout-edit-tbody">
                                        <tr 
                                            v-for="detail in filteredOutstandingDetails" 
                                            :key="detail.id"
                                            class="form-record-payout-create-row"
                                            :class="{ 'form-record-payout-edit-row--allocated': isAllocated(detail.id) }"
                                        >
                                            <td class="form-table-cell">
                                                <div class="form-payout-code form-payout-code--loose">{{ detail.detail_code }}</div>
                                                <div class="form-payout-desc">{{ detail.description }}</div>
                                                <p class="form-record-payout-create-paidby">{{ detail.paid_by.name }}</p>
                                            </td>
                                            <td class="form-table-cell shared-detail-align-right">
                                                <div class="form-record-payout-edit-balance">{{ $formatMoney(detail.outstanding) }}</div>
                                                <div class="form-record-payout-create-date">{{ $formatDate(detail.date) }}</div>
                                            </td>
                                            <td class="form-table-cell shared-party-th--center">
                                                <button 
                                                    v-if="!isAllocated(detail.id)"
                                                    @click="addAllocation(detail)"
                                                    class="form-record-payout-create-select-btn"
                                                >
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                                                    </svg>
                                                </button>
                                                <span v-else class="form-record-payout-create-selected">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-edit-selected-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                         </div>

                        <!-- Active Allocations (Bottom Sticky) -->
                         <div class="form-record-payout-create-queue">
                            <div class="form-record-payout-edit-queue-header">
                                <h3 class="form-payout-queue-title form-payout-queue-title--wide">Settlement Queue</h3>
                                <div class="form-payout-queue-total form-payout-queue-total--fixed-radius">
                                    <span class="form-payout-queue-total-label form-payout-queue-total-label--wide">Total Sum:</span>
                                    <span class="form-record-payout-edit-queue-total-value">
                                        {{ $formatMoney(totalAllocation) }}
                                    </span>
                                </div>
                            </div>

                            <div class="form-record-payout-edit-queue-body custom-scroll">
                                <div v-if="allocations.length === 0" class="form-record-payout-create-queue-empty">
                                    <p class="form-record-payout-create-queue-empty-text">No items selected for settlement</p>
                                </div>
                                <div 
                                    v-for="allocation in allocations" 
                                    :key="allocation.expense_detail_id" 
                                    class="form-payout-queue-item form-payout-queue-item--spaced form-payout-queue-item--cyan"
                                >
                                    <div class="form-record-payout-edit-queue-item-left">
                                        <span class="form-payout-queue-code form-payout-queue-code--wide">{{ allocation.detail_code }}</span>
                                        <div class="form-record-payout-edit-queue-limit">
                                             <span class="form-record-payout-create-queue-limit-label">Limit:</span>
                                             <span class="form-record-payout-create-queue-limit-value">{{ $formatMoney(allocation.outstanding) }}</span>
                                        </div>
                                    </div>
                                    <div class="form-record-payout-edit-queue-actions">
                                        <div class="form-amount-value">
                                            <span class="form-payout-queue-currency form-payout-queue-currency--focus-accent">Rs</span>
                                            <AmountInput
                                                v-model="allocation.amount"
                                                class="text-input form-base-input form-input-ref"
                                                :format-on-input="false"
                                                :max="allocation.outstanding + 0.01"
                                                min="0.01"
                                            />
                                        </div>
                                        <button @click="removeAllocation(allocation.expense_detail_id)" class="form-record-payout-create-queue-remove">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="form-record-payout-edit-queue-footer">
                                <Link :href="route('payments.index')" class="form-cancel">
                                    Cancel
                                </Link>
                                <button type="button" @click="clearDraftAndReset" class="form-clear">
                                    Clear Draft
                                </button>
                                <PrimaryButton 
                                    @click="submit"
                                    class="form-submit"
                                    :disabled="!isFormValid || paymentForm.processing"
                                >
                                    {{ paymentForm.processing ? 'Processing...' : 'Record Settlement' }}
                                </PrimaryButton>
                            </div>
                        </div>

                    </div>
                 </div>

                <div class="form-footer-note form-footer-note--mt-lg">
                    SLIoT Finance System © 2025/26
                </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
