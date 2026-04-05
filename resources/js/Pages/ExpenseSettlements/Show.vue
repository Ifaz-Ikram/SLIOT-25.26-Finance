<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    payment: Object,
    lines: Array,
    attachments: Array,
});

const deletePayment = () => {
    if (confirm('Are you sure you want to delete this settlement record?')) {
        router.delete(route('payments.destroy', props.payment.id));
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
    <Head :title="`Settlement ${payment.payment_ref}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <Link :href="route('payments.index')" class="ui-back-link">
                        <span class="ui-back-icon">←</span>
                        Back
                    </Link>
                    <div>
                        <h2 class="ui-title">
                            Settlement <span class="ui-text-cyan">Details</span>
                        </h2>
                        <p class="ui-subtitle">Transaction documentation for expense disbursement.</p>
                    </div>
                </div>
                <div class="ui-header-actions">
                    <Link
                        v-if="$page.props.userPermissions.canEdit"
                        :href="route('payments.edit', payment.id)"
                        class="ui-outline-btn ui-outline-btn--cyan"
                    >
                        Edit Settlement
                    </Link>
                    <button
                        v-if="$page.props.userPermissions.canDelete"
                        @click="deletePayment"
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
                                                <h3 class="shared-detail-amount-label">Total Amount</h3>
                                                <p class="shared-detail-amount">
                                                    <span class="shared-detail-currency">Rs.</span>
                                                    {{ $formatMoney(payment.total).replace('Rs. ', '') }}
                                                </p>
                                            </div>
                                            <div class="shared-detail-badges">
                                                <span class="shared-detail-badge shared-detail-badge--ref">
                                                    {{ payment.payment_ref }}
                                                </span>
                                                <span class="shared-detail-badge shared-detail-badge--type">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-badge-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                                    </svg>
                                                    {{ methodLabels[payment.method] || payment.method }}
                                                </span>
                                                <span class="shared-detail-badge shared-detail-badge--date">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-badge-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                    {{ $formatDate(payment.date) }}
                                                </span>
                                            </div>
                                        </div>
                                </div>
                            </div>

                            <div class="shared-detail-info-card">
                                <h4 class="shared-detail-info-title">Payment Source</h4>
                                <p class="shared-detail-info-label">Source Account</p>
                                <p class="shared-detail-currency">{{ payment.paid_from?.name || 'System Account' }}</p>
                                <div class="shared-detail-info-meta">
                                    <p class="shared-overline shared-overline--sm">Related Items</p>
                                    <p class="shared-detail-info-meta-value">{{ lines.length }} expense items settled</p>
                                </div>
                            </div>
                        </div>

                        <div class="form-stack">
                            <div class="shared-detail-card shared-record-description-card shared-detail-info-card">
                                <h4 class="shared-detail-notes-title">Notes</h4>
                                <p class="shared-detail-notes-text">
                                    {{ payment.notes || 'No additional notes provided for this settlement.' }}
                                </p>
                            </div>

                            <div v-if="attachments && attachments.length > 0" class="shared-detail-attachments">
                                <div class="shared-detail-section-header">
                                    <h4 class="shared-detail-section-title">Proof of Payment</h4>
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

                            <div class="shared-detail-amount--mb">
                                <div class="shared-detail-section-header">
                                    <h4 class="shared-detail-section-title">Settlement Breakdown</h4>
                                    <div class="shared-detail-section-rule"></div>
                                </div>
                                <div class="shared-detail-table-scroll shared-detail-table-scroll--framed">
                                    <table class="shared-detail-table shared-detail-item-desc--compact">
                                        <thead class="shared-detail-thead shared-detail-thead--soft">
                                            <tr>
                                                <th class="shared-detail-th shared-detail-th--compact">Item Description</th>
                                                <th class="shared-detail-th shared-detail-th--compact shared-col--allocation">Budget Line</th>
                                                <th class="shared-detail-th shared-detail-th--compact shared-detail-align-right">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="line in lines" :key="line.id" class="shared-table-row shared-table-row--soft-hover">
                                                <td class="shared-detail-cell shared-detail-cell--compact">
                                                    <p class="shared-detail-item-desc shared-detail-item-desc--compact">{{ line.expense_detail?.description }}</p>
                                                    <div class="shared-detail-meta-row">
                                                        <span class="shared-detail-code-muted">#{{ line.expense_detail?.detail_code }}</span>
                                                        <span class="shared-dot-xs"></span>
                                                        <span class="shared-text-xs-muted">Paid To: {{ line.paid_to?.name }}</span>
                                                    </div>
                                                </td>
                                                <td class="shared-detail-cell shared-detail-cell--compact shared-col--allocation">
                                                    <div v-if="line.expense_detail?.budget_line" class="shared-detail-allocation-info">
                                                        <p class="shared-detail-code-strong">{{ line.expense_detail.budget_line.code }}</p>
                                                        <p class="shared-text-xs-muted">{{ line.expense_detail.budget_line.name }}</p>
                                                    </div>
                                                    <p v-else class="shared-detail-empty-note">Direct Expense</p>
                                                </td>
                                                <td class="shared-detail-cell shared-detail-cell--compact shared-detail-th--right">
                                                    <p class="shared-detail-amount-value">{{ $formatMoney(line.amount) }}</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="shared-detail-tfoot shared-detail-tfoot--soft">
                                            <tr>
                                                <td colspan="2" class="shared-detail-total-label shared-detail-total-label--compact">
                                                    <span class="shared-total-label-full">Total Settlement Amount</span>
                                                    <span class="shared-total-label-short">Total</span>
                                                </td>
                                                <td class="shared-detail-cell shared-detail-cell--compact shared-detail-th--right">
                                                    <p class="shared-detail-total-value shared-detail-total-value--lg">{{ $formatMoney(payment.total) }}</p>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <div class="shared-detail-card shared-detail-card--padded shared-detail-card--audit">
                                <div class="shared-detail-footer">
                                    <div class="shared-detail-footer-meta">
                                        <span class="shared-detail-footer-item">Reference: <span class="shared-detail-footer-value">{{ payment.payment_ref }}</span></span>
                                        <span class="shared-detail-footer-dot"></span>
                                        <span class="shared-detail-footer-item">Method: <span class="shared-detail-footer-value">{{ methodLabels[payment.method] || payment.method }}</span></span>
                                    </div>
                                    <div class="shared-detail-footer-date">
                                        Created: {{ $formatDateTime(payment.created_at) }}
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
