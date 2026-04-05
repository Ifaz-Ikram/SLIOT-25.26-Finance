<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    profile: {
        type: Object,
    },
});

const page = usePage();

const permissionDetails = computed(() => page.props.permissionDetails || []);
const enabledPermissions = computed(() => permissionDetails.value.filter((permission) => permission.enabled));
const blockedPermissions = computed(() => permissionDetails.value.filter((permission) => !permission.enabled));
const totalPermissions = computed(() => permissionDetails.value.length);
const profileAvatar = computed(() => page.props.auth?.user?.avatar || null);

const profileInitials = computed(() => {
    const name = page.props.auth?.user?.name || '';
    if (!name) return 'RG';

    const initials = name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');

    return initials || 'RG';
});

</script>

<template>
    <Head title="Profile Settings" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Profile <span class="ui-text-cyan">Settings</span>
                    </h2>
                    <p class="ui-subtitle">
                        Your account is managed via Google Sign-In. Here’s a quick overview and useful shortcuts.
                    </p>
                </div>
            </div>
        </template>

        <div class="shared-detail">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious">
                    <div class="form-profile-edit-shell">
                        <section class="form-profile-edit-hero-card">
                            <div class="form-row-split">
                                <h3 class="form-profile-edit-block-title">Account Overview</h3>
                                <p class="form-profile-edit-block-subtitle">
                                    Read-only details pulled from Google and role assignments.
                                </p>
                            </div>

                            <div class="form-profile-edit-identity">
                                <div class="form-profile-edit-avatar">
                                    <img
                                        v-if="profileAvatar"
                                        :src="profileAvatar"
                                        :alt="`${profile?.name || 'User'} profile image`"
                                        class="form-profile-edit-avatar-image"
                                        referrerpolicy="no-referrer"
                                    >
                                    <span v-else>{{ profileInitials }}</span>
                                </div>
                                <div class="shared-detail-info-col">
                                    <p class="form-profile-edit-name">{{ profile?.name || '—' }}</p>
                                    <p class="form-profile-edit-email">{{ profile?.email || '—' }}</p>
                                </div>
                            </div>

                            <div class="form-profile-edit-overview-grid">
                                <div class="form-profile-edit-overview-card">
                                    <p class="form-inline-label">Role</p>
                                    <p class="form-profile-edit-overview-value">{{ profile?.roleLabel || profile?.role || '—' }}</p>
                                </div>
                                <div class="form-profile-edit-overview-card">
                                    <p class="form-inline-label">Joined</p>
                                    <p class="form-profile-edit-overview-value">{{ profile?.joined ? $formatDate(profile.joined) : '—' }}</p>
                                </div>
                            </div>

                            <div class="form-profile-edit-stat-strip">
                                <div class="form-profile-edit-stat">
                                    <span class="form-inline-label">Enabled</span>
                                    <span class="form-profile-edit-stat-value form-profile-edit-stat-value--enabled">
                                        {{ enabledPermissions.length }}
                                    </span>
                                </div>
                                <div class="form-profile-edit-stat">
                                    <span class="form-inline-label">Restricted</span>
                                    <span class="form-profile-edit-stat-value form-profile-edit-stat-value--blocked">
                                        {{ blockedPermissions.length }}
                                    </span>
                                </div>
                                <div class="form-profile-edit-stat">
                                    <span class="form-inline-label">Total Permissions</span>
                                    <span class="form-profile-edit-stat-value">
                                        {{ totalPermissions }}
                                    </span>
                                </div>
                            </div>

                            <p class="form-profile-edit-side-note">
                                This page is read-only. Role and permissions are managed from the Users module.
                            </p>
                        </section>

                        <div class="form-profile-edit-divider"></div>

                        <section class="form-profile-edit-permissions-card">
                            <div class="form-row-split">
                                <h3 class="form-profile-edit-block-title">Permissions</h3>
                                <p class="form-profile-edit-block-subtitle">
                                    Full list of capabilities with current access status.
                                </p>
                            </div>

                            <div class="form-profile-edit-permissions-list">
                                <div
                                    v-for="permission in permissionDetails"
                                    :key="permission.key"
                                    class="form-profile-edit-permission-row"
                                >
                                    <div class="form-profile-edit-permission-copy">
                                        <p class="form-profile-edit-permission-name">{{ permission.label }}</p>
                                        <p class="form-profile-edit-permission-desc">{{ permission.description }}</p>
                                    </div>
                                    <span
                                        class="form-profile-edit-permission-badge"
                                        :class="permission.enabled ? 'form-profile-edit-permission-badge--enabled' : 'form-profile-edit-permission-badge--blocked'"
                                    >
                                        {{ permission.enabled ? 'Enabled' : 'Restricted' }}
                                    </span>
                                </div>
                            </div>
                        </section>

                        <!-- Quick Actions -->
                        <div class="shared-detail-info-col form-profile-edit-section">
                            <div class="form-row-split">
                                <h3 class="form-profile-edit-block-title">Quick Actions</h3>
                                <p class="form-profile-edit-block-subtitle">
                                    Jump to common finance workflows.
                                </p>
                            </div>
                            <div class="form-profile-edit-actions-grid">
                                <Link :href="route('expenses.index')" class="form-profile-edit-action-card">
                                    <p class="form-profile-edit-action-title">Bills & Expenses</p>
                                    <p class="form-profile-edit-action-subtitle">Track purchases, approvals, reimbursements.</p>
                                </Link>
                                <Link :href="route('payments.index')" class="form-profile-edit-action-card">
                                    <p class="form-profile-edit-action-title">Expense Settlements</p>
                                    <p class="form-profile-edit-action-subtitle">Pay claims and reconcile expenses.</p>
                                </Link>
                                <Link :href="route('sponsor-inflows.index')" class="form-profile-edit-action-card">
                                    <p class="form-profile-edit-action-title">Sponsor Inflows</p>
                                    <p class="form-profile-edit-action-subtitle">Track incoming sponsorship funds.</p>
                                </Link>
                                <Link :href="route('internal-reimbursements.index')" class="form-profile-edit-action-card">
                                    <p class="form-profile-edit-action-title">Internal Transfers</p>
                                    <p class="form-profile-edit-action-subtitle">Document member-to-member reimbursements.</p>
                                </Link>
                            </div>
                        </div>

                        <!-- System Footer -->
                        <div class="form-profile-edit-footer">
                            <p class="form-profile-edit-footer-text">SLIoT Finance</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
