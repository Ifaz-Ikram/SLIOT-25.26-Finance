<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    advance: Object,
    attachments: Array,
});

const deleteAdvance = () => {
    if (confirm('Are you sure you want to delete this withdrawal record?')) {
        router.delete(route('cash-advances.destroy', props.advance.id));
    }
};

const methodLabels = {
    cash: 'Cash',
    bank_transfer: 'Bank Transfer',
    cheque: 'Cheque',
    online: 'Online',
};

const getDriveUrl = (fileId) => {
    return `https://drive.google.com/file/d/${fileId}/view`;
};
</script>

<template>
    <Head :title="`Withdrawal ${advance.advance_ref}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <Link :href="route('cash-advances.index')" class="ui-back-link">
                        <span class="ui-back-icon">←</span>
                        Back
                    </Link>
                    <div>
                        <h2 class="ui-title">
                            Withdrawal <span class="ui-text-cyan">Details</span>
                        </h2>
                        <p class="ui-subtitle">Documentation of fund withdrawal for operational use.</p>
                    </div>
                </div>
                <div class="ui-header-actions">
                    <Link
                        v-if="$page.props.userPermissions.canEdit"
                        :href="route('cash-advances.edit', advance.id)"
                        class="ui-outline-btn ui-outline-btn--cyan"
                    >
                        Edit Record
                    </Link>
                    <button
                        v-if="$page.props.userPermissions.canDelete"
                        @click="deleteAdvance"
                        class="ui-outline-btn ui-outline-btn--danger"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </template>

        <div class="shared-detail">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container">
                    <div class="shared-detail-grid shared-detail-page-grid">
                        <div class="form-stack">
                            <div class="shared-detail-card shared-record-card--stats">
                                <div class="shared-detail-card-accent brand-accent-x"></div>
                                <div class="shared-detail-card-body">
                             
                                        <div class="shared-detail-summary-left">
                                            <div>
                                                <h3 class="shared-detail-amount-label">Withdrawal Amount</h3>
                                                <p class="shared-detail-amount">
                                                    <span class="shared-detail-currency">Rs.</span>
                                                    {{ $formatMoney(advance.amount).replace('Rs. ', '') }}
                                                </p>
                                            </div>
                                            <div class="shared-detail-badges">
                                                <span class="shared-detail-badge shared-detail-badge--ref">
                                                    {{ advance.advance_ref }}
                                                </span>
                                                <span class="shared-detail-badge shared-detail-badge--type">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-badge-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    {{ methodLabels[advance.method] || advance.method }}
                                                </span>
                                                <span class="shared-detail-badge shared-detail-badge--date">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-badge-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                    {{ $formatDate(advance.date) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
            

                            <div class="shared-detail-info-card">
                                <h4 class="shared-detail-info-title">Transaction Details</h4>
                                <div class="shared-treasury-disbursement-info-row shared-detail-amount--mb">
                                    <div class="shared-treasury-disbursement-info-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="shared-treasury-disbursement-info-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="shared-overline shared-overline--sm shared-overline--mb">Source Account</p>
                                        <p class="shared-value-strong-sm">Main Project Fund</p>
                                    </div>
                                </div>
                                <div class="shared-treasury-disbursement-info-row">
                                    <div class="shared-treasury-disbursement-avatar">
                                        {{ advance.person?.name.substring(0, 2) }}
                                    </div>
                                    <div>
                                        <p class="shared-overline shared-overline--sm shared-overline--mb">Recipient</p>
                                        <p class="shared-value-strong-sm">{{ advance.person?.name }}</p>
                                        <p class="shared-treasury-disbursement-info-meta">{{ advance.person?.role || 'Member' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-stack">
                            <div class="shared-detail-card shared-record-description-card shared-detail-info-card">
                                <h4 class="shared-detail-notes-title">Notes</h4>
                                <p class="shared-detail-notes-text">
                                    {{ advance.notes || 'No additional notes provided for this withdrawal.' }}
                                </p>
                            </div>

                            <div v-if="attachments && attachments.length > 0" class="shared-detail-attachments">
                                <div class="shared-detail-section-header">
                                    <h4 class="shared-detail-section-title">Proof of Withdrawal</h4>
                                    <div class="shared-detail-section-rule"></div>
                                </div>
                                <div class="shared-detail-attachments-grid">
                                    <a
                                        v-for="file in attachments"
                                        :key="file.id"
                                        :href="getDriveUrl(file.file_id)"
                                        target="_blank"
                                        class="shared-detail-attachment"
                                    >
                                        <div class="shared-detail-attachment-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-attachment-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <div class="shared-detail-attachment-body">
                                            <p class="shared-detail-attachment-name">{{ file.file_name }}</p>
                                            <p class="shared-detail-attachment-meta">Voucher / Receipt</p>
                                        </div>
                                        <span class="shared-detail-attachment-arrow">↗</span>
                                    </a>
                                </div>
                            </div>

                            <div class="shared-detail-card shared-detail-card--padded shared-detail-card--audit">
                                <div class="shared-detail-footer">
                                    <div class="shared-detail-footer-meta">
                                        <span class="shared-detail-footer-item">Reference: <span class="shared-detail-footer-value">{{ advance.advance_ref }}</span></span>
                                        <span class="shared-detail-footer-dot"></span>
                                        <span class="shared-detail-footer-item">Execution Time: <span class="shared-detail-footer-value">{{ $formatTime(advance.created_at) }}</span></span>
                                    </div>
                                    <div class="shared-detail-footer-date">
                                        System Check: {{ $formatDateTime(new Date()) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
