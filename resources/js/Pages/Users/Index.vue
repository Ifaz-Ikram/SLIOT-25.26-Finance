<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    users: Array,
    can_invite: Boolean,
});

const search = ref('');

const filteredUsers = computed(() => {
    if (!search.value) return props.users;
    const s = search.value.toLowerCase();
    return props.users.filter(u => 
        u.name.toLowerCase().includes(s) || 
        u.email.toLowerCase().includes(s) ||
        u.role_label.toLowerCase().includes(s)
    );
});

const totalUsers = computed(() => props.users?.length || 0);

// Delete Modal Logic
const confirmingUserDeletion = ref(false);
const userToDelete = ref(null);
const form = useForm({});

const confirmUserDeletion = (user) => {
    userToDelete.value = user;
    confirmingUserDeletion.value = true;
};

const deleteUser = () => {
    form.delete(route('users.destroy', userToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    userToDelete.value = null;
    form.reset();
};
</script>

<template>
    <Head title="Access Control" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">Users</h2>
                    <p class="ui-subtitle">Manage team access and roles.</p>
                </div>
                
                <div v-if="can_invite">
                    <Link 
                        :href="route('users.create')" 
                        class="ui-button ui-button--primary"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                        </svg>
                        Invite User
                    </Link>
                </div>
            </div>
        </template>

        <div class="table-members">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container ui-container--tight">
                
                <!-- Search & Filters -->
                <div class="table-members-search-card">
                    <div class="table-members-search-wrap">
                        <div class="table-members-search-icon">
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="table-members-search-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                        </div>
                        <input 
                            v-model="search"
                            type="text" 
                            class="table-members-search-input" 
                            placeholder="Search users by name, email or role..."
                        >
                    </div>
                    <div class="table-members-search-count">
                        Total Users: <span class="table-members-search-count-value">{{ totalUsers }}</span>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="ui-table-card">
                    <div class="table-members-table-scroll">
                        <table class="table-members-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="table-members-th table-members-col-profile">User Profile</th>
                                    <th scope="col" class="table-members-th table-members-col-role">Role & Access</th>
                                    <th scope="col" class="table-members-th table-members-col-joined">Joined Date</th>
                                    <th scope="col" class="table-members-th table-shared-col-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="user in filteredUsers" :key="user.id" class="table-members-row">
                                    <td class="table-members-cell table-users-cell--profile table-members-col-profile">
                                        <div class="table-members-profile">
                                            <div class="table-members-avatar-wrap">
                                                <img class="table-members-avatar" :src="user.avatar || 'https://ui-avatars.com/api/?name='+user.name+'&background=random'" alt="" referrerpolicy="no-referrer" @error="$event.target.src = 'https://ui-avatars.com/api/?name='+user.name+'&background=random'" />
                                            </div>
                                            <div class="table-members-info">
                                                <div class="table-members-name">{{ user.name }}</div>
                                                <div class="table-members-email">{{ user.email }}</div>
                                                <!-- Mobile: Show role badge inline -->
                                                <div class="table-members-role-inline">
                                                    <StatusBadge :status="user.role_label.toLowerCase().replace(' ', '_')" :label="user.role_label" />
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="table-members-cell table-users-cell--role table-members-col-role">
                                        <StatusBadge :status="user.role_label.toLowerCase().replace(' ', '_')" :label="user.role_label" />
                                        <div class="table-members-role-code">
                                            Code: {{ user.role }}
                                        </div>
                                    </td>
                                    <td class="table-members-cell table-members-cell--joined table-members-col-joined">
                                        {{ user.joined_date ? $formatDate(user.joined_date) : '—' }}
                                    </td>
                                    <td class="table-members-cell table-users-cell--actions table-shared-col-right">
                                        <div class="table-members-actions">
                                            <Link 
                                                v-if="user.can_edit"
                                                :href="route('users.edit', user.id)" 
                                                class="table-members-action"
                                            >
                                                Edit
                                            </Link>
                                            <Link 
                                                v-else
                                                :href="route('users.edit', user.id)" 
                                                class="table-members-action table-members-action--view"
                                            >
                                                View
                                            </Link>
                                            <button 
                                                v-if="user.can_delete"
                                                @click="confirmUserDeletion(user)"
                                                class="table-members-action table-members-action--danger"
                                            >
                                                Revoke
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="filteredUsers.length === 0">
                                    <td colspan="4" class="table-members-empty">
                                        No users found matching query
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="table-members-modal">
                <h2 class="table-members-modal-title">
                    Revoke Access?
                </h2>

                <p class="table-members-modal-text">
                    Are you sure you want to delete <span class="table-shared-color-cyan-strong">{{ userToDelete?.name }}</span>?<br/> 
                    This will immediately revoke their access to the Finance System.
                </p>

                <div class="table-members-modal-actions">
                    <button @click="closeModal" class="table-members-modal-cancel"> 
                        Cancel 
                    </button>

                    <button
                        class="table-members-modal-confirm"
                        :class="{ 'table-members-modal-confirm--disabled': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Revoke Access
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
