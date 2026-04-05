<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import { computed } from 'vue';

const props = defineProps({
    payments: Array,
});

const deletePayment = (id) => {
    if (confirm('Are you sure you want to delete this settlement?')) {
        router.delete(route('payments.destroy', id));
    }
};

const methodLabels = {
    cash: 'Cash',
    bank_transfer: 'Bank Transfer',
    cheque: 'Cheque',
    online: 'Online',
};

const totalPaid = computed(() => {
    return (props.payments || []).reduce((sum, p) => sum + (p.total || 0), 0);
});

const headers = [
    { key: 'payment_ref', label: 'Reference', sortable: true, filterable: true, class: 'table-shared-col-wide' },
    { key: 'date', label: 'Date', sortable: true, filterable: true, type: 'date', class: 'table-shared-col-date' },
    { key: 'paid_from_display', label: 'Paid From', sortable: false, filterable: true }, 
    { key: 'paid_to_display', label: 'Recipient', sortable: false, filterable: true },
    { key: 'method', label: 'Method', sortable: true, filterable: true },
    { key: 'total', label: 'Amount', sortable: true, filterable: false, class: 'table-shared-col-right' },
    { key: 'actions', label: 'Actions', sortable: false, filterable: false, class: 'table-shared-col-center' },
];

const roleLabels = {
    lic: 'LIC',
    finance_lead: 'Finance Lead',
    committee_lead: 'Committee Lead',
    committee_member: 'Member',
};
</script>

<template>
    <Head title="Expense Settlements (Money Out)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Expense Settlements
                    </h2>
                    <p class="ui-subtitle">Settle expenses and track outgoing payments.</p>
                </div>
                <Link 
                    v-if="$page.props.userPermissions.canCreate"
                    :href="route('payments.create')" 
                    class="ui-button ui-button--primary"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    New Settlement
                </Link>
            </div>
        </template>

        <div class="table-record-payouts">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious">
                <!-- Guide -->
                <div class="ui-guide">
                    <div class="ui-guide-accent brand-accent-y"></div>
                    <div class="ui-guide-body">
                        <div class="ui-guide-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">System Protocol</h3>
                            <p class="ui-guide-text">
                                Use this ledger to <strong class="shared-color-cyan">SETTLE EXPENSES</strong>. Valid sources: Official Fund or a designated Person (e.g., LIC/Treasurer personal funds). Ensure "Paid From" entity is verified before submission.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Totals -->
                <div class="totals-grid totals-grid--2 totals-grid--3">
                    <div class="total-card total-card--success">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Settled</dt>
                        <dd class="total-value">{{ $formatMoney(totalPaid) }}</dd>
                    </div>
                </div>

                <div class="ui-table-card">
                    <div class="ui-table-body">
                        <DataTable 
                            :items="payments" 
                            :headers="headers"
                            :items-per-page="50"
                            class="records-table"
                        >
                            <template #payment_ref="{ item }">
                                <Link 
                                    :href="route('payments.show', item.id)" 
                                    class="table-shared-code-link-cyan"
                                >
                                    {{ item.payment_ref }}
                                </Link>
                            </template>

                            <template #date="{ item }">
                                <span class="table-shared-date-mono">{{ item.date ? $formatDate(item.date) : '—' }}</span>
                            </template>

                            <template #paid_from_display="{ item }">
                                <div v-if="item.paid_from" class="table-shared-person">
                                    <div class="table-shared-person-badge">
                                        {{ item.paid_from.name.substring(0, 2).toUpperCase() }}
                                    </div>
                                    <div class="shared-detail-col">
                                        <span class="table-shared-person-name">{{ item.paid_from.name }}</span>
                                        <span class="table-shared-person-role">{{ roleLabels[item.paid_from.role] || item.paid_from.role || 'Member' }}</span>
                                    </div>
                                </div>
                                <span v-else class="table-record-payouts-official-badge">
                                    Official Fund
                                </span>
                            </template>

                            <template #paid_to_display="{ item }">
                                <span class="table-shared-text-muted-sm">{{ item.paid_to_display || '—' }}</span>
                            </template>

                            <template #method="{ item }">
                                <span class="table-shared-chip-muted">
                                    {{ methodLabels[item.method] || item.method }}
                                </span>
                            </template>

                            <template #total="{ item }">
                                <span class="table-shared-amount-mono">{{ $formatMoney(item.total) }}</span>
                            </template>

                            <template #actions="{ item }">
                                <div class="ui-table-actions">
                                    <Link 
                                        :href="route('payments.show', item.id)" 
                                        class="ui-table-action"
                                    >
                                        View
                                    </Link>
                                    <Link 
                                        v-if="$page.props.userPermissions.canEdit"
                                        :href="route('payments.edit', item.id)" 
                                        class="ui-table-action"
                                    >
                                        Edit
                                    </Link>
                                    <button 
                                        v-if="$page.props.userPermissions.canDelete"
                                        @click="deletePayment(item.id)"
                                        class="ui-table-action ui-table-action--danger"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </template>
                        </DataTable>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </AuthenticatedLayout>
</template>
