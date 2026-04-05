<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import { computed } from 'vue';

const props = defineProps({
    reimbursements: Array,
    totalReimbursements: Number,
});

const totalTransferred = computed(() => {
    return props.totalReimbursements ?? (props.reimbursements || []).reduce((sum, r) => sum + (r.amount || 0), 0);
});

const headers = [
    { key: 'reimbursement_code', label: 'Code', sortable: true, filterable: true, class: 'table-shared-col-code' },
    { key: 'date', label: 'Date', sortable: true, filterable: true, class: 'table-relay-moves-col-date' },
    { key: 'from_person', label: 'From', sortable: true, filterable: true },
    { key: 'to_person', label: 'To', sortable: true, filterable: true },
    { key: 'amount', label: 'Amount', sortable: true, filterable: false, type: 'number', class: 'table-relay-moves-col-right' },
    { key: 'expense_detail', label: 'Linked Expense', sortable: false, filterable: true },
    { key: 'actions', label: 'Actions', sortable: false, filterable: false, class: 'table-shared-col-center' },
];

const deleteReimbursement = (id) => {
    if (confirm('Are you sure you want to delete this transfer?')) {
        router.delete(route('internal-reimbursements.destroy', id));
    }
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
    <Head title="Internal Transfers (Person-to-Person)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Internal Transfers
                    </h2>
                    <p class="ui-subtitle">Manage monetary movements between committee members.</p>
                </div>
                <Link 
                    v-if="$page.props.userPermissions.canCreate"
                    :href="route('internal-reimbursements.create')" 
                    class="ui-button ui-button--primary"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    New Transfer
                </Link>
            </div>
        </template>

        <div class="table-relay-moves">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious">
                <!-- Guide -->
                <div class="ui-guide">
                    <div class="ui-guide-accent brand-accent-y"></div>
                    <div class="ui-guide-body">
                        <div class="ui-guide-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">What is this?</h3>
                            <p class="ui-guide-text">
                                Use this for money moving between two people (e.g. LIC pays Member). Examples: Giving a Cash Advance, Settling a Debt, or Reimbursing a friend.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Totals -->
                <div class="totals-grid totals-grid--2 totals-grid--3">
                    <div class="total-card total-card--cyan">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Transferred</dt>
                        <dd class="total-value">{{ $formatMoney(totalTransferred) }}</dd>
                    </div>
                </div>

                <div class="ui-table-card">
                    <div class="ui-table-body">
                        <DataTable 
                            :items="reimbursements" 
                            :headers="headers"
                            :items-per-page="50"
                            class="records-table"
                        >
                            <template #reimbursement_code="{ item }">
                                <Link 
                                    :href="route('internal-reimbursements.show', item.id)" 
                                    class="table-shared-code-link-cyan"
                                >
                                    {{ item.reimbursement_code }}
                                </Link>
                            </template>

                            <template #date="{ item }">
                                <span class="table-relay-moves-date">{{ item.date ? $formatDate(item.date) : '—' }}</span>
                            </template>

                            <template #from_person="{ item }">
                                <div v-if="item.from_person" class="table-shared-person">
                                    <div class="table-shared-person-badge">
                                        {{ item.from_person.name.substring(0, 2).toUpperCase() }}
                                    </div>
                                    <div class="shared-detail-col">
                                        <span class="table-shared-person-name">{{ item.from_person.name }}</span>
                                        <span class="table-shared-person-role">{{ roleLabels[item.from_person.role] || 'Member' }}</span>
                                    </div>
                                </div>
                                <span v-else class="table-relay-moves-person-empty">—</span>
                            </template>

                            <template #to_person="{ item }">
                                <div v-if="item.to_person" class="table-shared-person">
                                    <div class="table-shared-person-badge">
                                        {{ item.to_person.name.substring(0, 2).toUpperCase() }}
                                    </div>
                                    <div class="shared-detail-col">
                                        <span class="table-shared-person-name">{{ item.to_person.name }}</span>
                                        <span class="table-shared-person-role">{{ roleLabels[item.to_person.role] || 'Member' }}</span>
                                    </div>
                                </div>
                                <span v-else class="table-relay-moves-person-empty">—</span>
                            </template>

                            <template #amount="{ item }">
                                <span class="table-relay-moves-amount">{{ $formatMoney(item.amount) }}</span>
                            </template>

                            <template #expense_detail="{ item }">
                                <Link 
                                    v-if="item.expense_detail"
                                    :href="route('expenses.show', item.expense_detail.expense_id)" 
                                    class="table-relay-moves-record-link"
                                >
                                    {{ item.expense_detail.detail_code }}
                                </Link>
                                <span v-else class="table-relay-moves-record-empty">Internal Only</span>
                            </template>

                            <template #actions="{ item }">
                                <div class="ui-table-actions">
                                    <Link 
                                        :href="route('internal-reimbursements.show', item.id)"
                                        class="ui-table-action"
                                    >
                                        View
                                    </Link>
                                    <Link 
                                        v-if="$page.props.userPermissions.canEdit"
                                        :href="route('internal-reimbursements.edit', item.id)" 
                                        class="ui-table-action"
                                    >
                                        Edit
                                    </Link>
                                    <button 
                                        v-if="$page.props.userPermissions.canDelete"
                                        @click="deleteReimbursement(item.id)"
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
