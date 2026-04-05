<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import CreatableSelect from '@/Components/CreatableSelect.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    people: Array,
    suggestedRef: String,
});

const form = useForm({
    person_id: '',
    amount: '',
    date: new Date().toISOString().split('T')[0],
    method: 'bank_transfer',
    advance_ref: props.suggestedRef || '',
    notes: '',
    proof_files: [],
});

const { clearDraft } = useLocalDraft({
    key: 'fund-withdrawals.create',
    form,
    exclude: ['proof_files'],
});

const selectedFiles = ref([]);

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
        formData.append('person_id', data.person_id);
        formData.append('amount', data.amount);
        formData.append('date', data.date);
        formData.append('method', data.method);
        formData.append('advance_ref', data.advance_ref);
        if (data.notes) formData.append('notes', data.notes);

        selectedFiles.value.forEach((file, index) => {
            formData.append(`proof_files[${index}]`, file);
        });

        return formData;
    }).post(route('cash-advances.store'), {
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
    <Head title="Create Fund Withdrawal" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('cash-advances.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Create <span class="ui-text-cyan">Fund Withdrawal</span>
                    </h2>
                    <p class="ui-subtitle">Record the disbursement of funds from the treasury to a committee member or custodian.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious form-create-container">
                
                <!-- Guide -->
                <div class="ui-guide form-fund-withdrawal-create-guide">
                    <div class="ui-guide-accent form-fund-withdrawal-create-guide-accent brand-accent-y"></div>
                    <div class="ui-guide-body form-fund-withdrawal-create-guide-body">
                        <div class="ui-guide-icon-wrap form-fund-withdrawal-create-guide-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon form-fund-withdrawal-create-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts form-fund-withdrawal-create-guide-content">
                            <h3 class="ui-guide-title form-fund-withdrawal-create-guide-title">Withdrawal Accountability</h3>
                            <p class="ui-guide-text form-fund-withdrawal-create-guide-text">
                                This record tracks funds moving out of the institutional account into a custodian's possession. 
                                The recipient becomes accountable for these funds until they are settled via verified expense reports.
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
                                    <InputLabel for="advance_ref" value="Withdrawal Reference" />
                                    <TextInput 
                                        id="advance_ref"
                                        type="text" 
                                        v-model="form.advance_ref"
                                        class="text-input form-base-input form-input-ref"
                                        placeholder="FW001"
                                        required
                                    />
                                    <InputError :message="form.errors.advance_ref" class="form-fund-withdrawal-create-error" />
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
                                    <InputError :message="form.errors.date" class="form-fund-withdrawal-create-error" />
                                </div>

                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel value="Payment Method" />
                                    <select 
                                        v-model="form.method"
                                        class="form-record-payout-create-select"
                                        required
                                    >
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="cash">Cash</option>
                                        <option value="cheque">Cheque</option>
                                        <option value="online">Online Transfer</option>
                                    </select>
                                    <InputError :message="form.errors.method" class="form-fund-withdrawal-create-error form-field-error" />
                                </div>
                            

                            <!-- Recipient -->
                            <div class="ui-form-field-stack form-field">
                                <InputLabel value="Recipient / Custodian" />
                                <CreatableSelect
                                    v-model="form.person_id"
                                    :options="people"
                                    placeholder="Select committee member..."
                                    class="form-record-payout-create-select"
                                />
                                <InputError :message="form.errors.person_id" class="form-fund-withdrawal-create-error form-field-error" />
                            </div>

                            <!-- Amount -->
                            <div class="ui-amount-block">
                                <InputLabel for="amount" value="Withdrawal Amount (LKR)" />
                                <div class="ui-amount-wrap">
                                     <span class="form-treasury-disbursement-edit-currency">Rs</span>
                                     <AmountInput
                                        id="amount"
                                        v-model="form.amount"
                                        class="text-input form-base-input form-input-ref"
                                        placeholder="0.00"
                                        required
                                    />
                                </div>
                                <InputError :message="form.errors.amount" class="form-fund-withdrawal-create-error" />
                            </div>

                            <!-- Notes -->
                            <div class="form-notes form-notes-field">
                                <InputLabel for="notes" value="Operational Notes" />
                                <textarea 
                                    id="notes"
                                    v-model="form.notes"
                                    class="form-textarea-base form-notes-textarea"
                                    placeholder="Provide a reason or context for this withdrawal..."
                                ></textarea>
                                <InputError :message="form.errors.notes" class="form-fund-withdrawal-create-error form-notes-error" />
                            </div>

                            <!-- Actions -->
                            <div class="form-action-row">
                                <Link :href="route('cash-advances.index')" class="form-cancel">
                                    Cancel
                                </Link>
                                <button type="button" @click="clearDraftAndReset" class="form-clear">
                                    Clear Draft
                                </button>
                                <PrimaryButton 
                                    class="form-submit"
                                    :disabled="form.processing"
                                >
                                    {{ form.processing ? 'Processing...' : 'Create Withdrawal' }}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    <!-- Sidebar: Verification Documentation -->
                    <div class="ui-side">
                        <div class="ui-proof-card">
                            <div class="ui-proof-header">
                                <div class="ui-proof-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-proof-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <h4 class="ui-proof-title">Verification Proof</h4>
                                <p class="ui-proof-subtitle">Attach ATM slips, bank receipts, or screenshots</p>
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
                        <div class="form-footer-note">
                            SLIoT Finance System © 2025/26<br/>
                            Treasury Withdrawal Layer v2.0
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </AuthenticatedLayout>
</template>
