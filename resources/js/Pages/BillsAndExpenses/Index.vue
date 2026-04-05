<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    expenses: Array,
});

const deleteExpense = (id) => {
    if (confirm('Are you sure you want to delete this expense?')) {
        router.delete(route('expenses.destroy', id));
    }
};

const totalSpent = computed(() => {
    return props.expenses.reduce((sum, e) => sum + (e.spent || 0), 0);
});

const totalReimbursed = computed(() => {
    return props.expenses.reduce((sum, e) => sum + (e.reimbursed || 0), 0);
});

const totalOutstanding = computed(() => {
    return props.expenses.reduce((sum, e) => sum + ((e.spent || 0) - (e.reimbursed || 0)), 0);
});

const selectedExpenseIds = ref([]);
const showClaimModal = ref(false);
const claimExporting = ref(false);
const claimExportError = ref('');
const claimForm = ref({
    account_name: '',
    account_number: '',
    account_details: '',
});

const hasSelection = computed(() => selectedExpenseIds.value.length > 0);
const allSelected = computed(() => props.expenses.length > 0 && selectedExpenseIds.value.length === props.expenses.length);

const selectedTotal = computed(() => {
    const selectedSet = new Set(selectedExpenseIds.value);

    return props.expenses.reduce((sum, expense) => {
        if (!selectedSet.has(expense.id)) {
            return sum;
        }

        return sum + (expense.outstanding || 0);
    }, 0);
});

const toggleSelection = (id) => {
    if (selectedExpenseIds.value.includes(id)) {
        selectedExpenseIds.value = selectedExpenseIds.value.filter((selectedId) => selectedId !== id);
        return;
    }

    selectedExpenseIds.value = [...selectedExpenseIds.value, id];
};

const toggleSelectAll = () => {
    if (allSelected.value) {
        selectedExpenseIds.value = [];
        return;
    }

    selectedExpenseIds.value = props.expenses.map((expense) => expense.id);
};

const clearSelection = () => {
    selectedExpenseIds.value = [];
};

const openClaimModal = () => {
    if (!hasSelection.value) {
        return;
    }

    claimExportError.value = '';
    showClaimModal.value = true;
};

const closeClaimModal = () => {
    if (claimExporting.value) {
        return;
    }

    showClaimModal.value = false;
    claimExportError.value = '';
};

const resolveFilename = (headerValue) => {
    if (!headerValue) {
        return 'reimbursement-claim.pdf';
    }

    const utf8Match = headerValue.match(/filename\*=UTF-8''([^;]+)/i);
    if (utf8Match?.[1]) {
        return decodeURIComponent(utf8Match[1]);
    }

    const plainMatch = headerValue.match(/filename="?([^\";]+)"?/i);
    if (plainMatch?.[1]) {
        return plainMatch[1];
    }

    return 'reimbursement-claim.pdf';
};

const parseClaimErrorMessage = async (error) => {
    const defaultMessage = 'Failed to generate claim PDF.';
    const response = error?.response;

    if (!response) {
        return defaultMessage;
    }

    if (response.data instanceof Blob) {
        try {
            const text = await response.data.text();
            const parsed = JSON.parse(text);

            return parsed?.message || defaultMessage;
        } catch {
            return defaultMessage;
        }
    }

    return response.data?.message || defaultMessage;
};

const exportClaimPdf = async () => {
    if (!hasSelection.value || claimExporting.value) {
        return;
    }

    claimExportError.value = '';
    claimExporting.value = true;

    try {
        const response = await window.axios.post(route('claims.export'), {
            expense_ids: selectedExpenseIds.value,
            account_name: claimForm.value.account_name || null,
            account_number: claimForm.value.account_number || null,
            account_details: claimForm.value.account_details || null,
        }, {
            responseType: 'blob',
        });

        const blob = new Blob([response.data], { type: 'application/pdf' });
        const downloadUrl = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = resolveFilename(response.headers['content-disposition']);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(downloadUrl);

        closeClaimModal();
        clearSelection();
    } catch (error) {
        claimExportError.value = await parseClaimErrorMessage(error);
    } finally {
        claimExporting.value = false;
    }
};

watch(
    () => props.expenses,
    (expenses) => {
        const validIds = new Set(expenses.map((expense) => expense.id));
        selectedExpenseIds.value = selectedExpenseIds.value.filter((id) => validIds.has(id));
    },
    { deep: false },
);

const budgetTooltip = ref({
    visible: false,
    x: 0,
    y: 0,
    item: null,
});

const showBudgetTooltip = (event, item) => {
    const rect = event.currentTarget.getBoundingClientRect();
    budgetTooltip.value = {
        visible: true,
        x: rect.left + (rect.width / 2),
        y: rect.top - 8,
        item,
    };
};

const hideBudgetTooltip = () => {
    budgetTooltip.value = {
        visible: false,
        x: 0,
        y: 0,
        item: null,
    };
};

const headers = [
    { key: 'select', label: '', sortable: false, filterable: false, class: 'table-record-claim-col-select' },
    { key: 'expense_code', label: 'Code', sortable: true, filterable: true, class: 'table-shared-col-code' },
    { key: 'date', label: 'Date', sortable: true, filterable: true, type: 'date', class: 'table-shared-col-wide' },
    { key: 'title', label: 'Title', sortable: true, filterable: true },
    { key: 'category_display', label: 'Category', sortable: true, filterable: true },
    { key: 'budget_line.code', label: 'Budget', sortable: true, filterable: true },
    { key: 'paid_by', label: 'Paid By', sortable: true, filterable: true },
    { key: 'attachments', label: 'Bill/Proof', sortable: false, filterable: false },
    { key: 'spent', label: 'Spent', sortable: true, filterable: false, class: 'table-shared-col-right' },
    { key: 'reimbursed', label: 'Reimbursed', sortable: true, filterable: false, class: 'table-shared-col-right' },
    { key: 'outstanding', label: 'Outstanding', sortable: true, filterable: false, class: 'table-shared-col-right' },
    { key: 'status', label: 'Status', sortable: true, filterable: true },
    { key: 'actions', label: 'Actions', sortable: false, filterable: false, class: 'table-shared-col-center' },
];
</script>

<template>
    <Head title="Expenses" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Bills & Expenses
                    </h2>
                    <p class="ui-subtitle">Track and manage project expenditures.</p>
                </div>
                <Link 
                    v-if="$page.props.userPermissions.canCreate"
                    :href="route('expenses.create')" 
                    class="ui-button ui-button--primary"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    New Expense/Bill
                </Link>
            </div>
        </template>

        <div class="table-record">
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
                            <h3 class="ui-guide-title">About Expenses</h3>
                            <p class="ui-guide-text">
                                Use this module strictly to <strong class="shared-color-cyan">RECORD BILLS OR REQUESTS</strong>. It tracks liabilities vs assets.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Financial Stats Row -->
                <div class="totals-grid totals-grid--3">
                    <!-- Total Spent -->
                    <div class="total-card total-card--cyan">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Spent</dt>
                        <dd class="total-value">{{ $formatMoney(totalSpent) }}</dd>
                    </div>

                    <!-- Total Reimbursed -->
                    <div class="total-card total-card--success">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Reimbursed</dt>
                        <dd class="total-value">{{ $formatMoney(totalReimbursed) }}</dd>
                    </div>

                    <!-- Total Outstanding -->
                    <div class="total-card total-card--warning">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Outstanding</dt>
                        <dd class="total-value">{{ $formatMoney(totalOutstanding) }}</dd>
                    </div>
                </div>

                <!-- Main Content (Table) -->
                <div class="ui-table-card">
                    <div class="ui-table-body">
                        <div v-if="hasSelection" class="table-record-claim-actionbar">
                            <div class="table-record-claim-actionbar-meta">
                                <p class="table-record-claim-actionbar-title">
                                    {{ selectedExpenseIds.length }} expense{{ selectedExpenseIds.length > 1 ? 's' : '' }} selected
                                </p>
                                <p class="table-record-claim-actionbar-subtitle">
                                    Outstanding total: {{ $formatMoney(selectedTotal) }}
                                </p>
                            </div>
                            <div class="table-record-claim-actionbar-actions">
                                <button
                                    type="button"
                                    class="ui-button ui-button--secondary table-record-claim-control"
                                    @click="toggleSelectAll"
                                >
                                    {{ allSelected ? 'Unselect All' : 'Select All' }}
                                </button>
                                <button
                                    type="button"
                                    class="ui-button ui-button--secondary table-record-claim-control"
                                    @click="clearSelection"
                                >
                                    Clear
                                </button>
                                <button
                                    type="button"
                                    class="ui-button ui-button--primary table-record-claim-control"
                                    @click="openClaimModal"
                                >
                                    Export Claim PDF
                                </button>
                            </div>
                        </div>

                        <DataTable 
                            :items="expenses" 
                            :headers="headers"
                            :items-per-page="50"
                            class="records-table"
                        >
                            <!-- Custom Columns -->
                            <template #select="{ item }">
                                <div class="table-record-claim-select-wrap">
                                    <input
                                        type="checkbox"
                                        class="checkbox-input table-record-claim-select"
                                        :checked="selectedExpenseIds.includes(item.id)"
                                        @change="toggleSelection(item.id)"
                                    />
                                </div>
                            </template>

                            <template #expense_code="{ item }">
                                <Link 
                                    :href="route('expenses.show', item.id)" 
                                    class="table-shared-code-link-cyan"
                                >
                                    {{ item.expense_code }}
                                </Link>
                            </template>

                            <template #date="{ item }">
                                <span class="table-shared-date-mono">{{ item.date ? $formatDate(item.date) : '—' }}</span>
                            </template>

                            <template #title="{ item }">
                                <span class="table-shared-text-title">{{ item.title }}</span>
                            </template>

                            <template #budget_line.code="{ item }">
                                <div
                                    v-if="item.budget_lines && item.budget_lines.length > 1"
                                    class="table-record-allocation-cell"
                                    @mouseenter="showBudgetTooltip($event, item)"
                                    @mouseleave="hideBudgetTooltip"
                                >
                                    <span class="table-record-allocation-chip">
                                        SPLIT
                                    </span>
                                </div>
                                <div
                                    v-else-if="item.budget_line"
                                    class="table-record-allocation-cell"
                                    @mouseenter="showBudgetTooltip($event, item)"
                                    @mouseleave="hideBudgetTooltip"
                                >
                                    <span class="table-record-allocation-chip">
                                        {{ item.budget_line.code }}
                                    </span>
                                </div>
                                <span v-else class="table-record-allocation-empty">—</span>
                            </template>

                            <template #category_display="{ item }">
                                <div class="table-record-categories">
                                    <span
                                        v-for="(category, idx) in (item.categories && item.categories.length ? item.categories : [item.category || 'Unallocated'])"
                                        :key="`${item.id}-${idx}`"
                                        class="table-shared-chip-muted"
                                    >
                                        {{ category }}
                                    </span>
                                </div>
                            </template>

                            <template #paid_by="{ item }">
                                <span class="table-shared-text-muted-sm">{{ item.paid_by }}</span>
                            </template>

                            <template #attachments="{ item }">
                                <div v-if="item.attachments && item.attachments.length > 0" class="table-record-attachments">
                                    <a 
                                        v-for="file in item.attachments" 
                                        :key="file.id"
                                        :href="`https://drive.google.com/file/d/${file.file_id}/view?usp=sharing`" 
                                        target="_blank" 
                                        class="table-record-attachment-link"
                                        :title="file.file_name"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="shared-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </a>
                                </div>
                                <span v-else class="table-shared-empty-mono">NONE</span>
                            </template>

                            <template #spent="{ item }">
                                <span class="table-record-amount table-record-amount--neutral">{{ $formatMoney(item.spent) }}</span>
                            </template>
                            
                            <template #reimbursed="{ item }">
                                <span
                                    class="table-record-amount"
                                    :class="item.reimbursed > 0 ? 'table-record-amount--success' : 'table-record-amount--muted'"
                                >
                                    {{ $formatMoney(item.reimbursed) }}
                                </span>
                            </template>

                            <template #outstanding="{ item }">
                                <span 
                                    class="table-record-amount"
                                    :class="item.outstanding > 0 ? 'table-shared-color-warning-strong' : 'table-record-amount--muted'" 
                                >
                                    {{ $formatMoney(item.outstanding) }}
                                </span>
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
                                    v-else
                                    class="table-shared-status table-shared-status--warning"
                                >
                                    {{ item.status ? item.status.toUpperCase() : 'PENDING' }}
                                </span>
                            </template>

                            <template #actions="{ item }">
                                <div class="ui-table-actions">
                                    <Link 
                                        :href="route('expenses.show', item.id)" 
                                        class="ui-table-action"
                                    >
                                        View
                                    </Link>
                                    <Link 
                                        v-if="$page.props.userPermissions.canEdit"
                                        :href="route('expenses.edit', item.id)" 
                                        class="ui-table-action"
                                    >
                                        Edit
                                    </Link>
                                    <button 
                                        v-if="$page.props.userPermissions.canDelete"
                                        @click="deleteExpense(item.id)"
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

    <Modal :show="showClaimModal" @close="closeClaimModal">
        <div class="table-record-claim-modal">
            <h2 class="table-record-claim-modal-title">Export Reimbursement Claim PDF</h2>
            <p class="table-record-claim-modal-subtitle">
                Selected {{ selectedExpenseIds.length }} expense{{ selectedExpenseIds.length > 1 ? 's' : '' }}.
                The output will include a cover page and stitched proofs.
            </p>

            <form class="table-record-claim-modal-form" @submit.prevent="exportClaimPdf">
                <div class="table-record-claim-modal-grid">
                    <div class="form-entry-field">
                        <InputLabel for="claim-account-name" value="Account Name" />
                        <TextInput
                            id="claim-account-name"
                            v-model="claimForm.account_name"
                            type="text"
                            class="text-input form-base-input"
                            placeholder="Recipient Name"
                        />
                    </div>

                    <div class="form-entry-field">
                        <InputLabel for="claim-account-number" value="Account Number" />
                        <TextInput
                            id="claim-account-number"
                            v-model="claimForm.account_number"
                            type="text"
                            class="text-input form-base-input"
                            placeholder="1234567890"
                        />
                    </div>

                    <div class="form-entry-field table-record-claim-modal-field-full">
                        <InputLabel for="claim-account-details" value="Account Details" />
                        <textarea
                            id="claim-account-details"
                            v-model="claimForm.account_details"
                            rows="4"
                            class="text-input table-record-claim-modal-textarea"
                            placeholder="Bank name, branch, contact details, notes..."
                        ></textarea>
                    </div>
                </div>

                <p v-if="claimExportError" class="table-record-claim-modal-error">
                    {{ claimExportError }}
                </p>

                <div class="table-record-claim-modal-actions">
                    <button
                        type="button"
                        class="ui-button ui-button--secondary table-record-claim-control"
                        :disabled="claimExporting"
                        @click="closeClaimModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="ui-button ui-button--primary table-record-claim-control"
                        :disabled="claimExporting || !hasSelection"
                    >
                        {{ claimExporting ? 'Generating...' : 'Generate PDF' }}
                    </button>
                </div>
            </form>
        </div>
    </Modal>

    <teleport to="body">
        <div
            v-if="budgetTooltip.visible && budgetTooltip.item"
            class="table-record-tooltip"
            :style="{ left: budgetTooltip.x + 'px', top: budgetTooltip.y + 'px', transform: 'translate(-50%, -100%)' }"
        >
            <div class="table-record-tooltip-card">
                <template v-if="budgetTooltip.item.budget_lines && budgetTooltip.item.budget_lines.length > 1">
                    <p class="table-record-tooltip-title">Split across {{ budgetTooltip.item.budget_lines.length }} lines</p>
                    <div class="table-record-tooltip-split">
                        <div v-for="line in budgetTooltip.item.budget_lines" :key="line.id" class="table-record-tooltip-line">
                            <p class="table-record-tooltip-line-code">{{ line.code }}</p>
                            <p class="table-record-tooltip-line-name">{{ line.name }}</p>
                            <p class="table-record-tooltip-line-category">{{ line.category }}</p>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <p class="table-record-tooltip-code">{{ budgetTooltip.item.budget_line?.code }}</p>
                    <p class="table-record-tooltip-name">{{ budgetTooltip.item.budget_line?.name }}</p>
                    <div class="table-record-tooltip-meta">
                        <div class="table-record-tooltip-row">
                            <span>Category:</span>
                            <span class="table-record-tooltip-value">{{ budgetTooltip.item.budget_line?.category }}</span>
                        </div>
                        <div class="table-record-tooltip-row">
                            <span>Allocated:</span>
                            <span class="table-record-tooltip-value">{{ $formatMoney(budgetTooltip.item.budget_line?.allocated) }}</span>
                        </div>
                        <div class="table-record-tooltip-row">
                            <span>Spent:</span>
                            <span class="table-record-tooltip-value table-shared-color-warning">{{ $formatMoney(budgetTooltip.item.budget_line?.spent) }}</span>
                        </div>
                        <div class="table-record-tooltip-row">
                            <span>Balance:</span>
                            <span
                                class="table-record-tooltip-value"
                                :class="(budgetTooltip.item.budget_line?.balance ?? 0) >= 0 ? 'table-shared-color-positive' : 'table-shared-color-negative'"
                            >
                                {{ $formatMoney(budgetTooltip.item.budget_line?.balance) }}
                            </span>
                        </div>
                    </div>
                </template>
            </div>
            <div class="table-record-tooltip-arrow"></div>
        </div>
    </teleport>
</template>

<style scoped>
.table-record-claim-actionbar {
    position: relative;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    padding: 0.875rem 1rem;
    margin: 0.75rem;
    border: 1px solid var(--color-gray-800);
    border-radius: 0.5rem;
    background-color: var(--hex-0f0f0f);
    overflow: hidden;
}

.table-record-claim-actionbar::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 0.2rem;
    background: var(--brand-gradient-y);
}

.table-record-claim-actionbar-title {
    margin: 0;
    color: var(--color-gray-100, var(--text-strong));
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    padding-left: 0.35rem;
}

.table-record-claim-actionbar-subtitle {
    margin: 0.25rem 0 0 0;
    color: var(--color-gray-500);
    font-size: 0.75rem;
    font-family: var(--font-mono);
}

.table-record-claim-actionbar-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.table-record-claim-control {
    min-height: 2.25rem;
    padding: 0.45rem 0.85rem;
    font-size: 0.65rem;
    letter-spacing: 0.12em;
    white-space: nowrap;
}

.table-record-claim-col-select {
    width: 3rem;
    text-align: center;
}

.table-record-claim-select-wrap {
    display: flex;
    justify-content: center;
    align-items: center;
}

.table-record-claim-select {
    cursor: pointer;
}

.table-record-claim-modal {
    position: relative;
    padding: 1rem;
    background-color: var(--hex-121212);
    border: 1px solid var(--color-gray-800);
    border-radius: 0.5rem;
    overflow: hidden;
}

.table-record-claim-modal::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 0.2rem;
    background: var(--brand-gradient-x);
}

.table-record-claim-modal-title {
    margin: 0;
    color: var(--text-strong);
    font-size: 1rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

.table-record-claim-modal-subtitle {
    margin: 0.75rem 0 1rem 0;
    color: var(--color-gray-400);
    font-size: 0.75rem;
    line-height: 1.5;
}

.table-record-claim-modal-form {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.table-record-claim-modal-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
}

.table-record-claim-modal-field-full {
    grid-column: 1 / -1;
}

.table-record-claim-modal-textarea {
    min-height: 7rem;
    resize: vertical;
    font-size: 0.875rem;
}

.table-record-claim-modal-error {
    margin: 0;
    color: var(--danger-red);
    font-size: 0.75rem;
    font-weight: 600;
}

.table-record-claim-modal-actions {
    margin-top: 0.5rem;
    padding-top: 0.9rem;
    border-top: 1px solid var(--color-gray-800);
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
}

@media (max-width: 860px) {
    .table-record-claim-actionbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .table-record-claim-actionbar-actions {
        width: 100%;
        justify-content: flex-start;
    }

    .table-record-claim-modal-grid {
        grid-template-columns: 1fr;
    }

    .table-record-claim-modal-actions {
        flex-direction: column-reverse;
    }

    .table-record-claim-modal-actions .table-record-claim-control {
        width: 100%;
    }
}
</style>
