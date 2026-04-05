<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import { computed } from 'vue';

const props = defineProps({
    inflows: Array,
    totalInflows: Number,
});

const totalReceived = computed(() => {
    return props.totalInflows ?? (props.inflows || []).reduce((sum, inflow) => sum + (inflow.amount || 0), 0);
});

const headers = [
    { key: 'inflow_code', label: 'Code', sortable: true, filterable: true, class: 'table-shared-col-code' },
    { key: 'date', label: 'Date', sortable: true, filterable: true, class: 'table-shared-col-date' },
    { key: 'reference', label: 'Bank Ref', sortable: true, filterable: true, class: 'table-shared-col-mono' },
    { key: 'amount', label: 'Amount', sortable: true, filterable: false, type: 'number', class: 'table-shared-col-amount' },
    { key: 'files', label: 'Proof', sortable: false, filterable: false, class: 'table-donor-receipts-col-files' },
    { key: 'actions', label: 'Actions', sortable: false, filterable: false, class: 'table-shared-col-center' },
];

const deleteInflow = (id) => {
    if (confirm('Are you sure you want to delete this inflow record?')) {
        router.delete(route('sponsor-inflows.destroy', id));
    }
};
</script>

<template>
    <Head title="Sponsor Inflows (Money In)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Sponsor Inflows
                    </h2>
                    <p class="ui-subtitle">Track incoming funds from sponsors.</p>
                </div>
                <Link 
                    v-if="$page.props.userPermissions.canCreate"
                    :href="route('sponsor-inflows.create')" 
                    class="ui-button ui-button--primary"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    Record Inflow
                </Link>
            </div>
        </template>

        <div class="table-donor-receipts">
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
                                Use this when SLT-Mobitel or other sponsors transfer money to the CS&ES account. It records the "source" of funds coming IN to the organization.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Totals -->
                <div class="totals-grid totals-grid--2 totals-grid--3">
                    <div class="total-card total-card--success">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Received from Sponsor (SLT)</dt>
                        <dd class="total-value">{{ $formatMoney(totalReceived) }}</dd>
                    </div>
                </div>

                <div class="ui-table-card">
                    <div class="ui-table-body">
                        <DataTable 
                            :items="inflows" 
                            :headers="headers"
                            :items-per-page="50"
                            class="records-table"
                        >
                            <template #inflow_code="{ item }">
                                <Link 
                                    :href="route('sponsor-inflows.show', item.id)" 
                                    class="table-shared-code-link-cyan table-shared-link-plain"
                                >
                                    {{ item.inflow_code }}
                                </Link>
                            </template>

                            <template #date="{ item }">
                                <span class="table-donor-receipts-date">{{ item.date ? $formatDate(item.date) : '—' }}</span>
                            </template>

                            <template #reference="{ item }">
                                <span class="table-donor-receipts-reference">{{ item.reference || '—' }}</span>
                            </template>

                            <template #amount="{ item }">
                                <span class="table-donor-receipts-amount">{{ $formatMoney(item.amount) }}</span>
                            </template>

                            <template #files="{ item }">
                                <div v-if="item.files && item.files.length" class="table-donor-receipts-file-list">
                                    <a 
                                        v-for="file in item.files" 
                                        :key="file.id"
                                        :href="'https://drive.google.com/file/d/' + file.drive_file_id + '/view'"
                                        target="_blank"
                                        class="table-donor-receipts-file-link"
                                        :title="file.file_name"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="shared-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
                                    </a>
                                </div>
                                <span v-else class="table-shared-empty-mono">NONE</span>
                            </template>

                            <template #actions="{ item }">
                                <div class="ui-table-actions">
                                    <Link 
                                        :href="route('sponsor-inflows.show', item.id)" 
                                        class="ui-table-action"
                                    >
                                        View
                                    </Link>
                                    <Link 
                                        v-if="$page.props.userPermissions.canEdit"
                                        :href="route('sponsor-inflows.edit', item.id)" 
                                        class="ui-table-action"
                                    >
                                        Edit
                                    </Link>
                                    <button 
                                        v-if="$page.props.userPermissions.canDelete"
                                        @click="deleteInflow(item.id)"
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
