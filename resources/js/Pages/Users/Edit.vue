<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import { useLocalDraft } from '@/Composables/useLocalDraft';

const props = defineProps({
    user: Object,
    roles: Array,
    can_manage_roles: Boolean,
    can_edit: Boolean,
    is_target_super_admin: Boolean,
    is_current_user_super_admin: Boolean,
});

// Can only change role if: has manage_roles permission AND (target is not super admin OR current user IS super admin)
const canChangeRole = props.can_manage_roles && (!props.is_target_super_admin || props.is_current_user_super_admin);

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.role,
});

const { clearDraft } = useLocalDraft({
    key: `users.edit.${props.user.id}`,
    form,
});

const clearDraftAndReset = () => {
    clearDraft();
    form.reset();
    form.clearErrors();
};

const submit = () => {
    if (!props.can_edit) return;
    form.put(route('users.update', props.user.id), {
        onSuccess: () => {
            clearDraft();
            form.reset();
            form.clearErrors();
        },
    });
};
</script>

<template>
    <Head :title="can_edit ? 'Edit User' : 'View User'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <Link :href="route('users.index')" class="ui-back-link">
                    <span class="ui-back-icon">←</span>
                    Back
                </Link>
                <div>
                    <h2 class="ui-title">
                        {{ can_edit ? 'Edit' : 'View' }} <span class="ui-text-cyan">User Account</span>
                    </h2>
                    <p class="ui-subtitle">Update name, email, or role for this user.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail crud-form">
                <div class="ui-container ui-container--spacious edit-container">
                
                <!-- Guide & Context Section Stacked -->
                <div class="form-stack">
                    <!-- Notice Banner -->
                    <div class="form-member-edit-notice">
                        <div class="form-notice-accent brand-accent-y"></div>
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon form-member-edit-notice-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts">
                                <h3 class="ui-guide-title form-guide-title">Updating User Access</h3>
                                <p class="ui-guide-text form-member-edit-notice-text">
                                    You are viewing or modifying <strong class="shared-color-cyan">{{ user.name }}</strong>. Changes to roles affect what they can see or do in the system immediately.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Metadata Box (Moved from Sidebar) -->
                    <div class="form-meta-card">
                         <div class="form-meta-header">
                            <h3 class="form-member-edit-meta-title">Account Details</h3>
                             <svg xmlns="http://www.w3.org/2000/svg" class="form-member-edit-meta-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                         </div>
                         <div class="form-meta-grid">
                            <div>
                                <h5 class="form-member-edit-meta-label">JOINED</h5>
                                <p class="form-member-edit-meta-value shared-detail-value--mono">
                                    {{ $formatDate(user.created_at) }}
                                </p>
                            </div>
                             <div>
                                <h5 class="form-member-edit-meta-label shared-detail-variance--positive">STATUS</h5>
                                <p class="form-member-edit-meta-value">
                                    Active User
                                </p>
                            </div>
                         </div>
                    </div>
                </div>

                <!-- Main Form (Full Width) -->
                <div class="form-member-card">
                     <div class="form-card-accent brand-accent-x"></div>

                    <form @submit.prevent="submit" class="form-stack">
                        
                        <!-- Identity + Role -->
                            <div class="form-entry-field form-span-third">
                                <InputLabel for="name" value="Full Name" />
                                <TextInput
                                    id="name"
                                    type="text"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.name"
                                    required
                                    :disabled="!can_edit"
                                />
                                <InputError :message="form.errors.name" class="form-user-edit-error" />
                            

                            <div class="form-entry-field form-span-third">
                                <InputLabel for="email" value="Email Address" />
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="text-input form-base-input form-input-ref"
                                    v-model="form.email"
                                    required
                                    :disabled="!can_edit"
                                />
                                <InputError :message="form.errors.email" class="form-user-edit-error" />
                            </div>

                            <div class="form-entry-field form-span-third">
                                <InputLabel for="role" value="User Role" />
                                
                                <div v-if="canChangeRole && can_edit">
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
                                    <!-- <div class="form-member-role-note form-member-role-note--purple">
                                        <p class="form-member-role-note-text form-member-role-note-text--purple">
                                            Please check the role before saving the changes.
                                        </p>
                                    </div> -->
                                </div>

                                <div v-else class="form-list-stack">
                                    <div class="form-member-edit-role-pill">
                                        <span class="form-member-edit-role-value">{{ roles.find(r => r.value === form.role)?.label || form.role }}</span>
                                        <span class="form-member-edit-role-tag">Member Role</span>
                                    </div>
                                    <p class="form-member-edit-role-hint">
                                        {{ !can_edit ? 'View only mode' : (is_target_super_admin ? 'Super Admin role is protected' : 'You do not have permission to change roles') }}
                                    </p>
                                </div>
                                <InputError :message="form.errors.role" class="form-user-edit-error form-field-error" />
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="form-member-actions">
                            <Link :href="route('users.index')" class="form-cancel">
                                {{ can_edit ? 'Cancel' : 'Back' }}
                            </Link>
                            <button v-if="can_edit" type="button" @click="clearDraftAndReset" class="form-clear">
                                Clear Draft
                            </button>
                            <PrimaryButton
                                v-if="can_edit"
                                class="form-submit"
                                :disabled="form.processing"
                            >
                                {{ form.processing ? 'Saving...' : 'Save Changes' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
                
                <div class="form-footer-note">
                    SLIoT Finance System © 2025/26
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
