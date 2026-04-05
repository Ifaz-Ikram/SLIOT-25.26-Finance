<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    contact: Object,
    types: Array,
});

const form = useForm({
    contact_code: props.contact.contact_code || '',
    name: props.contact.name,
    type: props.contact.type,
    email: props.contact.email || '',
    phone: props.contact.phone || '',
    notes: props.contact.notes || '',
});

const { clearDraft } = useLocalDraft({
    key: `contacts.edit.${props.contact.id}`,
    form,
});

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.put(route('contacts.update', props.contact.id), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
        },
    });
};
</script>

<template>
    <Head :title="`Edit Contact: ${contact.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('contacts.show', contact.id)" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Edit <span class="ui-text-cyan">Contact</span>
                    </h2>
                    <p class="ui-subtitle">Update profile and communication details.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--spacious">
                
                <!-- Guide Section (Top) -->
               <div class="shared-detail-grid">
                    <div class="ui-guide form-contact-edit-guide-card form-guide-card-accent">
                        <div class="ui-guide-accent form-contact-edit-guide-accent brand-accent-y"></div>
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts">
                                <h3 class="ui-guide-title form-guide-title-edit">Context</h3>
                                <p class="ui-guide-text form-guide-text-edit">
                                    You are modifying the records for <strong class="shared-color-cyan">{{ contact.name }}</strong>. Changes made here will reflect across all ledger entries linked to this contact.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="form-meta-card">
                       <h3 class="form-meta-title">System Metadata</h3>
                        <div class="form-meta-list">
                            <div class="form-party-edit-meta-row">
                                <span class="form-text-muted">Internal ID</span>
                                <span class="form-meta-value shared-detail-value--mono">{{ contact.id }}</span>
                            </div>
                            <div class="form-party-edit-meta-row">
                                <span class="form-text-muted">Created At</span>
                                <span class="form-meta-value shared-detail-value--mono">{{ $formatDate(contact.created_at) }}</span>
                            </div>
                            <div class="form-party-edit-meta-row">
                                <span class="form-text-muted">Last Updated</span>
                                <span class="form-meta-value shared-detail-value--mono">{{ $formatDate(contact.updated_at) }}</span>
                            </div>
                        </div>
                    </div>
               </div>

                <!-- Main Form -->
                <div class="form-party-form-card">
                    <!-- Top gradient line -->
                    <div class="form-card-accent brand-accent-x"></div>

                    <form @submit.prevent="submit" class="form-stack">
                        <!-- Primary Details -->
                        <div class="form-grid-2 form-record-create-grid ui-amount-block">
                            <div class="form-span-third">
                                <InputLabel for="contact_code" value="Contact Code" />
                                <TextInput 
                                    id="contact_code"
                                    type="text" 
                                    v-model="form.contact_code"
                                    class="text-input form-base-input form-input-ref"
                                    required
                                />
                                <InputError :message="form.errors.contact_code" class="form-contact-edit-error" />
                            </div>

                            <div class="form-span-third">
                                <InputLabel for="type" value="Contact Category" />
                                <select 
                                    id="type"
                                    v-model="form.type"
                                    class="form-record-payout-create-select"
                                    required
                                >
                                    <option v-for="type in types" :key="type.value ?? type" :value="type.value ?? type">
                                        {{ type.label ?? type }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.type" class="form-contact-edit-error form-field-error" />
                            </div>

                            <div class="form-span-third">
                                <InputLabel for="name" value="Full Name" />
                                <TextInput 
                                    id="name"
                                    type="text" 
                                    v-model="form.name"
                                    class="text-input form-base-input form-input-ref"
                                    required
                                />
                                <InputError :message="form.errors.name" class="form-contact-edit-error" />
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="form-grid-2 form-record-create-grid ui-amount-block">
                            <div class="form-span-half">
                                <InputLabel for="email" value="Email Address" />
                                <TextInput 
                                    id="email"
                                    type="email" 
                                    v-model="form.email"
                                    class="text-input form-base-input form-input-ref"
                                />
                                <InputError :message="form.errors.email" class="form-contact-edit-error" />
                            </div>

                            <div class="form-span-half">
                                <InputLabel for="phone" value="Phone Number" />
                                <TextInput 
                                    id="phone"
                                    type="text" 
                                    v-model="form.phone"
                                    class="text-input form-base-input form-input-ref"
                                />
                                <InputError :message="form.errors.phone" class="form-contact-edit-error" />
                            </div>
                        </div>

                        <!-- Additional Info -->
                        <div class="form-notes-field">
                            <InputLabel for="notes" value="Operational Notes" />
                            <textarea 
                                id="notes"
                                v-model="form.notes"
                                class="form-party-textarea form-notes-textarea"
                            ></textarea>
                            <InputError :message="form.errors.notes" class="form-contact-edit-error form-notes-error" />
                        </div>

                        <!-- Form Actions -->
                        <div class="form-footer">
                            <Link :href="route('contacts.show', contact.id)" class="form-cancel">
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
                                {{ form.processing ? 'Saving...' : 'Save Changes' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </AuthenticatedLayout>
</template>
