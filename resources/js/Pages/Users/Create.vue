<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    roles: Array,
    can_manage_roles: Boolean,
});

const form = useForm({
    name: '',
    email: '',
    role: 'committee_member', // Default role for safety
});

const { clearDraft } = useLocalDraft({
    key: 'users.create',
    form,
});

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(route('users.store'), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
        },
    });
};
</script>

<template>
    <Head title="Invite User" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('users.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        Invite <span class="ui-text-cyan">User</span>
                    </h2>
                    <p class="ui-subtitle">Add a new committee member or admin to the system.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious form-create-container">
                
                <!-- Guide & Access Level Grid -->
                <div class="form-stack">
                    <!-- Info Banner -->
                    <div class="form-member-create-banner">
                        <div class="form-notice-accent brand-accent-y"></div>
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts">
                                <h3 class="ui-guide-title form-guide-title">Invite New Member</h3>
                                <p class="ui-guide-text form-guide-text">
                                    Users will log in using their <strong class="shared-color-cyan">Google Account</strong>. Make sure to provide the email address they use for their official account.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Access Level Box (Moved from Sidebar) -->
                    <div class="form-tips-card">
                         <div class="form-meta-header">
                            <h3 class="form-member-create-access-title">Access & Security</h3>
                             <svg xmlns="http://www.w3.org/2000/svg" class="form-member-create-access-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                         </div>
                         <div class="form-meta-grid">
                            <div>
                                <h5 class="form-member-create-access-label">Google Login</h5>
                                <p class="form-member-create-access-text">
                                    Login authorization prevents unauthorized access.
                                </p>
                            </div>
                             <div>
                                <h5 class="form-member-create-access-label shared-color-cyan">Instant Access</h5>
                                <p class="form-member-create-access-text">
                                    Active immediately upon invite.
                                </p>
                            </div>
                         </div>
                    </div>
                </div>

                <!-- Main Form (Full Width) -->
                <div class="form-member-card">
                     <div class="form-card-accent brand-accent-x"></div>

                    <form @submit.prevent="submit" class="form-member-create-form">
                        
                        <!-- Identity + Role -->
                            <div class="form-entry-field form-span-third">
                                <InputLabel for="name" value="Full Name" />
                                <TextInput
                                    id="name"
                                    type="text"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.name"
                                    placeholder="e.g., John Doe"
                                    required
                                    autofocus
                                />
                                <InputError :message="form.errors.name" class="form-user-create-error" />
                            </div>

                            <div class="form-entry-field form-span-third">
                                <InputLabel for="email" value="Email Address" />
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.email"
                                    placeholder="user@example.com"
                                    required
                                />
                                <InputError :message="form.errors.email" class="form-user-create-error" />
                            </div>

                            <div v-if="can_manage_roles" class="form-entry-field form-span-third">
                                <InputLabel for="role" value="Assign Role" />
                                <select
                                    id="role"
                                    v-model="form.role"
                                    class="form-record-payout-create-select"
                                    required
                                >
                                    <option v-for="role in roles" :key="role.value" :value="role.value">
                                        {{ role.label }}
                                    </option>
                                </select>
                                <!-- <div class="form-member-role-note form-member-role-note--muted">
                                    <p class="form-member-role-note-text form-member-role-note-text--muted">
                                        Roles decide what pages and actions the user can access.
                                    </p>
                                </div> -->
                                <InputError :message="form.errors.role" class="form-user-create-error form-field-error" />
                            </div>

                            <div v-else class="form-span-third form-member-create-role-auto">
                                    <h4 class="form-member-create-role-auto-title">Automatic Role</h4>
                                    <p class="form-member-create-role-auto-text">
                                        New users are joined as <span class="form-member-create-role-auto-accent">Committee Member</span>. 
                                    </p>
                            </div>
                       

                        <!-- Actions -->
                        <div class="form-member-actions">
                            <Link :href="route('users.index')" class="form-cancel">
                                Cancel
                            </Link>
                            <button type="button" @click="clearDraftAndReset" class="form-clear">
                                Clear Draft
                            </button>
                            <PrimaryButton 
                                class="form-submit"
                                :disabled="form.processing"
                            >
                                {{ form.processing ? 'Inviting...' : 'Send Invite' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
                
                <div class="form-footer-note">
                    SLIoT Finance System © 2025/26
                </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
