<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';

const props = defineProps({
    contacts: Array,
});

const typeLabels = {
    member: 'Member',
    vendor: 'Vendor',
    external: 'External',
};

const headers = [
    { key: 'contact_code', label: 'Code', sortable: true, filterable: true, class: 'table-shared-col-code' },
    { key: 'name', label: 'Name', sortable: true, filterable: true },
    { key: 'type', label: 'Category', sortable: true, filterable: true },
    { key: 'total_claims', label: 'Total Claims', sortable: true, filterable: false, type: 'number', class: 'table-shared-col-amount' },
    { key: 'total_received', label: 'Total Received', sortable: true, filterable: false, type: 'number', class: 'table-shared-col-amount' },
    { key: 'net_balance', label: 'Net Balance', sortable: true, filterable: false, type: 'number', class: 'table-shared-col-right' },
];

const totalPayable = props.contacts
    .filter(p => p.net_balance > 0)
    .reduce((sum, p) => sum + p.net_balance, 0);

const totalCashInHand = props.contacts
    .filter(p => p.net_balance < 0)
    .reduce((sum, p) => sum + Math.abs(p.net_balance), 0);

const netPosition = totalCashInHand - totalPayable;
const netPositionLabel = netPosition >= 0 ? 'Net Surplus' : 'Net Liability';
const netPositionIcon = netPosition >= 0 
    ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />'
    : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />';

const getTypeBadgeClass = (type) => {
    switch (type) {
        case 'member':
            return 'table-parties-summary-type-badge--member';
        case 'vendor':
            return 'table-parties-summary-type-badge--vendor';
        case 'external':
            return 'table-parties-summary-type-badge--external';
        default:
            return 'table-shared-type-badge--default';
    }
};

const netPositionState = netPosition >= 0 ? 'positive' : 'negative';
const netPositionCardClass = netPositionState === 'positive' ? 'total-card--success' : 'total-card--danger';
</script>

<template>
    <Head title="Operational Balances" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header-left">
                <div>
                    <h2 class="ui-title">
                        Balance Summary
                    </h2>
                    <p class="ui-subtitle">Liabilities and funds held by team members and vendors.</p>
                </div>
            </div>
        </template>

        <div class="table-parties-summary">
            <div class="ui-section">
                <div class="ui-container ui-container--spacious">
                

                <!-- Guide: Balance Logic (Full Width) -->
                <div class="ui-guide">
                    <div class="ui-guide-accent brand-accent-y"></div>
                    <div class="ui-guide-body">
                        <div class="ui-guide-icon-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ui-guide-texts">
                            <h3 class="ui-guide-title">Balance Logic</h3>
                            <div class="table-parties-summary-guide-list">
                                <div class="table-parties-summary-guide-item">
                                    <span class="table-parties-summary-guide-dot table-parties-summary-guide-dot--danger"></span>
                                    <span class="ui-guide-text">
                                        <strong class="table-parties-summary-guide-strong table-shared-color-negative">Payable:</strong> You owe them money.
                                    </span>
                                </div>
                                <div class="table-parties-summary-guide-item">
                                    <span class="table-parties-summary-guide-dot table-parties-summary-guide-dot--success"></span>
                                    <span class="ui-guide-text">
                                        <strong class="table-parties-summary-guide-strong table-shared-color-positive">Holds Cash:</strong> They hold funds.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Grid (3 columns) -->
                <div class="totals-grid totals-grid--3">
                    
                    <!-- Stat: Payable -->
                    <div class="total-card total-card--danger">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Payable</dt>
                        <dd class="total-value">{{ $formatMoney(totalPayable) }}</dd>
                        <p class="table-parties-summary-stat-foot">Total pending reimbursements</p>
                    </div>

                    <!-- Stat: Cash in Hand -->
                    <div class="total-card total-card--success">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Cash in Hand</dt>
                        <dd class="total-value">{{ $formatMoney(totalCashInHand) }}</dd>
                        <p class="table-parties-summary-stat-foot">Funds held by contacts</p>
                    </div>

                    <!-- Stat: Net Position -->
                    <div class="total-card" :class="netPositionCardClass">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" v-html="netPositionIcon"></svg>
                        </div>
                        <dt class="total-label">{{ netPositionLabel }}</dt>
                        <dd class="total-value">{{ $formatMoney(Math.abs(netPosition)) }}</dd>
                        <p class="table-parties-summary-stat-foot">Balance of all operational funds</p>
                    </div>
                </div>


                <!-- Detailed Breakdown -->
                <div class="ui-table-card">
                    <div class="ui-table-body">
                        <DataTable 
                            :items="contacts" 
                            :headers="headers"
                            :items-per-page="100"
                            class="table-parties-summary-table"
                        >
                        <template #contact_code="{ item }">
                            <Link 
                                :href="route('contacts.show', item.id)" 
                                class="table-shared-code-link-cyan"
                            >
                                {{ item.contact_code }}
                            </Link>
                        </template>

                        <template #name="{ item }">
                            <Link 
                                :href="route('contacts.show', item.id)"
                                class="table-parties-summary-name-link"
                            >
                                {{ item.name }}
                            </Link>
                        </template>

                        <template #type="{ item }">
                            <span 
                                class="table-shared-type-badge"
                                :class="getTypeBadgeClass(item.type)"
                            >
                                {{ typeLabels[item.type] || item.type }}
                            </span>
                        </template>

                        <template #total_claims="{ item }">
                            <span class="table-parties-summary-amount" :class="item.total_claims > 0 ? 'table-shared-color-warning-strong' : 'table-parties-summary-amount--muted'">
                                {{ $formatMoney(item.total_claims).replace('Rs. ', '') }}
                            </span>
                        </template>

                        <template #total_received="{ item }">
                            <span class="table-parties-summary-amount" :class="item.total_received > 0 ? 'table-shared-color-cyan-strong' : 'table-parties-summary-amount--muted'">
                                {{ $formatMoney(item.total_received).replace('Rs. ', '') }}
                            </span>
                        </template>

                        <template #net_balance="{ item }">
                            <div class="table-parties-summary-balance-wrap">
                                <template v-if="item.net_balance > 0">
                                    <span class="table-parties-summary-balance-badge table-parties-summary-balance-badge--payable">PAYABLE: {{ $formatMoney(item.net_balance).replace('Rs. ', '') }}</span>
                                </template>
                                <template v-else-if="item.net_balance < 0">
                                    <span class="table-parties-summary-balance-badge table-parties-summary-balance-badge--hold">HOLDS CASH: {{ $formatMoney(Math.abs(item.net_balance)).replace('Rs. ', '') }}</span>
                                </template>
                                <template v-else>
                                    <span class="table-parties-summary-balance-badge table-parties-summary-balance-badge--settled">SETTLED</span>
                                </template>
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
