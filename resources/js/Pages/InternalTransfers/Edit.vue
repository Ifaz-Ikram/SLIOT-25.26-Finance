<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CreatableSelect from '@/Components/CreatableSelect.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    reimbursement: Object,
    people: Array,
    expenseDetails: Array,
});

const form = useForm({
    _method: 'PUT',
    reimbursement_code: props.reimbursement.reimbursement_code || '',
    expense_detail_id: props.reimbursement.expense_detail_id || '',
    from_person_id: props.reimbursement.from_person_id,
    to_person_id: props.reimbursement.to_person_id,
    amount: (props.reimbursement.amount).toFixed(2),
    date: props.reimbursement.date,
    notes: props.reimbursement.notes || '',
    proof_files: [],
    delete_file_ids: [],
});

const { clearDraft } = useLocalDraft({
    key: `internal-transfers.edit.${props.reimbursement.id}`,
    form,
    exclude: ['proof_files'],
});

const selectedFiles = ref([]);
const existingFiles = ref(props.reimbursement.files || []);

watch(
    () => form.delete_file_ids,
    () => {
        existingFiles.value = (props.reimbursement.files || []).filter((file) => !form.delete_file_ids.includes(file.id));
    },
    { deep: true, immediate: true },
);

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

const markFileForDeletion = (fileId) => {
    if (confirm('Are you sure you want to remove this file?')) {
        if (!form.delete_file_ids.includes(fileId)) {
            form.delete_file_ids.push(fileId);
        }
        existingFiles.value = existingFiles.value.filter(f => f.id !== fileId);
    }
};

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
    selectedFiles.value = [];
    existingFiles.value = props.reimbursement.files || [];
};

const submit = () => {
    form.proof_files = selectedFiles.value;
    form.post(route('internal-reimbursements.update', props.reimbursement.id), {
        forceFormData: true,
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
            selectedFiles.value = [];
            existingFiles.value = props.reimbursement.files || [];
        },
    });
};
</script>

<template>
    <Head :title="`Edit Internal Transfer: ${reimbursement.reimbursement_code}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('internal-reimbursements.show', reimbursement.id)" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Edit <span class="ui-text-cyan">Internal Transfer</span>
                    </h2>
                    <p class="ui-subtitle">Adjust parameters of an existing peer-to-peer settlement record.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--spacious">
                
                <!-- Info Note -->
                <div class="ui-guide ui-guide--purple">
                    <div class="ui-guide-accent"></div>
                    <div class="ui-guide-body">
                        <div class="ui-guide-icon-wrap ui-guide-icon-wrap--purple">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">Updating Transfer</h3>
                            <p class="ui-guide-text">
                                You are editing record <span class="text-[var(--warning-amber)] font-mono font-bold">{{ reimbursement.reimbursement_code }}</span>. Any changes to amounts or members will update the
                                project's internal records immediately.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="form-relay-move-edit-grid">
                    <!-- Form Card -->
                    <div class="form-relay-move-edit-card">
                         <!-- Top gradient line -->
                         <div class="form-card-accent brand-accent-x"></div>

                        <form @submit.prevent="submit" class="form-relay-move-edit-form">
                            
                            <!-- Header Fields -->
                            <div class="form-stack">
                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="reimbursement_code" value="Transfer Code" />
                                    <TextInput 
                                        id="reimbursement_code"
                                        type="text" 
                                        v-model="form.reimbursement_code"
                                        class="text-input form-base-input form-input-ref"
                                        required
                                    />
                                    <InputError :message="form.errors.reimbursement_code" class="form-internal-transfer-edit-error" />
                                </div>

                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="date" value="Transaction Date" />
                                    <TextInput
                                        id="date"
                                        type="date" 
                                        v-model="form.date"
                                        class="text-input form-base-input form-input-date"
                                        required
                                    />
                                    <InputError :message="form.errors.date" class="form-internal-transfer-edit-error" />
                                </div>

                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="amount" value="Transfer Amount (LKR)" />
                                    <div class="ui-amount-wrap">
                                        <span class="form-relay-move-edit-currency">Rs</span>
                                        <AmountInput
                                            id="amount"
                                            v-model="form.amount"
                                            class="text-input form-base-input form-input-ref"
                                            required
                                        />
                                    </div>
                                    <InputError :message="form.errors.amount" class="form-internal-transfer-edit-error" />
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
                                        <option value="">INDEPENDENT SETTLEMENT (NO CLAIM)</option>
                                        <option
                                            v-for="detail in expenseDetails"
                                            :key="detail.id"
                                            :value="detail.id"
                                            :title="buildExpenseDetailLabel(detail)"
                                        >
                                            {{ formatExpenseDetailLabel(detail) }}
                                        </option>
                                    </select>
                                    <InputError :message="form.errors.expense_detail_id" class="form-internal-transfer-edit-error form-field-error" />
                                </div>
                                
                                <div v-if="selectedExpenseDetail" class="form-relay-move-edit-claim form-relay-move-edit-animate-in">
                                     <div class="form-relay-move-edit-claim-row">
                                         <span class="form-relay-move-edit-claim-label">Claim Balance:</span>
                                         <span class="form-relay-move-edit-claim-value">{{ $formatMoney(selectedExpenseDetail.remaining) }}</span>
                                     </div>
                                </div>
                            </div>

                            <!-- Agents -->
                            <div class="shared-detail-grid">
                                <div class="ui-form-field-stack form-field">
                                    <InputLabel value="Sender (Agent)" />
                                    <CreatableSelect
                                        v-model="form.from_person_id"
                                        :options="people"
                                        placeholder="Select sender..."
                                        class="form-record-payout-create-select"
                                    />
                                    <InputError :message="form.errors.from_person_id" class="form-internal-transfer-edit-error form-field-error" />
                                </div>
                                <div class="ui-form-field-stack form-field">
                                    <InputLabel value="Recipient (Agent)" />
                                    <CreatableSelect
                                        v-model="form.to_person_id"
                                        :options="people"
                                        placeholder="Select recipient..."
                                        class="form-record-payout-create-select"
                                    />
                                    <InputError :message="form.errors.to_person_id" class="form-internal-transfer-edit-error form-field-error" />
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="form-notes form-notes-field">
                                <InputLabel for="notes" value="Notes" />
                                <textarea 
                                    id="notes"
                                    v-model="form.notes"
                                    class="form-rich-field form-notes-textarea"
                                ></textarea>
                                <InputError :message="form.errors.notes" class="form-internal-transfer-edit-error form-notes-error" />
                            </div>

                             <!-- Actions -->
                             <div class="form-action-row">
                                <Link :href="route('internal-reimbursements.show', reimbursement.id)" class="form-cancel">
                                    Cancel
                                </Link>
                                <button type="button" @click="clearDraftAndReset" class="form-clear">
                                    Clear Draft
                                </button>
                                <PrimaryButton 
                                    class="form-submit"
                                    :disabled="form.processing"
                                >
                                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    <!-- Sidebar -->
                    <div class="edit-side">
                         
                        <!-- Current Files -->
                        <div v-if="existingFiles.length > 0" class="ui-proof-card">
                            <h4 class="ui-proof-title ui-proof-title--section">Active Vouchers</h4>
                            <div class="ui-file-queue">
                                <div 
                                    v-for="file in existingFiles" 
                                    :key="file.id" 
                                    class="edit-file-item"
                                >
                                    <div class="ui-file-name-wrap">
                                        <div class="form-file-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                            </svg>
                                        </div>
                                        <span class="ui-file-name ui-file-name--strong">{{ file.file_name }}</span>
                                    </div>
                                    <button @click.prevent="markFileForDeletion(file.id)" class="edit-file-remove">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                         <!-- Attach New Files -->
                        <div class="ui-proof-card ui-proof-card--grow">
                             <div class="ui-proof-header ui-proof-header--compact">
                                 <div class="ui-proof-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-proof-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <h4 class="ui-proof-title">Add More Proof</h4>
                                <p class="ui-proof-subtitle">Upload additional proof of settlement</p>
                            </div>
                            
                            <div class="ui-proof-body">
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
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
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
                                        class="edit-queue-item"
                                    >
                                        <div class="ui-file-name-wrap">
                                            <span class="form-relay-move-edit-queue-tag">NEW:</span>
                                            <span class="edit-queue-name">{{ file.name }}</span>
                                        </div>
                                        <button 
                                            type="button" 
                                            @click="removeFile(index)" 
                                            class="edit-queue-remove"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="form-icon-sm" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                         <!-- Footer Info -->
                         <div class="form-footer-note form-footer-note--compact form-footer-note--pt-xs">
                            SLIoT Finance System © 2025/26
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
