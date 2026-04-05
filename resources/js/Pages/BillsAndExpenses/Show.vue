<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import StatusBadge from '@/Components/StatusBadge.vue';
import { computed } from 'vue';

const props = defineProps({
    expense: Object,
    details: Array,
    attachments: Array,
    people: Array,
    budgetLines: Array,
});

const uniqueBudgetLines = computed(() => {
    const map = new Map();
    props.details.forEach(detail => {
        if (detail.budget_line) {
            map.set(detail.budget_line.id, detail.budget_line);
        }
    });
    return Array.from(map.values());
});

const hasUnallocatedItems = computed(() => props.details.some(detail => !detail.budget_line));

const uniqueCategories = computed(() => {
    const categories = new Set();
    props.details.forEach(detail => {
        if (detail.budget_line?.category) {
            categories.add(detail.budget_line.category);
        }
    });
    if (hasUnallocatedItems.value) {
        categories.add('Unallocated');
    }
    return Array.from(categories);
});

const categoryChips = computed(() => {
    if (uniqueCategories.value.length) {
        return uniqueCategories.value;
    }
    if (props.expense?.category) {
        return [props.expense.category];
    }
    return ['Unallocated'];
});

// Compute aggregated budget line info from details
const aggregatedBudgetLine = computed(() => {
    const uniqueLines = uniqueBudgetLines.value;
    
    if (uniqueLines.length === 0) return null;
    
    if (uniqueLines.length === 1) {
        return uniqueLines[0];
    }
    
    // Multiple budget lines - aggregate
    return {
        code: 'SPLIT',
        name: 'Multiple Lines',
        category: 'Various',
        allocated: uniqueLines.reduce((sum, l) => sum + (l.allocated || 0), 0),
        spent: uniqueLines.reduce((sum, l) => sum + (l.spent || 0), 0),
        balance: uniqueLines.reduce((sum, l) => sum + (l.balance || 0), 0),
    };
});

const deleteExpense = () => {
    if (confirm('Are you sure you want to delete this expense record?')) {
        router.delete(route('expenses.destroy', props.expense.id));
    }
};

const getVarianceClass = (variance) => {
    if (variance >= 0) return 'shared-detail-variance--positive';
    return 'shared-detail-variance--negative';
};

const getDriveUrl = (fileId) => {
    return `https://drive.google.com/file/d/${fileId}/view`;
};
</script>

<template>
    <Head :title="`Expense ${expense.expense_code}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <Link :href="route('expenses.index')" class="ui-back-link">
                        <span class="ui-back-icon">←</span>
                        Back
                    </Link>
                    <div>
                        <h2 class="ui-title">
                            Expense <span class="ui-text-cyan">Details</span>
                        </h2>
                        <div class="shared-detail-meta-row">
                            <span class="shared-record-code-chip">
                                {{ expense.expense_code }}
                            </span>
                            <StatusBadge :status="expense.status" type="status" class="shared-record-status-badge" />
                        </div>
                    </div>
                </div>
                <div class="ui-header-actions">
                    <Link 
                        v-if="$page.props.userPermissions.canEdit"
                        :href="route('expenses.edit', expense.id)" 
                        class="ui-outline-btn ui-outline-btn--cyan"
                    >
                        Edit Record
                    </Link>
                    <button 
                        v-if="$page.props.userPermissions.canDelete"
                        @click="deleteExpense"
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
                    
                    <!-- Left Sidebar (Stats & Info) -->
                    <div class="form-stack">
                        
                        <!-- Primary Stats Card -->
                        <div class="shared-detail-card shared-record-card--stats">
                            <div class="shared-record-card-watermark">
                                <svg xmlns="http://www.w3.org/2000/svg" class="shared-record-card-watermark-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            
                            <h3 class="shared-detail-card-label">Total Amount</h3>
                            <div class="shared-detail-amount shared-detail-amount--mb">
                                <span class="shared-detail-currency shared-detail-currency--lg">Rs.</span>
                                {{ $formatMoney(expense.spent).replace('Rs. ', '') }}
                            </div>

                             <div class="shared-detail-stack-divider shared-detail-stack-divider--pt-md">
                                <div class="shared-detail-row shared-detail-row--gap-sm shared-detail-row--start">
                                    <span class="shared-record-stat-label">Categories</span>
                                    <div class="shared-record-category-list">
                                        <span
                                            v-for="category in categoryChips"
                                            :key="category"
                                            class="shared-record-category-chip"
                                        >
                                            {{ category }}
                                        </span>
                                    </div>
                                </div>
                                <div class="shared-detail-row shared-detail-row--gap-sm">
                                    <span class="shared-record-stat-label">Folder Label</span>
                                    <span class="shared-value-default shared-detail-variance">{{ expense.category || 'Various' }}</span>
                                </div>
                                <div class="shared-detail-row shared-detail-row--gap-sm">
                                    <span class="shared-record-stat-label">Date</span>
                                    <span class="shared-value-default shared-detail-value--mono">{{ $formatDate(expense.date) }}</span>
                                </div>
                                <div class="shared-detail-row shared-detail-row--gap-sm">
                                    <span class="shared-record-stat-label">Handled By</span>
                                    <span class="shared-value-default shared-detail-footer-highlight">{{ expense.person_name || 'System' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Budget Context Card -->
                        <div class="shared-detail-card shared-detail-card--padded">
                             <h3 class="shared-record-card-title">
                                <svg xmlns="http://www.w3.org/2000/svg" class="shared-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                                </svg>
                                Budget Impact
                            </h3>

                            <div v-if="aggregatedBudgetLine">
                                <div class="shared-detail-block">
                                     <p class="shared-detail-label-sm">Allocated Budget Line</p>
                                     <p class="shared-detail-title-sm">{{ aggregatedBudgetLine.name }}</p>
                                     <p class="shared-detail-code-cyan">{{ aggregatedBudgetLine.code }}</p>
                                </div>

                                <!-- Progress Bar -->
                                <div class="shared-detail-progress shared-detail-block">
                                    <div class="shared-detail-progress-header shared-overline--mb">
                                        <span class="shared-detail-progress-label shared-detail-progress-label--muted-xs">Line Usage</span>
                                        <span class="shared-detail-progress-value shared-detail-progress-value--cyan-xs">
                                            {{ Math.min(100, Math.round((aggregatedBudgetLine.spent / aggregatedBudgetLine.allocated) * 100)) }}%
                                        </span>
                                    </div>
                                    <div class="shared-detail-progress-track shared-detail-progress-track--thin">
                                        <div 
                                            :style="{ width: (Math.min(100, (aggregatedBudgetLine.spent / aggregatedBudgetLine.allocated) * 100)) + '%' }" 
                                            class="shared-detail-progress-bar"
                                        ></div>
                                    </div>
                                </div>

                                <div class="shared-record-summary-grid">
                                    <div>
                                        <span class="shared-record-summary-label">Allocated</span>
                                        <span class="shared-value-default shared-detail-value--mono">{{ $formatMoney(aggregatedBudgetLine.allocated) }}</span>
                                    </div>
                                    <div class="shared-detail-col shared-detail-align-right">
                                        <span class="shared-record-summary-label">Remaining</span>
                                        <span class="shared-value-default shared-detail-value--mono shared-detail-variance" :class="getVarianceClass(aggregatedBudgetLine.balance)">{{ $formatMoney(aggregatedBudgetLine.balance) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="shared-record-empty">
                                <p class="shared-note">No specific budget line assigned.</p>
                            </div>
                        </div>

                    </div>

                    <!-- Main Content (Details & Items) -->
                    <div class="form-stack">
                        
                        <!-- Description -->
                        <div class="shared-detail-card shared-record-description-card">
                             <div class="shared-record-description-accent brand-accent-y"></div>
                             <h4 class="shared-detail-label-cyan">Description / Title</h4>
                             <p class="shared-record-description-title">{{ expense.title }}</p>
                             <p class="shared-record-description-text">{{ expense.description || 'No additional notes provided.' }}</p>
                        </div>

                        <!-- Attachments -->
                        <div v-if="attachments && attachments.length > 0" class="shared-detail-attachments">
                             <div class="shared-detail-section-header">
                                <h4 class="shared-detail-section-title">Attachments / Proofs</h4>
                                <div class="shared-detail-section-rule"></div>
                            </div>
                             <div class="shared-detail-attachments-grid shared-detail-attachments-grid--roomy shared-detail-attachments-grid--max-two">
                                <a 
                                    v-for="file in attachments" 
                                    :key="file.id" 
                                    :href="getDriveUrl(file.file_id)"
                                    target="_blank"
                                    class="shared-detail-attachment shared-detail-attachment--solid"
                                >
                                    <div class="shared-detail-attachment-icon shared-detail-attachment-icon--sm">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="shared-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
                                    </div>
                                    <div class="shared-detail-attachment-body">
                                        <p class="shared-detail-attachment-name shared-detail-attachment-name--hover-bright">{{ file.file_name }}</p>
                                        <p class="shared-detail-attachment-meta shared-overline--sm">Open Link</p>
                                    </div>
                                    <span class="shared-detail-attachment-arrow shared-detail-item-desc--compact">↗</span>
                                </a>
                             </div>
                        </div>

                        <!-- Items Table -->
                        <div class="shared-detail-card shared-detail-table-card">
                             <div class="shared-detail-table-header">
                                <h3 class="shared-detail-table-title">
                                    Expense Breakdown
                                </h3>
                                <div class="shared-detail-table-count">
                                    {{ details.length }} Items
                                </div>
                            </div>

                            <div class="shared-detail-table-scroll">
                                <table class="shared-detail-table">
                                    <thead class="shared-detail-thead">
                                        <tr>
                                            <th class="shared-detail-th">Item Details</th>
                                            <th class="shared-detail-th">Allocation</th>
                                            <th class="shared-detail-th shared-detail-th--right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="item in details" :key="item.id" class="shared-table-row">
                                            <td class="shared-detail-cell">
                                                <div class="shared-detail-item-desc">{{ item.description }}</div>
                                                <div class="shared-detail-meta-row">
                                                    <span class="shared-detail-code-chip">{{ item.detail_code }}</span>
                                                    <span class="shared-detail-item-paidby">Paid by {{ item.paid_by?.name }}</span>
                                                </div>
                                            </td>
                                            <td class="shared-detail-cell">
                                                 <div v-if="item.budget_line" class="shared-detail-allocation-info">
                                                    <span class="shared-detail-allocation-code-cyan">{{ item.budget_line.code }}</span>
                                                    <span class="shared-detail-allocation-name">{{ item.budget_line.name }}</span>
                                                </div>
                                                <span v-else class="shared-detail-allocation-empty">Unallocated</span>
                                            </td>
                                            <td class="shared-detail-cell shared-detail-th--right">
                                                <div class="shared-detail-amount-value">{{ $formatMoney(item.amount) }}</div>
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="shared-detail-tfoot">
                                        <tr>
                                            <td colspan="2" class="shared-detail-total-label">Total</td>
                                            <td class="shared-detail-cell shared-detail-th--right">
                                                <span class="shared-detail-total-value">{{ $formatMoney(expense.spent) }}</span>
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
