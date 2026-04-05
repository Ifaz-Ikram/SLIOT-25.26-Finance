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
    budgetLine: Object,
    categories: Array,
    phases: Array,
});

const form = useForm({
    _method: 'PUT',
    code: props.budgetLine.code,
    name: props.budgetLine.name,
    category: props.budgetLine.category,
    phase_name: props.budgetLine.phase_name || '',
    allocated: (props.budgetLine.allocated).toFixed(2),
    notes: props.budgetLine.notes || '',
    status: props.budgetLine.status || 'active',
});

const { clearDraft } = useLocalDraft({
    key: `budget-lines.edit.${props.budgetLine.id}`,
    form,
});

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(route('budget-lines.update', props.budgetLine.id), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
        },
    });
};
</script>

<template>
    <Head :title="`Edit Budget Line: ${budgetLine.code}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('budget-lines.show', budgetLine.id)" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Edit <span class="ui-text-cyan">Budget Line</span>
                    </h2>
                    <p class="ui-subtitle">Update financial parameters and allocations.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--spacious">
                
                <!-- Guide Section (Top) -->
                     <div class="shared-detail-grid">
                        <div class="ui-guide form-budget-edit-guide-card form-guide-card-accent">
                            <div class="ui-guide-accent form-budget-edit-guide-accent brand-accent-y"></div>
                            <div class="ui-guide-body">
                                <div class="ui-guide-icon-wrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </div>
                                <div class="ui-guide-texts">
                                    <h3 class="ui-guide-title form-guide-title-edit">Modifying Allocations</h3>
                                    <p class="ui-guide-text form-guide-text-edit">
                                        Adjust the budget code, title, or category. Note that changing the <strong class="shared-color-cyan">allocated amount</strong> will directly affect the available balance for all associated expenses.
                                    </p>
                                </div>
                            </div>
                        </div>

                         <div class="form-meta-card">
                            <h3 class="form-meta-title">System Metadata</h3>
                            <div class="form-meta-list">
                                <div class="form-allocation-edit-meta-row">
                                    <span class="form-text-muted">Internal ID</span>
                                    <span class="form-meta-value shared-detail-value--mono">{{ budgetLine.id }}</span>
                                </div>
                                <div class="form-allocation-edit-meta-row">
                                    <span class="form-text-muted">Last Updated</span>
                                    <span class="form-meta-value shared-detail-value--mono">{{ $formatDate(new Date()) }}</span>
                                </div>
                                <div class="form-allocation-edit-meta-row form-allocation-edit-meta-row--divider">
                                    <span class="form-text-muted">Current Status</span>
                                    <select 
                                        v-model="form.status" 
                                        class="form-record-payout-create-select"
                                    >
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="closed">Closed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- Main Form (Questions from Commit c42382a0e6d0b4026dd6782a4c8da5c3e2b58650) -->
                <div class="form-allocation-edit-form-card">
                    <div class="form-card-accent brand-accent-x"></div>
                    
                    <div class="form-allocation-edit-form-inner">
                        <form @submit.prevent="submit" class="form-stack">
                            <!-- Header / Icon -->
                            <div class="form-allocation-edit-form-header">
                                <div class="form-allocation-form-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="form-allocation-edit-form-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="form-allocation-edit-form-title">Update Allocation</h3>
                                    <p class="form-allocation-edit-form-subtitle">Modify existing budget track</p>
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
                                        required
                                    />
                                    <InputError class="form-budget-edit-error" :message="form.errors.code" />
                                </div>

                                <div class="form-span-third">
                                    <InputLabel for="category" value="Category" />
                                    <TextInput
                                        id="category"
                                        type="text"
                                        class="text-input form-base-input form-input-ref"
                                        v-model="form.category"
                                        required
                                        list="category-list"
                                    />
                                    <datalist id="category-list">
                                        <option v-for="cat in categories" :key="cat" :value="cat" />
                                    </datalist>
                                    <InputError class="form-budget-edit-error" :message="form.errors.category" />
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
                                        />
                                    </div>
                                    <InputError class="form-budget-edit-error" :message="form.errors.allocated" />
                                    <div class="form-allocation-edit-original">
                                        Original: <span class="form-meta-value">{{ $formatMoney(budgetLine.allocated) }}</span>
                                    </div>
                                </div>

                                <div class="form-span-full">
                                    <InputLabel for="name" value="Line Item Name" />
                                    <TextInput
                                        id="name"
                                        type="text"
                                        class="text-input form-base-input form-input-ref"
                                        v-model="form.name"
                                        required
                                    />
                                    <InputError class="form-budget-edit-error" :message="form.errors.name" />
                                </div>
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
                                <InputError class="form-budget-edit-error form-notes-error" :message="form.errors.notes" />
                            </div>

                            <!-- Actions -->
                            <div class="form-footer">
                                <Link :href="route('budget-lines.show', budgetLine.id)" class="form-cancel">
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
                                    Update Budget Line
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="form-allocation-footer-note">
                    SLIoT Finance System
                </div>
            </div>
        </div>
    </div>
    </AuthenticatedLayout>
</template>
