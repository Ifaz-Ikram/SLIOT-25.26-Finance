<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    mergeOutstandingDetails: Array,
    people: Array,
    payment: Object,
});

const initialAllocations = props.payment.allocations
    ? props.payment.allocations.map(a => ({
        expense_detail_id: a.expense_detail_id,
        detail_code: a.detail_code,
        expense_code: a.expense_code,
        paid_by_name: a.paid_by_name,
        outstanding: a.outstanding,
        amount: a.amount,
    }))
    : [];

// Allocation state
const allocations = ref(initialAllocations.map(a => ({ ...a })));

// Search state
const searchQuery = ref('');

// Filtered details
const filteredOutstandingDetails = computed(() => {
    if (!searchQuery.value) return props.mergeOutstandingDetails;
    
    const query = searchQuery.value.toLowerCase();
    return props.mergeOutstandingDetails.filter(detail => {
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
            amount: detail.outstanding,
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
    return allocations.value.reduce((sum, a) => {
        const amount = parseAmount(a.amount);
        return sum + (Number.isFinite(amount) ? amount : 0);
    }, 0);
});

const paymentForm = useForm({
    _method: 'PUT',
    payment_ref: props.payment.payment_ref,
    date: props.payment.date,
    paid_from_person_id: props.payment.paid_from_person_id,
    method: props.payment.method,
    proof_files: [],
    delete_file_ids: [],
    notes: props.payment.notes,
});

const { clearDraft } = useLocalDraft({
    key: `expense-settlements.edit.${props.payment.id}`,
    form: paymentForm,
    exclude: ['proof_files'],
    extra: [
        {
            key: 'allocations',
            get: () => allocations.value,
            set: (value) => { allocations.value = value || []; },
            default: initialAllocations,
        },
        {
            key: 'searchQuery',
            get: () => searchQuery.value,
            set: (value) => { searchQuery.value = value || ''; },
            default: '',
        },
    ],
});

// File Management
const existingFiles = ref(props.payment.files || []);

watch(
    () => paymentForm.delete_file_ids,
    () => {
        existingFiles.value = (props.payment.files || []).filter((file) => !paymentForm.delete_file_ids.includes(file.id));
    },
    { deep: true, immediate: true },
);

const handleFileSelect = (event) => {
    const files = Array.from(event.target.files);
    const maxSize = 10 * 1024 * 1024;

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

const removeNewFile = (index) => {
    paymentForm.proof_files.splice(index, 1);
};

const markFileForDeletion = (fileId) => {
    if (confirm('Are you sure you want to delete this file?')) {
        paymentForm.delete_file_ids.push(fileId);
        existingFiles.value = existingFiles.value.filter(f => f.id !== fileId);
    }
};

const resetAllocations = () => {
    allocations.value = initialAllocations.map(a => ({ ...a }));
};

const clearDraftAndReset = () => {
    clearDraft();
    paymentForm.reset();
    paymentForm.clearErrors();
    resetAllocations();
    searchQuery.value = '';
    existingFiles.value = props.payment.files || [];
};

const submit = () => {
    paymentForm.transform((data) => ({
        ...data,
        allocations: allocations.value.map(a => ({
            expense_detail_id: a.expense_detail_id,
            amount: a.amount, 
        })),
    })).post(route('payments.update', props.payment.id), {
        forceFormData: true,
        onSuccess: () => {
            clearDraft();
            paymentForm.reset();
            paymentForm.clearErrors();
            resetAllocations();
            searchQuery.value = '';
            existingFiles.value = props.payment.files || [];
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
    <Head :title="`Edit Settlement: ${payment.payment_ref}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header">
                <Link :href="route('payments.show', payment.id)" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Edit <span class="ui-text-cyan">Expense Settlement</span>
                    </h2>
                    <p class="ui-subtitle">Adjust disbursement parameters and rebalance allocations for this record.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--spacious">
                
                    <!-- Guide -->
                    <div class="ui-guide">
                        <div class="ui-guide-accent"></div>
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts">
                                <h3 class="ui-guide-title">Adjusting Settlement Records</h3>
                                <p class="ui-guide-text">
                                    You are modifying a **finalized disbursement**. Any changes to funds or allocations will be logged and 
                                    will update the project's real-time liquidity and balance reporting.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Main Grid Layout -->
                    <div class="form-grid">
                        
                        <!-- Left: Payment Details -->
                        <div class="form-stack">
                            <div class="form-record-payout-edit-card">
                                <div class="form-card-accent brand-accent-x"></div>
                                
                                <form @submit.prevent="submit" class="form-stack">
                                    <div class="form-record-payout-edit-form-header">
                                        <div class="form-record-payout-edit-form-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-edit-form-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="form-payout-form-title">Edit Header</h3>
                                            <p class="form-payout-form-subtitle">Update Primary Record</p>
                                        </div>
                                    </div>

                                        <!-- Reference -->
                                        <div class="ui-form-field-stack form-span-third">
                                            <InputLabel for="payment_ref" value="Payment Reference" />
                                            <TextInput 
                                                id="payment_ref"
                                                type="text" 
                                                v-model="paymentForm.payment_ref"
                                                class="text-input form-base-input form-input-ref"
                                                required
                                            />
                                            <InputError :message="paymentForm.errors.payment_ref" />
                                        </div>

                                        <!-- Date -->
                                        <div class="ui-form-field-stack form-span-third">
                                            <InputLabel for="date" value="Settlement Date" />
                                            <TextInput 
                                                id="date"
                                                type="date" 
                                                v-model="paymentForm.date"
                                                class="text-input form-base-input form-input-date"
                                                required
                                            />
                                            <InputError :message="paymentForm.errors.date" />
                                        </div>

                                        <!-- Method -->
                                        <div class="ui-form-field-stack form-span-third">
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
                                            <InputError :message="paymentForm.errors.method" class="form-field-error" />
                                        </div>

                                        <!-- Fund Source -->
                                        <div class="ui-form-field-stack form-field form-span-full">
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
                                            <InputError :message="paymentForm.errors.paid_from_person_id" class="form-field-error" />
                                        </div>
                                   

                                    <!-- Notes -->
                                    <div class="ui-form-field-stack form-notes-field">
                                        <InputLabel for="notes" value="Operational Notes" />
                                        <textarea 
                                            id="notes"
                                            v-model="paymentForm.notes"
                                            class="form-textarea-base form-notes-textarea"
                                        ></textarea>
                                        <InputError :message="paymentForm.errors.notes" class="form-notes-error" />
                                    </div>

                                    <!-- Evidence Management -->
                                    <div class="shared-detail-info-col">
                                        <div class="ui-proof-header ui-proof-header--compact">
                                            <div class="ui-proof-icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-proof-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <h4 class="ui-proof-title">Evidentiary Proof</h4>
                                            <p class="ui-proof-subtitle">Upload receipt, deposit slip, or screen capture</p>
                                        </div>
                                        
                                        <!-- Existing Files -->
                                        <div v-if="existingFiles.length" class="form-record-payout-edit-file-list">
                                            <div v-for="file in existingFiles" :key="file.id" class="form-record-payout-edit-file-chip form-record-payout-edit-file-chip--existing">
                                                <span class="form-payout-file-name form-payout-file-name--transition form-record-payout-edit-file-name--existing">{{ file.name }}</span>
                                                <button @click.stop="markFileForDeletion(file.id)" class="form-record-payout-edit-file-remove">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>

                                        <div 
                                            class="form-payout-dropzone form-payout-dropzone--create"
                                            @click="$refs.proofInput.click()"
                                        >
                                            <div class="shared-party-th--center">
                                                <div class="form-payout-dropzone-icon-wrap">
                                                     <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-edit-dropzone-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                                    </svg>
                                                </div>
                                                <span class="form-record-payout-create-dropzone-title">Upload Documents</span>
                                                <p class="form-record-payout-create-dropzone-subtitle">
                                                    {{ paymentForm.proof_files.length ? `${paymentForm.proof_files.length} file(s) selected` : 'Max 10MB per file' }}
                                                </p>
                                            </div>
                                        </div>
                                        <input type="file" ref="proofInput" multiple @change="handleFileSelect" class="form-file-input-hidden" accept="image/*,application/pdf" />
                                        
                                        <!-- New Queue -->
                                        <div v-if="paymentForm.proof_files.length > 0" class="form-file-list">
                                            <div v-for="(file, index) in paymentForm.proof_files" :key="index" class="form-record-payout-edit-file-chip form-record-payout-edit-file-chip--new">
                                                <span class="form-payout-file-name form-payout-file-name--transition form-record-payout-edit-file-name--new">{{ file.name }}</span>
                                                <button @click.stop="removeNewFile(index)" class="form-record-payout-edit-file-remove form-text-muted">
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

                        <!-- Right Column: Ledger selection -->
                        <div class="form-payout-side">
                            
                            <!-- Claims Ledger -->
                            <div class="form-record-payout-edit-ledger">
                                <div class="form-payout-ledger-header">
                                    <div class="form-ledger-title-wrap">
                                        <div class="form-record-payout-edit-ledger-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-edit-ledger-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="form-payout-ledger-title">Merge Claims</h3>
                                            <p class="form-record-payout-edit-ledger-subtitle">Link additional expense items</p>
                                        </div>
                                    </div>
                                    <div class="form-record-payout-edit-ledger-search">
                                        <TextInput 
                                            type="text" 
                                            v-model="searchQuery" 
                                            placeholder="Filter records..." 
                                            class="text-input form-base-input form-input-ref"
                                        />
                                    </div>
                                </div>

                                <div class="form-record-payout-edit-ledger-body custom-scroll">
                                    <table class="shared-detail-table">
                                        <thead class="form-record-payout-edit-thead">
                                            <tr>
                                                <th class="form-payout-th">Claim Details</th>
                                                <th class="form-payout-th shared-detail-align-right">Balance</th>
                                                <th class="form-payout-th form-record-payout-edit-th--center">Select</th>
                                            </tr>
                                        </thead>
                                        <tbody class="form-record-payout-edit-tbody">
                                            <tr 
                                                v-for="detail in filteredOutstandingDetails" 
                                                :key="detail.id"
                                                class="shared-table-row"
                                                :class="{ 'form-record-payout-edit-row--allocated': isAllocated(detail.id) }"
                                            >
                                                <td class="form-table-cell">
                                                    <div class="form-payout-code">{{ detail.detail_code }}</div>
                                                    <div class="form-payout-desc">{{ detail.description }}</div>
                                                </td>
                                                <td class="form-table-cell shared-detail-align-right">
                                                    <div class="form-record-payout-edit-balance">{{ $formatMoney(detail.outstanding) }}</div>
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
                                                    <span v-else class="form-record-payout-edit-selected">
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
                            <div class="form-record-payout-edit-queue">
                                <div class="form-record-payout-edit-queue-header">
                                    <h3 class="form-payout-queue-title form-payout-queue-title--italic">Active Payload</h3>
                                    <div class="form-payout-queue-total">
                                        <span class="form-payout-queue-total-label">Consolidated Sum:</span>
                                        <span class="form-record-payout-edit-queue-total-value">
                                            {{ $formatMoney(totalAllocation) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="form-record-payout-edit-queue-body custom-scroll">
                                    <div 
                                        v-for="allocation in allocations" 
                                        :key="allocation.expense_detail_id" 
                                        class="form-payout-queue-item form-payout-queue-item--purple"
                                    >
                                        <div class="form-record-payout-edit-queue-item-left">
                                            <span class="form-payout-queue-code">{{ allocation.detail_code }}</span>
                                            <div class="form-record-payout-edit-queue-limit">
                                                 <span class="form-record-payout-edit-queue-limit-label">Adjustable Limit:</span>
                                                 <span class="form-record-payout-edit-queue-limit-value">{{ $formatMoney(allocation.outstanding) }}</span>
                                            </div>
                                        </div>
                                        <div class="form-record-payout-edit-queue-actions">
                                            <div class="form-amount-value">
                                                <span class="form-payout-queue-currency form-payout-queue-currency--italic">Rs</span>
                                                <AmountInput
                                                    v-model="allocation.amount"
                                                    class="text-input form-base-input form-input-ref"
                                                    :format-on-input="false"
                                                    :max="allocation.outstanding + 0.01"
                                                    min="0.01"
                                                />
                                            </div>
                                            <button @click="removeAllocation(allocation.expense_detail_id)" class="form-record-payout-edit-queue-remove">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-record-payout-edit-queue-footer">
                                    <Link :href="route('payments.show', payment.id)" class="form-cancel">
                                        Cancel Changes
                                    </Link>
                                    <button type="button" @click="clearDraftAndReset" class="form-clear">
                                        Clear Draft
                                    </button>
                                    <PrimaryButton 
                                        @click="submit"
                                        class="form-submit"
                                        :disabled="!isFormValid || paymentForm.processing"
                                    >
                                        {{ paymentForm.processing ? 'Saving...' : 'Save Adjustments' }}
                                    </PrimaryButton>
                                </div>
                            </div>

                        </div>
                     </div>

                    <div class="form-footer-note form-footer-note--mt-lg form-footer-note--tracking-normal">
                        SLIoT Finance System © 2025/26
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
