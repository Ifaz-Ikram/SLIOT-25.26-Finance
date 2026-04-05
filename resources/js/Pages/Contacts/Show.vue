<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    contact: Object,
    history: Array,
    stats: Object,
});

const typeLabels = {
    member: 'Member',
    vendor: 'Vendor',
    external: 'External',
};

const getBalanceVariant = (value) => {
    if (value > 0) return 'liability';
    if (value < 0) return 'asset';
    return 'settled';
};

const getTransactionBadge = (item) => {
    if (item.type === 'expense_paid') return { class: 'shared-party-transaction-badge--warning', label: 'Expense', sign: '+' };
    if (item.type === 'advance_received') return { class: 'shared-party-transaction-badge--cyan', label: 'Advance', sign: '-' };
    if (item.type === 'transfer_out') return { class: 'shared-party-transaction-badge--warning', label: 'Transfer Out', sign: '+' };
    if (item.type === 'transfer_in') return { class: 'shared-party-transaction-badge--cyan', label: 'Transfer In', sign: '-' };
    if (item.type === 'payment_made') return { class: 'shared-party-transaction-badge--warning', label: 'Payment Out', sign: '+' };
    if (item.type === 'payment_received') return { class: 'shared-party-transaction-badge--success', label: 'Payment', sign: '-' };
    return { class: 'shared-party-transaction-badge--neutral', label: 'Other', sign: '' };
};
</script>

<template>
    <Head :title="`Contact ${contact.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <Link :href="route('contacts.index')" class="ui-back-link">
                        <span class="ui-back-icon">←</span>
                        Back
                    </Link>
                    <div>
                        <h2 class="ui-title">
                            {{ contact.name }}
                        </h2>
                        <div class="shared-detail-meta-row">
                            <span class="shared-party-badge shared-mono-muted">
                                {{ contact.contact_code }}
                            </span>
                            <span class="shared-party-badge shared-party-badge--type">
                                {{ typeLabels[contact.type] || contact.type }}
                            </span>
                        </div>
                    </div>
                </div>
                
                <div v-if="$page.props.userPermissions.canEdit" class="ui-header-actions">
                    <Link 
                        :href="route('contacts.edit', contact.id)" 
                        class="ui-outline-btn ui-outline-btn--cyan"
                    >
                        Edit Contact
                    </Link>
                </div>
            </div>
        </template>

        <div class="shared-detail">
            <div class="ui-section ui-section--roomy">
                <div class="ui-container">
                    <div class="shared-detail-grid shared-detail-page-grid">
                    
                    <!-- Left Sidebar (Stats & Info) -->
                    <div class="form-stack">
                        
                        <!-- Net Balance Card -->
                        <div
                            class="shared-detail-card shared-detail-card--elevated shared-record-card--stats"
                            :class="`shared-party-net-card--${getBalanceVariant(stats.net_balance)}`"
                        >
                             
                             <div class="shared-party-net-watermark">
                                <svg xmlns="http://www.w3.org/2000/svg" class="shared-party-net-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     :class="`shared-party-net-icon--${getBalanceVariant(stats.net_balance)}`">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>

                            <h3 class="shared-detail-card-label shared-layer-foreground">Net Balance</h3>
                            <div class="shared-layer-foreground">
                                <span
                                    class="shared-party-net-amount"
                                    :class="`shared-party-net-amount--${getBalanceVariant(stats.net_balance)}`"
                                >
                                    {{ $formatMoney(Math.abs(stats.net_balance)) }}
                                </span>
                                <span
                                    class="shared-party-net-chip"
                                    :class="`shared-party-net-chip--${getBalanceVariant(stats.net_balance)}`"
                                >
                                    {{ stats.net_balance > 0 ? 'Payable (Liability)' : (stats.net_balance < 0 ? 'Holding Cash (Asset)' : 'Settled') }}
                                </span>
                            </div>
                        </div>

                        <!-- Secondary Stats -->
                        <div class="totals-grid">
                            <!-- Claims -->
                            <div class="total-card shared-party-stat-card--amber">
                                <div class="total-watermark">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="total-icon shared-color-amber" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <h4 class="total-label shared-color-amber">Total Expenditures</h4>
                                <p class="total-value">{{ $formatMoney(stats.total_claims) }}</p>
                            </div>

                            <!-- Received -->
                            <div class="total-card shared-party-stat-card--cyan">
                                <div class="total-watermark">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="total-icon shared-color-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v16m8-8H4" />
                                    </svg>
                                </div>
                                <h4 class="total-label shared-color-cyan">Total Received</h4>
                                <p class="total-value">{{ $formatMoney(stats.total_received) }}</p>
                            </div>
                        </div>

                        <!-- Profile Meta -->
                        <div class="shared-detail-card shared-detail-card--padded">
                            <div class="shared-party-profile-header">
                                <div class="shared-party-avatar">
                                    {{ contact.name.substring(0, 2).toUpperCase() }}
                                </div>
                                <div>
                                    <div class="shared-party-profile-label">Contact ID</div>
                                    <div class="shared-party-profile-value">{{ contact.contact_code }}</div>
                                </div>
                            </div>
                            <div class="shared-detail-stack-divider shared-detail-stack-divider--pt-sm">
                                <div class="shared-detail-row">
                                    <span class="shared-color-muted">Since</span>
                                    <span class="shared-mono-muted">{{ $formatDate(contact.created_at) }}</span>
                                </div>
                                <div class="shared-detail-row">
                                    <span class="shared-color-muted">Transactions</span>
                                    <span class="shared-mono-muted">{{ history.length }}</span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Right Main Area (History) -->
                    <div class="form-stack">
                        <div class="shared-detail-card shared-detail-table-card">
                            <div class="shared-detail-table-header">
                                <h3 class="shared-detail-table-title">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-table-title-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    History
                                </h3>
                                <div class="shared-detail-table-count">Last 50 Records</div>
                            </div>

                            <div class="shared-detail-table-scroll">
                                <table class="shared-detail-table">
                                    <thead class="shared-detail-thead">
                                        <tr>
                                            <th class="shared-detail-th shared-detail-th--nowrap">Date</th>
                                            <th class="shared-detail-th">Description</th>
                                            <th class="shared-detail-th shared-party-th--center">Type</th>
                                            <th class="shared-detail-th shared-detail-th--right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(item, index) in history" :key="index" class="shared-table-row">
                                            <td class="shared-detail-cell shared-detail-th--nowrap">
                                                <div class="shared-party-date">{{ item.date_human ? $formatDate(item.date_human) : '—' }}</div>
                                            </td>
                                            <td class="shared-detail-cell shared-party-cell--description">
                                                <div class="shared-party-description">
                                                    <Link 
                                                        v-if="item.action_url" 
                                                        :href="item.action_url" 
                                                        class="shared-party-description-link"
                                                    >
                                                        {{ item.description }}
                                                    </Link>
                                                    <span v-else>
                                                        {{ item.description }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="shared-detail-cell shared-party-cell--center">
                                                <span 
                                                    class="shared-party-transaction-badge"
                                                    :class="getTransactionBadge(item).class"
                                                >
                                                    {{ getTransactionBadge(item).label }}
                                                </span>
                                            </td>
                                            <td class="shared-detail-cell shared-detail-th--right">
                                                <span 
                                                    class="shared-party-amount"
                                                    :class="item.is_claim ? 'shared-color-amber' : 'shared-color-cyan'"
                                                >
                                                     {{ getTransactionBadge(item).sign }}{{ $formatMoney(item.amount).replace('Rs. ', '') }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr v-if="history.length === 0">
                                            <td colspan="4" class="shared-detail-empty">
                                                <span class="shared-detail-empty-text">-- No transaction history found --</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Contact Show Styles */
</style>
