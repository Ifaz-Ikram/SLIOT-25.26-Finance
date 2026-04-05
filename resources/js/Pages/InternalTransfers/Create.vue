<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CreatableSelect from '@/Components/CreatableSelect.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    people: Array,
    expenseDetails: Array,
    suggestedCode: String,
});

const form = useForm({
    reimbursement_code: props.suggestedCode,
    expense_detail_id: '',
    from_person_id: '',
    to_person_id: '',
    amount: '',
    date: new Date().toISOString().split('T')[0],
    notes: '',
    proof_files: [],
});

const { clearDraft } = useLocalDraft({
    key: 'internal-transfers.create',
    form,
    exclude: ['proof_files'],
});

const selectedFiles = ref([]);

// When an expense detail is selected, auto-fill the "to" person
const selectedExpenseDetail = computed(() => {
    if (!form.expense_detail_id) return null;
    return props.expenseDetails.find(d => d.id == form.expense_detail_id);
});

const onExpenseDetailChange = () => {
    if (selectedExpenseDetail.value) {
        form.to_person_id = selectedExpenseDetail.value.paid_by_person_id;
        // Auto-fill with remaining amount
        form.amount = selectedExpenseDetail.value.remaining.toFixed(2).toString();
    }
};

const buildExpenseDetailLabel = (detail) => `${detail.detail_code} - ${detail.description}`;

const formatExpenseDetailLabel = (detail, maxDescriptionLength = 40) => {
    const rawDescription = detail?.description ?? '';
    const compactDescription = rawDescription.length <= maxDescriptionLength
        ? rawDescription
        : `${rawDescription.slice(0, maxDescriptionLength - 1).trimEnd()}…`;
    return `${detail.detail_code} - ${compactDescription}`;
};

const handleFileSelect = (event) => {
    const files = Array.from(event.target.files);
    const maxSize = 10 * 1024 * 1024; // 10MB

    for (const file of files) {
        if (file.size > maxSize) {
            alert(`File "${file.name}" exceeds the 10MB limit.`);
            continue;
        }
        if (!selectedFiles.value.some(f => f.name === file.name && f.size === file.size)) {
            selectedFiles.value.push(file);
        }
    }
    event.target.value = '';
};

const removeFile = (index) => {
    selectedFiles.value.splice(index, 1);
};

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
    selectedFiles.value = [];
};

const submit = () => {
    form.transform((data) => {
        const formData = new FormData();
        formData.append('reimbursement_code', data.reimbursement_code);
        if (data.expense_detail_id) formData.append('expense_detail_id', data.expense_detail_id);
        formData.append('from_person_id', data.from_person_id);
        formData.append('to_person_id', data.to_person_id);
        formData.append('amount', data.amount);
        if (data.date) formData.append('date', data.date);
        if (data.notes) formData.append('notes', data.notes);

        selectedFiles.value.forEach((file, index) => {
            formData.append(`proof_files[${index}]`, file);
        });

        return formData;
    }).post(route('internal-reimbursements.store'), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
            selectedFiles.value = [];
        },
    });
};
</script>

<template>
    <Head title="Create Internal Transfer" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('internal-reimbursements.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        New <span class="ui-text-cyan">Internal Transfer</span>
                    </h2>
                    <p class="ui-subtitle">Record peer-to-peer settlements between committee members.</p>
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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">Person-to-Person Settlement</h3>
                            <p class="ui-guide-text">
                                Use this form for internal adjustments where one member pays another (e.g., a Lead reimbursing a member directly). 
                                This reallocates liability but **does not impact the central treasury bank balance**.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="form-grid">
                    <!-- Form Card -->
                    <div class="form-card">
                        <!-- Top gradient line -->
                        <div class="form-card-accent brand-accent-x"></div>

                        <form @submit.prevent="submit" class="form-stack">
                            
                            <!-- Header Fields -->
                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="reimbursement_code" value="Transfer Code" />
                                    <TextInput 
                                        id="reimbursement_code"
                                        type="text" 
                                        v-model="form.reimbursement_code"
                                        class="text-input form-base-input form-input-ref"
                                        required
                                        placeholder="IT001"
                                    />
                                    <InputError :message="form.errors.reimbursement_code" class="form-internal-transfer-create-error" />
                                

                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="date" value="Transaction Date" />
                                    <TextInput
                                        id="date"
                                        type="date" 
                                        v-model="form.date"
                                        class="text-input form-base-input form-input-date"
                                        required
                                    />
                                    <InputError :message="form.errors.date" class="form-internal-transfer-create-error" />
                                </div>

                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="amount" value="Transfer Amount (LKR)" />
                                    <div class="ui-amount-wrap">
                                        <span class="form-relay-move-edit-currency">Rs</span>
                                        <AmountInput
                                            id="amount"
                                            v-model="form.amount"
                                            class="text-input form-base-input form-input-ref"
                                            placeholder="0.00"
                                            required
                                        />
                                    </div>
                                    <InputError :message="form.errors.amount" class="form-internal-transfer-create-error" />
                                </div>
                            </div>

                            <!-- Linkage Section -->
                            <div class="form-relay-move-edit-linkage">
                                <div class="ui-form-field-stack form-field">
                                    <InputLabel for="expense_detail_id" value="Related Expense Claim" />
                                    <select 
                                        id="expense_detail_id"
                                        v-model="form.expense_detail_id"
                                        @change="onExpenseDetailChange"
                                        class="form-record-payout-create-select"
                                    >
                                        <option value="">INDEPENDENT TRANSFER (NO CLAIM)</option>
                                        <option
                                            v-for="detail in expenseDetails"
                                            :key="detail.id"
                                            :value="detail.id"
                                            :title="buildExpenseDetailLabel(detail)"
                                        >
                                            {{ formatExpenseDetailLabel(detail) }}
                                        </option>
                                    </select>
                                    <InputError :message="form.errors.expense_detail_id" class="form-internal-transfer-create-error form-field-error" />
                                </div>
                                
                                <div v-if="selectedExpenseDetail" class="form-relay-move-edit-claim form-relay-move-create-animate-in">
                                     <div class="form-relay-move-edit-claim-row">
                                         <span class="form-relay-move-create-claim-label">Claim Balance:</span>
                                         <span class="form-relay-move-edit-claim-value">{{ $formatMoney(selectedExpenseDetail.remaining) }}</span>
                                     </div>
                                     <div class="form-relay-move-edit-claim-row">
                                         <span class="form-relay-move-create-claim-label">Original Payer:</span>
                                         <span class="form-relay-move-create-claim-name">{{ selectedExpenseDetail.paid_by_name }}</span>
                                     </div>
                                </div>
                            </div>

                            <!-- Agents -->
                            <div class="form-grid-2">
                                <div class="ui-form-field-stack form-field">
                                    <InputLabel value="Sender (Agent)" />
                                    <CreatableSelect
                                        v-model="form.from_person_id"
                                        :options="people"
                                        placeholder="Select sender..."
                                        class="form-record-payout-create-select"
                                    />
                                    <InputError :message="form.errors.from_person_id" class="form-internal-transfer-create-error form-field-error" />
                                </div>
                                <div class="ui-form-field-stack form-field">
                                    <InputLabel value="Recipient (Agent)" />
                                    <CreatableSelect
                                        v-model="form.to_person_id"
                                        :options="people"
                                        placeholder="Select recipient..."
                                        class="form-record-payout-create-select"
                                    />
                                    <InputError :message="form.errors.to_person_id" class="form-internal-transfer-create-error form-field-error" />
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="form-notes form-notes-field">
                                <InputLabel for="notes" value="Notes" />
                                <textarea 
                                    id="notes"
                                    v-model="form.notes"
                                    class="form-textarea-base form-notes-textarea"
                                    placeholder="Add any details about this transfer..."
                                ></textarea>
                                <InputError :message="form.errors.notes" class="form-internal-transfer-create-error form-notes-error" />
                            </div>

                            <!-- Actions -->
                            <div class="form-action-row">
                                <Link :href="route('internal-reimbursements.index')" class="form-cancel">
                                    Cancel
                                </Link>
                                <button type="button" @click="clearDraftAndReset" class="form-clear">
                                    Clear Draft
                                </button>
                                <PrimaryButton 
                                    class="form-submit"
                                    :disabled="form.processing"
                                >
                                    {{ form.processing ? 'Processing...' : 'Create Transfer' }}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    <!-- Sidebar -->
                    <div class="ui-side">
                         <!-- Evidence Card -->
                        <div class="ui-proof-card">
                             <div class="ui-proof-header">
                                <div class="ui-proof-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-proof-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <h4 class="ui-proof-title">Payment Proof</h4>
                                <p class="ui-proof-subtitle">Upload screenshots of bank transfers or receipts</p>
                            </div>
                            
                            <div class="form-stack">
                                <input 
                                    type="file" 
                                    ref="fileInput"
                                    @change="handleFileSelect"
                                    class="ui-file-input"
                                    multiple
                                    accept="image/*,application/pdf"
                                />
                                <button 
                                    type="button" 
                                    @click="$refs.fileInput.click()" 
                                    class="form-payout-dropzone form-payout-dropzone--create"
                                >
                                    <div class="shared-party-th--center">
                                        <div class="form-payout-dropzone-icon-wrap">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="form-record-payout-edit-dropzone-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                            </svg>
                                        </div>
                                        <span class="form-record-payout-create-dropzone-title">Upload Documents</span>
                                        <p class="form-record-payout-create-dropzone-subtitle">
                                            {{ selectedFiles.length ? selectedFiles.length + ' file(s) selected' : 'Max 10MB per file' }}
                                        </p>
                                    </div>
                                </button>

                                <!-- Queue -->
                                <div v-if="selectedFiles.length" class="ui-file-queue">
                                    <div 
                                        v-for="(file, index) in selectedFiles" 
                                        :key="index"
                                        class="ui-file-item"
                                    >
                                        <div class="ui-file-name-wrap">
                                            <span class="ui-file-name">{{ file.name }}</span>
                                        </div>
                                        <button 
                                            type="button" 
                                            @click="removeFile(index)" 
                                            class="ui-file-remove"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                         <!-- Footer Info -->
                         <div class="form-footer-note form-footer-note--pt-sm">
                            SLIoT Finance System © 2025/26
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
