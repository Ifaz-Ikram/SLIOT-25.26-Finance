<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    reimbursement: Object,
});

const deleteReimbursement = () => {
    if (confirm('Are you sure you want to delete this internal transfer record?')) {
        router.delete(route('internal-reimbursements.destroy', props.reimbursement.id));
    }
};

const getDriveUrl = (fileId) => {
    return `https://drive.google.com/file/d/${fileId}/view`;
};

const roleLabels = {
    lic: 'LIC',
    chair: 'Chair',
    vice_chair: 'Vice Chair',
    finance_lead: 'Finance Lead',
    finance_member: 'Finance Member',
    committee_lead: 'Committee Lead',
    committee_member: 'Member',
};
</script>

<template>
    <Head title="Internal Transfer Details" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <Link :href="route('internal-reimbursements.index')" class="ui-back-link">
                        <span class="ui-back-icon">←</span>
                        Back
                    </Link>
                    <div>
                        <h2 class="ui-title">
                            Transfer <span class="ui-text-cyan">Details</span>
                        </h2>
                        <p class="ui-subtitle">Person-to-person internal reimbursement documentation.</p>
                    </div>
                </div>
                <div class="ui-header-actions">
                    <Link
                        v-if="$page.props.userPermissions.canEdit"
                        :href="route('internal-reimbursements.edit', reimbursement.id)"
                        class="ui-outline-btn ui-outline-btn--cyan"
                    >
                        Edit Record
                    </Link>
                    <button
                        v-if="$page.props.userPermissions.canDelete"
                        @click="deleteReimbursement"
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
                                                <h3 class="shared-detail-amount-label">Transfer Amount</h3>
                                                <p class="shared-detail-amount">
                                                    <span class="shared-detail-currency">Rs.</span>
                                                    {{ $formatMoney(reimbursement.amount).replace('Rs. ', '') }}
                                                </p>
                                            </div>
                                            <div class="shared-detail-badges">
                                                <span class="shared-detail-badge shared-relay-move-badge--ref">
                                                    {{ reimbursement.reimbursement_code }}
                                                </span>
                                                <span class="shared-detail-badge shared-detail-badge--type">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-badge-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                                    </svg>
                                                    Internal Transfer
                                                </span>
                                                <span class="shared-detail-badge shared-detail-badge--date">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-badge-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                    {{ $formatDate(reimbursement.date) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            <div class="shared-detail-info-card">
                                <h4 class="shared-detail-info-title">Transfer Movement</h4>
                                <div class="form-ledger-title-wrap">
                                    <div class="shared-relay-move-movement-col">
                                        <div class="shared-relay-move-avatar shared-detail-variance--negative">
                                            {{ reimbursement.from_person?.name.substring(0, 2) }}
                                        </div>
                                        <p class="shared-overline shared-overline--sm">From</p>
                                        <p class="shared-relay-move-movement-name">{{ reimbursement.from_person?.name }}</p>
                                    </div>

                                    <div class="shared-relay-move-movement-arrow">→</div>

                                    <div class="shared-relay-move-movement-col">
                                        <div class="shared-relay-move-avatar shared-detail-variance--positive">
                                            {{ reimbursement.to_person?.name.substring(0, 2) }}
                                        </div>
                                        <p class="shared-overline shared-overline--sm">To</p>
                                        <p class="shared-relay-move-movement-name">{{ reimbursement.to_person?.name }}</p>
                                    </div>
                                </div>
                                <div class="shared-relay-move-linked">
                                    <h4 class="shared-relay-move-linked-title">Linked Expense</h4>
                                    <Link
                                        v-if="reimbursement.expense_detail"
                                        :href="route('expenses.show', reimbursement.expense_detail.expense_id)"
                                        class="shared-relay-move-linked-card"
                                    >
                                        <div class="shared-relay-move-linked-icon">
                                            {{ reimbursement.expense_detail.detail_code.substring(0, 2) }}
                                        </div>
                                        <div class="shared-relay-move-linked-body">
                                            <p class="shared-relay-move-linked-code">{{ reimbursement.expense_detail.detail_code }}</p>
                                            <p class="shared-relay-move-linked-desc">{{ reimbursement.expense_detail.description }}</p>
                                        </div>
                                    </Link>
                                    <p v-else class="shared-detail-empty-note">No linked expense item.</p>
                                </div>
                            </div>
                        </div>

                        <div class="form-stack">
                            <div class="shared-detail-card shared-record-description-card shared-detail-info-card">
                                <h4 class="shared-detail-notes-title">Notes</h4>
                                <p class="shared-detail-notes-text">
                                    {{ reimbursement.notes || 'No additional notes provided for this transfer.' }}
                                </p>
                            </div>

                            <div v-if="reimbursement.attachments && reimbursement.attachments.length > 0" class="shared-detail-attachments">
                                <div class="shared-detail-section-header">
                                    <h4 class="shared-detail-section-title">Proof of Transfer</h4>
                                    <div class="shared-detail-section-rule"></div>
                                </div>
                                <div class="shared-detail-attachments-grid">
                                    <a
                                        v-for="file in reimbursement.attachments"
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
                                            <p class="shared-detail-attachment-meta">Internal Voucher</p>
                                        </div>
                                        <span class="shared-detail-attachment-arrow">↗</span>
                                    </a>
                                </div>
                            </div>

                            <div class="shared-detail-card shared-detail-card--padded shared-detail-card--audit">
                                <div class="shared-detail-footer">
                                    <div class="shared-detail-footer-meta">
                                        <span class="shared-detail-footer-highlight">Secured & Verified</span>
                                        <span class="shared-detail-footer-dot"></span>
                                        <span class="shared-detail-footer-item">Reference: <span class="shared-detail-footer-value--mono">{{ reimbursement.reimbursement_code }}</span></span>
                                    </div>
                                    <div class="shared-detail-footer-date">
                                        Execution Time: {{ $formatTime(reimbursement.created_at) }}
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
