<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    types: Array,
    suggestedCode: String,
});

const form = useForm({
    contact_code: props.suggestedCode,
    name: '',
    type: 'member',
    email: '',
    phone: '',
    notes: '',
});

const { clearDraft } = useLocalDraft({
    key: 'contacts.create',
    form,
});

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(route('contacts.store'), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
        },
    });
};
</script>

<template>
    <Head title="Create Contact" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('contacts.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Create <span class="ui-text-cyan">Contact</span>
                    </h2>
                    <p class="ui-subtitle">Register a new member, vendor, or external partner.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--spacious">
                
                <!-- Guide Section (Top) -->
               <div class="ui-guide form-contact-create-guide-card">
                    <div class="ui-guide-accent form-contact-create-guide-accent brand-accent-y"></div>
                    <div class="shared-detail-info-col">
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts">
                                <h3 class="ui-guide-title form-guide-title">Registration Info</h3>
                                <p class="ui-guide-text form-guide-text">
                                    Create a new contact entry to track expenses, transfers, and inflows. Accurate names ensure better audit trails and reporting consistency.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Main Form -->
                <div class="form-party-form-card form-party-form-card--elevated">
                    <!-- Top gradient line -->
                    <div class="form-card-accent brand-accent-x"></div>

                    <form @submit.prevent="submit" class="form-stack">
                        <!-- Primary Details -->
                        <div class="form-grid-2 form-record-create-grid shared-detail-stack-divider--pt-md">
                            <div class="form-span-third">
                                <InputLabel for="contact_code" value="Contact Code" />
                                <TextInput 
                                    id="contact_code"
                                    type="text" 
                                    v-model="form.contact_code"
                                    class="text-input form-base-input form-input-ref"
                                    required
                                    placeholder="CTC001"
                                />
                                <InputError :message="form.errors.contact_code" class="form-contact-create-error" />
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
                                <InputError :message="form.errors.type" class="form-contact-create-error form-field-error" />
                            </div>

                            <div class="form-span-third">
                                <InputLabel for="name" value="Full Name" />
                                <TextInput 
                                    id="name"
                                    type="text" 
                                    v-model="form.name"
                                    class="text-input form-base-input form-input-ref"
                                    required
                                    placeholder="Enter full name..."
                                />
                                <InputError :message="form.errors.name" class="form-contact-create-error" />
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="form-grid-2 form-record-create-grid shared-detail-stack-divider--pt-md">
                            <div class="form-span-full form-party-create-section-label">
                                <div class="form-party-create-section-pill">Communication Details (Optional)</div>
                            </div>
                            
                            <div class="form-span-half">
                                <InputLabel for="email" value="Email Address" />
                                <TextInput 
                                    id="email"
                                    type="email" 
                                    v-model="form.email"
                                    class="text-input form-base-input form-input-ref"
                                    placeholder="email@example.com"
                                />
                                <InputError :message="form.errors.email" class="form-contact-create-error" />
                            </div>

                            <div class="form-span-half">
                                <InputLabel for="phone" value="Phone Number" />
                                <TextInput 
                                    id="phone"
                                    type="text" 
                                    v-model="form.phone"
                                    class="text-input form-base-input form-input-ref"
                                    placeholder="+94 XX XXX XXXX"
                                />
                                <InputError :message="form.errors.phone" class="form-contact-create-error" />
                            </div>
                        </div>

                        <!-- Additional Info -->
                        <div class="form-notes-field">
                            <InputLabel for="notes" value="Operational Notes" />
                            <textarea 
                                id="notes"
                                v-model="form.notes"
                                class="form-party-textarea form-notes-textarea"
                                placeholder="Additional details, bank account info, or role description..."
                            ></textarea>
                            <InputError :message="form.errors.notes" class="form-contact-create-error form-notes-error" />
                        </div>

                        <!-- Form Actions -->
                        <div class="form-footer">
                            <Link :href="route('contacts.index')" class="form-cancel">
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
                                {{ form.processing ? 'Registering...' : 'Create Contact' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        </div>
    </AuthenticatedLayout>
</template>
