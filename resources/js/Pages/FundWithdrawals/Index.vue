<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import { computed } from 'vue';

const props = defineProps({
    advances: Array,
    byPerson: Array,
});

const deleteAdvance = (id) => {
    if (confirm('Are you sure you want to delete this withdrawal?')) {
        router.delete(route('cash-advances.destroy', id));
    }
};

const headers = [
    { key: 'advance_ref', label: 'Reference', sortable: true, filterable: true, class: 'table-shared-col-mono' },
    { key: 'date', label: 'Date', sortable: true, filterable: true, class: 'table-shared-col-mono' },
    { key: 'person', label: 'Person', sortable: true, filterable: true },
    { key: 'method', label: 'Method', sortable: true, filterable: true },
    { key: 'amount', label: 'Amount', sortable: true, filterable: false, type: 'number', class: 'table-shared-col-right' },
    { key: 'actions', label: 'Actions', sortable: false, filterable: false, class: 'table-shared-col-center' },
];

const methodLabels = {
    cash: 'Cash',
    bank_transfer: 'Bank Transfer',
    cheque: 'Cheque',
    online: 'Online',
};

const totalAdvances = computed(() => {
    return (props.advances || []).reduce((sum, a) => sum + (a.amount || 0), 0);
});
</script>

<template>
    <Head title="Fund Withdrawals (Bank to Person)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Fund Withdrawals
                    </h2>
                    <p class="ui-subtitle">Manage outbound cash flow from bank accounts to committee members.</p>
                </div>
                <Link 
                    v-if="$page.props.userPermissions.canCreate"
                    :href="route('cash-advances.create')" 
                    class="ui-button ui-button--primary"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    New Withdrawal
                </Link>
            </div>
        </template>

        <div class="table-treasury-disbursements">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious">
                <!-- Guide -->
                <div class="ui-guide">
                    <div class="ui-guide-accent brand-accent-y"></div>
                    <div class="ui-guide-body">
                        <div class="ui-guide-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">When to use this?</h3>
                            <p class="ui-guide-text">
                                Use this ONLY when you Withdraw Cash from the Bank to give to a committee member (e.g. Treasurer). This tracks money leaving the Bank Account and entering a Person's hand (Cash Float).
                            </p>
                        </div>
                    </div>
                </div>

                <div v-if="byPerson && byPerson.length > 0" class="totals-grid totals-grid--2 totals-grid--3">
                    <div 
                        v-for="item in byPerson" 
                        :key="item.person.id"
                        class="total-card total-card--cyan"
                    >
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="total-label">{{ item.person.name }}</div>
                        <div class="total-value">{{ $formatMoney(item.amount) }}</div>
                    </div>
                </div>

                <div v-else class="table-treasury-disbursements-empty">No withdrawals yet</div>

                <div class="ui-table-card">
                    <div class="ui-table-body">
                        <DataTable 
                            :items="advances" 
                            :headers="headers"
                            :items-per-page="50"
                            class="records-table"
                        >
                            <template #advance_ref="{ item }">
                                <Link 
                                    :href="route('cash-advances.show', item.id)" 
                                    class="table-shared-code-link-cyan"
                                >
                                    {{ item.advance_ref }}
                                </Link>
                            </template>

                            <template #date="{ item }">
                                <span class="table-shared-date-mono">{{ item.date ? $formatDate(item.date) : '—' }}</span>
                            </template>

                            <template #person="{ item }">
                                <span class="table-treasury-disbursements-person">{{ item.person?.name || '—' }}</span>
                            </template>

                            <template #method="{ item }">
                                <span class="table-shared-chip-muted">
                                    {{ methodLabels[item.method] || item.method }}
                                </span>
                            </template>

                            <template #amount="{ item }">
                                <span class="table-shared-amount-mono">{{ $formatMoney(item.amount) }}</span>
                            </template>

                            <template #actions="{ item }">
                                <div class="ui-table-actions">
                                    <Link 
                                        :href="route('cash-advances.show', item.id)" 
                                        class="ui-table-action"
                                    >
                                        View
                                    </Link>
                                    <Link 
                                        v-if="$page.props.userPermissions.canEdit"
                                        :href="route('cash-advances.edit', item.id)" 
                                        class="ui-table-action"
                                    >
                                        Edit
                                    </Link>
                                    <button 
                                        v-if="$page.props.userPermissions.canDelete"
                                        @click="deleteAdvance(item.id)"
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
