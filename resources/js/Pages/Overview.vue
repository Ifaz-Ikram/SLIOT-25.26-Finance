<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    overview: Object,
    phases: Array,
});

// Helper to determine phase box coloring safely
const getPhaseColors = (status) => {
    switch (status) {
        case 'success': return 'border-[var(--success-green)] bg-[var(--success-green-glow)]';
        case 'danger': return 'border-[var(--danger-red)] bg-[var(--danger-red-glow)]';
        default: return 'border-[var(--brand-cyan)] bg-[var(--brand-cyan-glow)]';
    }
};

const getFillColor = (status) => {
    switch (status) {
        case 'success': return 'bg-[var(--success-green)]';
        case 'danger': return 'bg-[var(--danger-red)]';
        default: return 'bg-[var(--brand-cyan)]';
    }
};

</script>

<template>
    <Head title="Strategic Overview" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Event <span class="ui-text-cyan">Forecasting</span>
                    </h2>
                    <p class="ui-subtitle">Top-level health, runways, and phase progress tracking.</p>
                </div>
            </div>
        </template>

        <div class="dashboard-body">
            <div class="dashboard-container">
                
                <!-- 1. The Funding Health (Goal vs Inflows) -->
                <div class="ui-table-card mb-6">
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row justify-between md:items-end mb-4">
                            <div>
                                <h3 class="text-xl font-bold tracking-wide uppercase text-[var(--text-strong)]">Sponsorship Funding Gap</h3>
                                <p class="text-sm text-[var(--text-muted)]">Target Event Budget vs Secured Cash Flow</p>
                            </div>
                            <div class="text-right mt-2 md:mt-0">
                                <span class="text-[var(--text-soft)] text-sm tracking-wide uppercase">Deficit / Gap</span>
                                <div class="text-3xl font-mono" :class="overview.funding_gap > 0 ? 'text-[var(--danger-red)]' : 'text-[var(--success-green)]'">
                                    {{ $formatMoney(overview.funding_gap) }}
                                </div>
                            </div>
                        </div>
                        
                        <!-- Progress Bar Component -->
                        <div class="relative w-full h-8 bg-[var(--surface-12)] border border-[var(--border-subtle)] overflow-hidden">
                            <!-- Fill Element -->
                            <div 
                                class="absolute top-0 left-0 h-full flex items-center px-4 font-mono text-xs font-bold text-[var(--surface-1)] shadow-xl transition-all duration-1000 ease-in-out" 
                                :class="overview.funding_gap > 0 ? 'bg-[var(--warning-amber)]' : 'bg-[var(--success-green)]'"
                                :style="{ width: Math.min((overview.total_secured / Math.max(overview.total_allocated, 1)) * 100, 100) + '%' }"
                            >
                            </div>
                        </div>
                        <div class="flex justify-between mt-2 font-mono text-xs text-[var(--text-dim)] uppercase tracking-wider">
                            <span>Secured: {{ $formatMoney(overview.total_secured) }}</span>
                            <span>Goal: {{ $formatMoney(overview.total_allocated) }}</span>
                        </div>
                    </div>
                </div>

                <!-- 2. The Unencumbered Pipeline -->
                <div class="ui-section ui-section--roomy mb-6">
                    <div class="ui-guide form-budget-create-guide-card form-guide-card-accent">
                        <div class="ui-guide-accent bg-[var(--success-green)] h-full w-1 absolute left-0 top-0"></div>
                        <div class="ui-guide-body">
                            <div class="ui-guide-icon-wrap" style="color: var(--success-green); background: rgba(34, 197, 94, 0.1);">
                                <svg xmlns="http://www.w3.org/2000/svg" class="ui-guide-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ui-guide-texts flex-1 pr-6">
                                <h3 class="ui-guide-title form-guide-title">Unencumbered Free Cash</h3>
                                <p class="ui-guide-text form-guide-text">
                                    This represents the actual liquid runway currently sitting in the treasury. It subtracts total expenses paid from the total sponsorship cash secured.
                                </p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="text-[var(--text-soft)] text-sm tracking-wide uppercase">Safe To Spend</span>
                                <div class="text-4xl font-mono font-bold" :class="overview.unencumbered_cash > 0 ? 'text-[var(--success-green)]' : 'text-[var(--danger-red)]'">
                                    {{ $formatMoney(overview.unencumbered_cash) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Timeline-Based Phase Tracking -->
                <div>
                    <h3 class="text-xl font-bold tracking-wide uppercase text-[var(--text-strong)] mb-6 px-2">Execution Phase Tracking</h3>
                    
                    <div class="space-y-6">
                        <div v-for="phase in phases" :key="phase.id" class="ui-table-card">
                            <div class="px-6 py-4 border-b border-[var(--border-subtle)] bg-[var(--surface-2)] flex flex-col md:flex-row justify-between md:items-center">
                                <div>
                                    <h4 class="text-lg font-bold" :class="phase.id === 'unassigned' ? 'text-[var(--text-muted)]' : 'text-[var(--brand-cyan)]'">{{ phase.name }}</h4>
                                </div>
                                <div class="text-left mt-2 md:mt-0 md:text-right">
                                    <span class="font-mono text-[var(--brand-cyan)] text-lg">{{ phase.progress }}%</span>
                                    <span class="text-xs text-[var(--text-muted)] uppercase ml-2 tracking-wider">Executed</span>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <div class="relative w-full h-3 bg-[var(--surface-12)] overflow-hidden mb-3">
                                    <div 
                                        class="absolute top-0 left-0 h-full transition-all duration-1000 ease-in-out bg-[var(--brand-cyan)]"
                                        :style="{ width: Math.min(phase.progress, 100) + '%' }"
                                    ></div>
                                </div>
                                
                                <div class="flex justify-between font-mono text-xs text-[var(--text-muted)] border-b border-[var(--border-subtle)] pb-4 mb-4">
                                    <span>Spent: <span class="text-[var(--text-soft)]">{{ $formatMoney(phase.spent) }}</span></span>
                                    <span>Allocation Limits: <span class="text-[var(--text-soft)]">{{ $formatMoney(phase.allocated) }}</span></span>
                                </div>

                                <!-- Budget Lines List -->
                                <div v-if="phase.budgetLines && phase.budgetLines.length > 0" class="space-y-4">
                                    <div v-for="line in phase.budgetLines" :key="line.id" class="flex flex-col sm:flex-row sm:justify-between sm:items-center p-3 hover:bg-[var(--surface-3)] transition-colors border border-transparent rounded">
                                        <div class="flex flex-col mb-2 sm:mb-0">
                                            <span class="text-sm font-bold text-[var(--text-strong)]">{{ line.name }}</span>
                                            <span class="text-xs text-[var(--text-dim)] flex items-center gap-2">
                                                <span class="font-mono">{{ line.code }}</span> 
                                                <span class="w-1 h-1 rounded-full bg-[var(--text-dim)]"></span>
                                                <span>{{ line.category }}</span>
                                            </span>
                                        </div>
                                        <div class="flex flex-col sm:items-end flex-shrink-0 w-full sm:w-64">
                                            <div class="flex flex-col w-full">
                                                <div class="flex justify-between items-center mb-1 w-full">
                                                    <span class="font-mono text-[10px] text-[var(--text-muted)] tracking-wider">
                                                        {{ $formatMoney(line.spent) }} / {{ $formatMoney(line.allocated) }}
                                                    </span>
                                                    <span class="font-mono text-xs" :class="line.spent > line.allocated ? 'text-[var(--danger-red)]' : 'text-[var(--text-soft)]'">
                                                        {{ Math.round((line.spent / Math.max(line.allocated, 1)) * 100) }}%
                                                    </span>
                                                </div>
                                                <div class="relative w-full h-1.5 bg-[var(--surface-12)] overflow-hidden">
                                                    <div 
                                                        class="absolute top-0 left-0 h-full" 
                                                        :class="line.spent > line.allocated ? 'bg-[var(--danger-red)]' : 'bg-[var(--text-strong)]'"
                                                        :style="{ width: Math.min((line.spent / Math.max(line.allocated, 1)) * 100, 100) + '%' }"
                                                    ></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="text-xs text-[var(--text-dim)] text-center italic py-4 border border-dashed border-[var(--border-subtle)]">
                                    No budget lines assigned to this phase.
                                </div>
                            </div>
                        </div>
                        
                        <div v-if="phases.length === 0" class="text-center py-10 text-[var(--text-muted)] border border-dashed border-[var(--border-subtle)]">
                            No phases have been allocated yet. Assign phases to budget lines to track execution progress.
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
<style scoped>

</style>
