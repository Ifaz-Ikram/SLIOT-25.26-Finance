<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    inflow: Object,
});

const form = useForm({
    _method: 'PUT',
    inflow_code: props.inflow.inflow_code || '',
    amount: (props.inflow.amount).toFixed(2),
    date: props.inflow.date,
    reference: props.inflow.reference || '',
    notes: props.inflow.notes || '',
    proof_files: [],
    delete_file_ids: [],
});

const { clearDraft } = useLocalDraft({
    key: `sponsor-inflows.edit.${props.inflow.id}`,
    form,
    exclude: ['proof_files'],
});


const selectedFiles = ref([]);
const existingFiles = ref(props.inflow.files || []);

watch(
    () => form.delete_file_ids,
    () => {
        existingFiles.value = (props.inflow.files || []).filter((file) => !form.delete_file_ids.includes(file.id));
    },
    { deep: true, immediate: true },
);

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
    existingFiles.value = props.inflow.files || [];
};

const submit = () => {
    // Transfer selected files to form data
    form.proof_files = selectedFiles.value;
    
    form.post(route('sponsor-inflows.update', props.inflow.id), {
        forceFormData: true,
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
            selectedFiles.value = [];
            existingFiles.value = props.inflow.files || [];
        },
    });
};
</script>

<template>
    <Head :title="`Edit Inflow: ${inflow.inflow_code}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header">
                <Link :href="route('sponsor-inflows.show', inflow.id)" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Edit <span class="ui-text-cyan">Sponsor Inflow</span>
                    </h2>
                    <p class="ui-subtitle">Update sponsorship records and attachments.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--spacious">
                
                <!-- Notice -->
                <div class="ui-guide ui-guide--purple">
                    <div class="ui-guide-accent"></div>
                    <div class="ui-guide-body">
                        <div class="ui-guide-icon-wrap ui-guide-icon-wrap--purple">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">Editing Record</h3>
                            <p class="ui-guide-text">
                                You are making changes to inflow record <span class="text-[var(--brand-cyan)] font-mono font-bold">{{ inflow.inflow_code }}</span>. Ensure the updated reference and amount match
                                the values shown on the bank statement.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="form-grid">
                    <!-- Form Card -->
                    <div class="form-detail-card">
                        <div class="form-card-accent brand-accent-x"></div>

                        <form @submit.prevent="submit" class="form-stack">
                            
                            <!-- Header Fields -->
                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="inflow_code" value="Inflow Code" />
                                    <TextInput 
                                        id="inflow_code"
                                        type="text" 
                                        v-model="form.inflow_code"
                                        class="text-input form-base-input form-input-ref"
                                        required
                                    />
                                    <InputError :message="form.errors.inflow_code" class="form-sponsor-inflow-edit-error" />
                                </div>
                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="date" value="Date Received" />
                                    <TextInput 
                                        id="date"
                                        type="date" 
                                        v-model="form.date"
                                        class="text-input form-base-input form-input-date"
                                        required
                                    />
                                    <InputError :message="form.errors.date" class="form-sponsor-inflow-edit-error" />
                                </div>

                                <div class="ui-form-field-stack form-span-third">
                                    <InputLabel for="reference" value="Bank Reference Number" />
                                    <TextInput 
                                        id="reference"
                                        type="text" 
                                        v-model="form.reference"
                                        class="text-input form-base-input form-input-ref"
                                        required
                                    />
                                    <InputError :message="form.errors.reference" class="form-sponsor-inflow-edit-error" />
                                </div>
                           

                            <!-- Amount -->
                            <div class="ui-amount-block">
                                <InputLabel for="amount" value="Amount (Rs.)" />
                                <div class="ui-amount-wrap">
                                     <span class="ui-amount-currency">Rs</span>
                                     <AmountInput
                                        id="amount"
                                        v-model="form.amount"
                                        class="text-input form-base-input form-input-ref"
                                        required
                                    />
                                </div>
                                <InputError :message="form.errors.amount" class="form-sponsor-inflow-edit-error" />
                            </div>

                            <!-- Notes -->
                            <div class="form-notes form-notes-field">
                                <InputLabel for="notes" value="Notes / Description" />
                                <textarea 
                                    id="notes"
                                    v-model="form.notes"
                                    class="form-donor-receipt-edit-textarea form-notes-textarea"
                                    placeholder="Add reason for update or additional details..."
                                ></textarea>
                                <InputError :message="form.errors.notes" class="form-sponsor-inflow-edit-error form-notes-error" />
                            </div>

                            <!-- Actions -->
                            <div class="form-actions">
                                <Link :href="route('sponsor-inflows.show', inflow.id)" class="form-cancel">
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

                    <!-- Sidebar: Proof -->
                    <div class="edit-side">
                         
                        <!-- Current Files -->
                        <div v-if="existingFiles.length > 0" class="ui-proof-card">
                            <h4 class="ui-proof-title ui-proof-title--section">Uploaded Files</h4>
                            <div class="ui-file-queue">
                                <div 
                                    v-for="file in existingFiles" 
                                    :key="file.id" 
                                    class="edit-file-item"
                                >
                                    <div class="ui-file-name-wrap">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="form-donor-receipt-edit-file-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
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
                                <h4 class="ui-proof-title">Add More Files</h4>
                                <p class="ui-proof-subtitle">Attach extra documentation</p>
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
                                            <span class="form-donor-receipt-edit-queue-tag">NEW:</span>
                                            <span class="edit-queue-name">{{ file.name }}</span>
                                        </div>
                                        <button 
                                            type="button" 
                                            @click="removeFile(index)" 
                                            class="edit-queue-remove"
                                        >
                                            <span class="form-donor-receipt-edit-queue-remove-icon">✕</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-donor-receipt-edit-info">
                             <p class="form-donor-receipt-edit-info-text">
                                Accurate records are necessary for financial clarity.
                             </p>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
