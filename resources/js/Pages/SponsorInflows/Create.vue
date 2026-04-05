<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    suggestedCode: String,
});

const form = useForm({
    inflow_code: props.suggestedCode,
    amount: '',
    date: new Date().toISOString().split('T')[0],
    reference: '',
    notes: '',
    proof_files: [],
});

const { clearDraft } = useLocalDraft({
    key: 'sponsor-inflows.create',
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
        formData.append('inflow_code', data.inflow_code);
        formData.append('amount', data.amount);
        formData.append('date', data.date);
        formData.append('reference', data.reference);
        if (data.notes) formData.append('notes', data.notes);

        selectedFiles.value.forEach((file, index) => {
            formData.append(`proof_files[${index}]`, file);
        });

        return formData;
    }).post(route('sponsor-inflows.store'), {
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
    <Head title="New Sponsor Inflow" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header">
                <Link :href="route('sponsor-inflows.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        New <span class="ui-text-cyan">Sponsor Inflow</span>
                    </h2>
                    <p class="ui-subtitle">Record new sponsorship funds received into the treasury.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-container ui-container--spacious">
                
                <!-- Notice -->
                <div class="ui-guide">
                    <div class="ui-guide-accent"></div>
                    <div class="ui-guide-body">
                        <div class="ui-guide-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">Recording Inflow</h3>
                            <p class="ui-guide-text">
                                Use this form to record money coming from sponsors. Make sure to include the bank reference number 
                                so it can be matched with the bank statement later.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="form-grid">
                    <!-- Form Card -->
                    <div class="form-card">
                        <div class="form-card-accent brand-accent-x"></div>

                        <form @submit.prevent="submit" class="form-stack">
                            
                            <!-- Header Fields -->
                            
                                <div class="form-field form-span-third">
                                    <InputLabel for="inflow_code" value="Inflow Code" />
                                    <TextInput 
                                        id="inflow_code"
                                        type="text" 
                                        v-model="form.inflow_code"
                                        class="text-input form-base-input form-input-ref"
                                        required
                                        placeholder="SI001"
                                    />
                                    <InputError :message="form.errors.inflow_code" />
                                </div>
                                <div class="form-field form-span-third">
                                    <InputLabel for="date" value="Date Received" />
                                    <TextInput 
                                        id="date"
                                        type="date" 
                                        v-model="form.date"
                                        class="text-input form-base-input form-input-date"
                                        required
                                    />
                                    <InputError :message="form.errors.date" />
                                </div>

                                <div class="form-field form-span-third">
                                    <InputLabel for="reference" value="Bank Reference Number" />
                                    <TextInput 
                                        id="reference"
                                        type="text" 
                                        v-model="form.reference"
                                        class="text-input form-base-input form-input-ref"
                                        required
                                        placeholder="e.g., BANK-REF-123"
                                    />
                                    <InputError :message="form.errors.reference" />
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
                                        min="0.01"
                                        placeholder="0.00"
                                        required
                                    />
                                </div>
                                <InputError :message="form.errors.amount" />
                            </div>

                            <!-- Notes -->
                            <div class="form-notes form-notes-field">
                                <InputLabel for="notes" value="Notes / Description" />
                                <textarea 
                                    id="notes"
                                    v-model="form.notes"
                                    class="ui-textarea form-notes-textarea"
                                    placeholder="Add details about the source of this fund..."
                                ></textarea>
                                <InputError :message="form.errors.notes" class="form-notes-error" />
                            </div>

                            <!-- Actions -->
                            <div class="form-actions">
                                <Link :href="route('sponsor-inflows.index')" class="form-cancel">
                                    Cancel
                                </Link>
                                <button type="button" @click="clearDraftAndReset" class="form-clear">
                                    Clear Draft
                                </button>
                                <PrimaryButton 
                                    class="form-submit"
                                    :disabled="form.processing"
                                >
                                    {{ form.processing ? 'Saving...' : 'Record Inflow' }}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    <!-- Sidebar: Proof -->
                    <div class="ui-side">
                        <div class="ui-proof-card">
                             <div class="ui-proof-header">
                                <div class="ui-proof-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-proof-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <h4 class="ui-proof-title">Proof of Payment</h4>
                                <p class="ui-proof-subtitle">Upload receipt, deposit slip, or screen capture</p>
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
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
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
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="ui-info-card">
                             <span class="ui-info-icon">!</span>
                             <p class="ui-info-text">
                                Accurate records help the treasury team match payments with bank statements during audits. 
                             </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
