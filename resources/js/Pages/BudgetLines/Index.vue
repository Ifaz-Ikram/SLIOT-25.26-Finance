<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import { computed } from 'vue';

const props = defineProps({
    budgetLines: Array,
});

const totalAllocated = computed(() => {
    return (props.budgetLines || []).reduce((sum, line) => sum + (line.allocated || 0), 0);
});

const groupedLines = computed(() => {
    const groups = {};
    const unassigned = [];
    
    (props.budgetLines || []).forEach(line => {
        if (!line.phase_name) {
            unassigned.push(line);
        } else {
            if (!groups[line.phase_name]) {
                groups[line.phase_name] = [];
            }
            groups[line.phase_name].push(line);
        }
    });

    const sortedGroups = Object.keys(groups).sort().map(name => {
        const items = groups[name];
        return { 
            name, 
            items,
            allocated: items.reduce((sum, item) => sum + (item.allocated || 0), 0),
            spent: items.reduce((sum, item) => sum + (item.spent || 0), 0),
            variance: items.reduce((sum, item) => sum + (item.variance || 0), 0),
        };
    });
    
    if (unassigned.length > 0) {
        sortedGroups.push({ 
            name: 'Unassigned', 
            items: unassigned,
            allocated: unassigned.reduce((sum, item) => sum + (item.allocated || 0), 0),
            spent: unassigned.reduce((sum, item) => sum + (item.spent || 0), 0),
            variance: unassigned.reduce((sum, item) => sum + (item.variance || 0), 0),
        });
    }
    
    return sortedGroups;
});

const totalSpent = computed(() => {
    return (props.budgetLines || []).reduce((sum, line) => sum + (line.spent || 0), 0);
});

const remainingBalance = computed(() => {
    return (props.budgetLines || []).reduce((sum, line) => sum + (line.variance || 0), 0);
});

const deleteBudgetLine = (id) => {
    if (confirm('Are you sure you want to delete this budget line?')) {
        router.delete(route('budget-lines.destroy', id), {
            onError: (errors) => {
                 alert('Could not delete budget line. There might be existing expenses linked to it.');
            }
        });
    }
};

const headers = [
    { key: 'code', label: 'Code', sortable: true, filterable: true, class: 'table-shared-col-code' },
    { key: 'category', label: 'Category', sortable: true, filterable: true },
    { key: 'name', label: 'Name', sortable: true, filterable: true },
    { key: 'status', label: 'Status', sortable: true, filterable: true },
    { key: 'allocated', label: 'Allocated', sortable: true, filterable: false, class: 'table-shared-col-right' },
    { key: 'spent', label: 'Spent', sortable: true, filterable: false, class: 'table-shared-col-right' },
    { key: 'variance', label: 'Remaining', sortable: true, filterable: false, class: 'table-shared-col-right' },
    { key: 'actions', label: 'Actions', sortable: false, filterable: false, class: 'table-shared-col-center' },
];
</script>

<template>
    <Head title="Budget Lines (Allocations)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Budget Lines
                    </h2>
                    <p class="ui-subtitle">Define categories and track spending limits.</p>
                </div>
                <Link 
                    v-if="$page.props.userPermissions.canCreate"
                    :href="route('budget-lines.create')" 
                    class="ui-button ui-button--primary"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    New Budget Line
                </Link>
            </div>
        </template>

        <div class="table-allocation-lines">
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
                            <h3 class="ui-guide-title">About Allocations</h3>
                            <p class="ui-guide-text">
                                Define your Budget Categories here. Every expense must belong to a Budget Line. Allocated amounts help track spending vs limits.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Financial Stats Row -->
                <div class="totals-grid totals-grid--3">
                    <!-- Total Allocated -->
                    <div class="total-card">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 5h3m-3 4h3m-6 0h.01M9 10h.01" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Allocated</dt>
                        <dd class="total-value">{{ $formatMoney(totalAllocated) }}</dd>
                    </div>

                    <!-- Total Spent -->
                    <div class="total-card total-card--success">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Spent</dt>
                        <dd class="total-value">{{ $formatMoney(totalSpent) }}</dd>
                    </div>

                    <!-- Remaining -->
                    <div class="total-card total-card--warning">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <dt class="total-label">Remaining</dt>
                        <dd class="total-value">{{ $formatMoney(remainingBalance) }}</dd>
                    </div>
                </div>

                <!-- Main Content (Tables Grouped By Phase) -->
                <div class="space-y-6">
                    <div v-for="group in groupedLines" :key="group.name" class="ui-table-card mb-6">
                        <!-- Group Header -->
                        <div class="px-6 py-4 border-b border-[var(--border-subtle)] bg-[var(--surface-2)] flex justify-between items-center rounded-t-lg">
                            <h3 class="text-lg font-bold" :class="group.name === 'Unassigned' ? 'text-[var(--text-muted)]' : 'text-[var(--brand-cyan)]'">
                                {{ group.name }}
                            </h3>
                            <span class="text-xs text-[var(--text-muted)] uppercase tracking-wider font-mono bg-[var(--surface-3)] px-3 py-1 rounded-full shadow-inner">
                                {{ group.items.length }} Items
                            </span>
                        </div>
                        <div class="ui-table-body">
                            <DataTable 
                                :items="group.items" 
                                :headers="headers"
                                :items-per-page="50"
                                class="records-table"
                            >
                            <template #code="{ item }">
                                <Link 
                                    :href="route('budget-lines.show', item.id)" 
                                    class="table-shared-code-link-cyan"
                                >
                                    {{ item.code }}
                                </Link>
                            </template>

                            <template #category="{ item }">
                                <span class="table-shared-chip-muted">
                                    {{ item.category }}
                                </span>
                            </template>

                            <template #name="{ item }">
                                <div class="table-allocation-lines-name-block">
                                    <span class="table-shared-text-title">{{ item.name }}</span>
                                    <span v-if="item.notes" class="table-allocation-lines-note">
                                        {{ item.notes }}
                                    </span>
                                </div>
                            </template>

                            <template #status="{ item }">
                                <span 
                                    v-if="item.status === 'done'"
                                    class="table-shared-status table-shared-status--done"
                                >
                                    DONE
                                </span>
                                <span 
                                    v-else-if="item.status === 'ongoing'"
                                    class="table-shared-status table-shared-status--ongoing"
                                >
                                    ONGOING
                                </span>
                                <span 
                                    v-else-if="item.status === 'closed'"
                                    class="table-shared-status table-allocation-lines-status--closed"
                                >
                                    CLOSED
                                </span>
                                <span 
                                    v-else
                                    class="table-shared-status table-shared-status--warning"
                                >
                                    {{ item.status ? item.status.toUpperCase() : 'DRAFT' }}
                                </span>
                            </template>

                            <template #allocated="{ item }">
                                <span class="table-shared-amount-mono">{{ $formatMoney(item.allocated) }}</span>
                            </template>

                            <template #spent="{ item }">
                                <span class="table-shared-amount-mono">{{ $formatMoney(item.spent) }}</span>
                            </template>

                            <template #variance="{ item }">
                                <span 
                                    class="table-allocation-lines-variance"
                                    :class="item.variance < 0 ? 'table-shared-color-negative' : 'table-shared-color-positive'" 
                                >
                                    {{ $formatMoney(item.variance) }}
                                </span>
                            </template>

                            <template #actions="{ item }">
                                <div class="ui-table-actions">
                                    <Link 
                                        :href="route('budget-lines.show', item.id)" 
                                        class="ui-table-action"
                                    >
                                        View
                                    </Link>
                                    <Link 
                                        v-if="$page.props.userPermissions.canEdit"
                                        :href="route('budget-lines.edit', item.id)" 
                                        class="ui-table-action"
                                    >
                                        Edit
                                    </Link>
                                    <button 
                                        v-if="$page.props.userPermissions.canDelete"
                                        @click="deleteBudgetLine(item.id)"
                                        class="ui-table-action ui-table-action--danger"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </template>

                        </DataTable>
                    </div>
                    <!-- Totals Footer -->
                    <div class="px-6 py-4 bg-[var(--surface-2)] border-t border-[var(--border-subtle)] rounded-b-lg">
                        <div class="flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-8 text-sm font-mono uppercase tracking-wider text-[var(--text-muted)]">
                            <div>Total Allocated: <span class="pl-2 text-[var(--brand-cyan)] font-bold text-base">{{ $formatMoney(group.allocated) }}</span></div>
                            <div>Total Spent: <span class="pl-2 text-[var(--success-green)] font-bold text-base">{{ $formatMoney(group.spent) }}</span></div>
                            <div class="border-l border-[var(--border-subtle)] pl-8 ml-8">Variance: <span class="pl-2 font-bold text-base" :class="group.variance < 0 ? 'text-[var(--danger-red)] text-shadow-glow' : 'text-[var(--text-strong)]'">{{ $formatMoney(group.variance) }}</span></div>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </div>
    </AuthenticatedLayout>
</template>
