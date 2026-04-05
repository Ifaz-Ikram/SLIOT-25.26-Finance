<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    budgetLine: Object,
    details: Array,
});

const getVarianceClass = (variance) => {
    if (variance >= 0) return 'shared-detail-variance--positive';
    return 'shared-detail-variance--negative';
};

const deleteBudgetLine = () => {
    if (confirm('Are you sure you want to delete this budget line?')) {
        router.delete(route('budget-lines.destroy', props.budgetLine.id));
    }
};

const utilizationPercentage = computed(() => {
    if (props.budgetLine.allocated === 0) return 0;
    return (props.budgetLine.spent / props.budgetLine.allocated) * 100;
});
</script>

<template>
    <Head :title="`Budget Line ${budgetLine.code}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <Link :href="route('budget-lines.index')" class="ui-back-link">
                        <span class="ui-back-icon">←</span>
                        Back
                    </Link>
                    <div>
                        <h2 class="ui-title">
                            {{ budgetLine.name }}
                        </h2>
                        <div class="shared-allocation-meta">
                            <span class="shared-allocation-code">{{ budgetLine.code }}</span>
                            <span class="shared-allocation-category">{{ budgetLine.category }}</span>
                        </div>
                    </div>
                </div>
                
                <div class="ui-header-actions">
                    <Link 
                        v-if="$page.props.userPermissions.canEdit"
                        :href="route('budget-lines.edit', budgetLine.id)" 
                        class="ui-outline-btn ui-outline-btn--cyan"
                    >
                        Edit Line
                    </Link>
                    <button 
                         v-if="$page.props.userPermissions.canDelete"
                        @click="deleteBudgetLine"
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
                    
                    <!-- Left Sidebar (Stats & Metrics) -->
                    <div class="form-stack">
                        
                        <!-- Utilization Card -->
                        <div class="shared-detail-card shared-record-card--stats">
                            <h3 class="shared-detail-card-label shared-detail-block">Budget Utilization</h3>
                            
                            <!-- Progress Bar -->
                            <div class="shared-detail-progress shared-detail-amount--mb">
                                <div class="shared-detail-progress-header shared-detail-progress-header--roomy">
                                    <span class="shared-detail-progress-label shared-detail-progress-label--cyan-sm">Used</span>
                                    <span class="shared-detail-progress-value shared-detail-progress-value--strong-sm">{{ Math.min(100, Math.round(utilizationPercentage)) }}%</span>
                                </div>
                                <div class="shared-detail-progress-track shared-detail-progress-track--thick">
                                    <div 
                                        :style="{ width: Math.min(100, utilizationPercentage) + '%' }" 
                                        class="shared-detail-progress-bar shared-detail-progress-bar--animated"
                                    ></div>
                                </div>
                            </div>

                            <!-- Metrics -->
                            <div class="shared-detail-info-col">
                                <div class="shared-detail-col">
                                    <div class="shared-allocation-metric-label">Total Allocated</div>
                                    <div class="shared-allocation-metric-value shared-allocation-metric-value--large">{{ $formatMoney(budgetLine.allocated) }}</div>
                                </div>
                                
                                <div class="shared-allocation-metric-grid">
                                    <div class="shared-detail-col">
                                        <div class="shared-allocation-metric-label">Spent</div>
                                        <div class="shared-allocation-metric-value">{{ $formatMoney(budgetLine.spent) }}</div>
                                    </div>
                                    <div class="shared-detail-col shared-detail-align-right">
                                        <div class="shared-allocation-metric-label">Remaining</div>
                                        <div class="shared-allocation-metric-value shared-detail-variance" :class="getVarianceClass(budgetLine.variance)">{{ $formatMoney(budgetLine.variance) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                         <!-- Metadata / Notes -->
                        <div class="shared-detail-card shared-detail-card--padded">
                            <div class="shared-detail-block">
                                <h4 class="shared-detail-label-cyan">Notes</h4>
                                <p class="shared-allocation-notes-text">
                                    {{ budgetLine.notes || 'No specific notes.' }}
                                </p>
                            </div>

                             <div class="shared-allocation-notes-meta">
                                <span class="shared-allocation-notes-status-label">Status</span>
                                <span class="shared-allocation-notes-status-value">{{ budgetLine.status || 'Active' }}</span>
                            </div>
                        </div>

                    </div>

                    <!-- Right Main Area (Transactions) -->
                    <div class="form-stack">
                        <div class="shared-detail-card shared-detail-table-card">
                             <div class="shared-detail-table-header">
                                <h3 class="shared-detail-table-title">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-detail-table-title-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                    Related Expenses
                                </h3>
                                <div class="shared-detail-table-count">Total: {{ details.length }} Records</div>
                            </div>

                            <div class="shared-detail-table-scroll">
                                <table class="shared-detail-table">
                                    <thead class="shared-allocation-thead">
                                        <tr>
                                            <th class="shared-allocation-th">Item / Description</th>
                                            <th class="shared-allocation-th">Ref Expense</th>
                                            <th class="shared-allocation-th shared-detail-th--nowrap">Date</th>
                                            <th class="shared-allocation-th shared-detail-th--right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="expense in details" :key="expense.id" class="shared-allocation-row">
                                            <td class="shared-allocation-cell">
                                                <div class="shared-value-strong-sm">{{ expense.description || '—' }}</div>
                                            </td>
                                            <td class="shared-allocation-cell">
                                                <div class="shared-allocation-ref-title">{{ expense.title }}</div>
                                                <div class="shared-allocation-ref-meta">
                                                    <span class="shared-allocation-ref-code">{{ expense.expense_code }}</span>
                                                </div>
                                            </td>
                                            <td class="shared-allocation-cell shared-detail-th--nowrap">
                                                <div class="shared-allocation-date">{{ $formatDate(expense.date) }}</div>
                                            </td>
                                            <td class="shared-allocation-cell shared-detail-th--right">
                                                <div class="shared-detail-amount-value">{{ $formatMoney(expense.spent) }}</div>
                                            </td>
                                        </tr>
                                         <tr v-if="details.length === 0">
                                            <td colspan="3" class="shared-detail-empty">
                                                <span class="shared-detail-empty-text">-- No expenses recorded for this line --</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="shared-detail-tfoot">
                                        <tr>
                                            <td colspan="2" class="shared-detail-total-label">Total Spent</td>
                                            <td class="shared-allocation-cell shared-detail-th--right">
                                                <span class="shared-detail-total-value">{{ $formatMoney(budgetLine.spent) }}</span>
                                            </td>
                                        </tr>
                                    </tfoot>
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
