<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AmountInput from '@/Components/AmountInput.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    categories: Array,
    phases: Array,
    suggestedCode: String,
});

const form = useForm({
    code: props.suggestedCode || '',
    name: '',
    category: '',
    phase_name: '',
    allocated: '',
    notes: '',
    status: 'active',
});

const { clearDraft } = useLocalDraft({
    key: 'budget-lines.create',
    form,
});

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(route('budget-lines.store'), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
        },
    });
};
</script>

<template>
    <Head title="Create Budget Line" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('budget-lines.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Create <span class="ui-text-cyan">Budget Line</span>
                    </h2>
                    <p class="ui-subtitle">Initialize a new financial category.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--spacious">
                
                <!-- Guide Section (Top - New UI) -->
                <div class="shared-detail-grid">
                    <div class="ui-guide form-budget-create-guide-card form-guide-card-accent form-span-full">
                        <div class="ui-guide-accent form-budget-create-guide-accent brand-accent-y"></div>
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts">
                                <h3 class="ui-guide-title form-guide-title">About Budget Lines</h3>
                                <p class="ui-guide-text form-guide-text">
                                    Define unique identifiers and initial allocations for project spending. Each budget line acts as a specific container for tracking dedicated resources.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Form (Questions from Commit c42382a0e6d0b4026dd6782a4c8da5c3e2b58650) -->
                <div class="form-entry-card">
                    <div class="form-card-accent brand-accent-x"></div>
                    
                    <div class="form-allocation-edit-form-inner">
                        <form @submit.prevent="submit" class="form-stack">
                            <!-- Header / Icon -->
                            <div class="form-allocation-edit-form-header">
                                <div class="form-allocation-form-icon form-allocation-form-icon--fixed-radius">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="form-allocation-edit-form-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="form-allocation-edit-form-title">Financial Allocation</h3>
                                    <p class="form-allocation-create-form-subtitle">Initialize new budget track</p>
                                </div>
                            </div>

                            <div class="form-grid-2 form-record-create-grid">
                                <div class="form-span-third">
                                    <InputLabel for="code" value="Budget Code" />
                                    <TextInput
                                        id="code"
                                        type="text"
                                        class="text-input form-base-input form-input-ref"
                                        v-model="form.code"
                                        placeholder="e.g. BL001"
                                        required
                                        autofocus
                                    />
                                    <InputError class="form-budget-create-error" :message="form.errors.code" />
                                </div>

                                <div class="form-span-third">
                                    <InputLabel for="category" value="Category" />
                                    <TextInput
                                        id="category"
                                        type="text"
                                        class="text-input form-base-input form-input-ref"
                                        v-model="form.category"
                                        placeholder="e.g. Equipment, Logistics"
                                        required
                                        list="category-list"
                                    />
                                    <datalist id="category-list">
                                        <option v-for="cat in categories" :key="cat" :value="cat" />
                                    </datalist>
                                    <InputError class="form-budget-create-error" :message="form.errors.category" />
                                </div>

                                <div class="form-span-third">
                                    <InputLabel for="phase_name" value="Event Phase" />
                                    <TextInput
                                        id="phase_name"
                                        type="text"
                                        class="text-input form-base-input form-input-ref"
                                        v-model="form.phase_name"
                                        list="phase-list"
                                        placeholder="Type or select a phase..."
                                    />
                                    <datalist id="phase-list">
                                        <option v-for="phase in phases" :key="phase.id" :value="phase.name" />
                                    </datalist>
                                    <InputError class="form-budget-edit-error" :message="form.errors.phase_name" />
                                </div>

                                <div class="form-span-third">
                                    <InputLabel for="allocated" value="Allocated Amount (Rs)" />
                                    <div class="form-allocation-edit-amount">
                                        <div class="form-allocation-edit-currency">
                                            <span>Rs</span>
                                        </div>
                                        <AmountInput
                                            id="allocated"
                                            class="text-input form-base-input form-input-ref"
                                            v-model="form.allocated"
                                            min="0"
                                            required
                                            placeholder="0.00"
                                        />
                                    </div>
                                    <InputError class="form-budget-create-error" :message="form.errors.allocated" />
                                </div>

                                <div class="form-span-full">
                                    <InputLabel for="name" value="Line Item Name" />
                                    <TextInput
                                        id="name"
                                        type="text"
                                        class="text-input form-base-input form-input-ref"
                                        v-model="form.name"
                                        placeholder="e.g. Server Costs"
                                        required
                                    />
                                    <InputError class="form-budget-create-error" :message="form.errors.name" />
                                </div>
                            </div>

                            <div class="form-allocation-edit-original">
                                Configure starting allocation carefully; this becomes the baseline for spend tracking.
                            </div>

                            <div class="form-notes-field">
                                <InputLabel for="notes" value="Notes (Optional)" />
                                <textarea
                                    id="notes"
                                    v-model="form.notes"
                                    class="form-allocation-edit-textarea form-notes-textarea"
                                    rows="3"
                                    placeholder="Additional context..."
                                ></textarea>
                                <InputError class="form-budget-create-error form-notes-error" :message="form.errors.notes" />
                            </div>

                            <!-- Actions -->
                            <div class="form-footer">
                                <Link :href="route('budget-lines.index')" class="form-cancel">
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
                                    Create Budget Line
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="form-allocation-footer-note form-allocation-footer-note--wide">
                    SLIoT Finance System
                </div>
            </div>
        </div>
        </div>
    </AuthenticatedLayout>
</template>
