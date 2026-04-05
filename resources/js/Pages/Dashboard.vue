<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, ArcElement } from 'chart.js';
import { Bar, Doughnut } from 'vue-chartjs';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, ArcElement);

const props = defineProps({
    metrics: Object,
    categoryBreakdown: Array,
    recentActivity: Array,
    personBalances: Array,
    cashFlowData: Array,
    budgetHealth: Array,
});

const getCssVar = (name, fallback) => {
    if (typeof window === 'undefined') {
        return fallback;
    }
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return value || fallback;
};

const brandCyan = getCssVar('--brand-cyan', 'var(--brand-cyan)');
const successGreen = getCssVar('--success-green', 'var(--success-green)');
const warningAmber = getCssVar('--warning-amber', 'var(--warning-amber)');
const dangerRed = getCssVar('--danger-red', 'var(--danger-red)');
const accentPurple = getCssVar('--accent-purple', 'var(--accent-purple)');
const accentPink = getCssVar('--accent-pink', 'var(--accent-pink)');
const surface2 = getCssVar('--surface-2', 'var(--surface-2)');
const surface12 = getCssVar('--surface-12', 'var(--surface-12)');
const borderSubtle = getCssVar('--border-subtle', 'var(--border-subtle)');
const textStrong = getCssVar('--text-strong', 'var(--text-strong)');
const textSoft = getCssVar('--text-soft', 'var(--text-soft)');
const textDim = getCssVar('--text-dim', 'var(--text-dim)');
const textMuted = getCssVar('--text-muted', 'var(--text-muted)');

// Sort person balances: descending (highest positive first, i.e., money we owe most)
const sortedPersonBalances = computed(() => {
    return [...props.personBalances].sort((a, b) => b.balance - a.balance);
});



// Activity Helper Functions
const getActivityColor = (type) => {
    switch (type) {
        case 'inflow': return 'activity-amount--success';
        case 'expense': return 'activity-amount--cyan';
        case 'withdrawal': return 'activity-amount--amber';
        default: return 'activity-amount--muted';
    }
};



// 1. Cash Flow Bar Chart Config
const cashFlowOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { 
            display: false
        },
        title: { display: false },
        tooltip: {
            backgroundColor: surface2,
            titleColor: textStrong,
            bodyColor: textSoft,
            borderColor: surface12,
            borderWidth: 1,
            padding: 10,
            displayColors: true
        }
    },
    scales: {
        y: { 
            beginAtZero: true,
            grid: {
                color: borderSubtle,
                borderDash: [5, 5]
            },
            ticks: {
                color: textDim,
                font: { size: 10, family: 'monospace' },
                callback: function(value) { return 'Rs' + (value/1000) + 'k'; }
            }
        },
        x: {
            grid: { display: false },
            ticks: {
                color: textMuted,
                font: { size: 10, family: 'Rajdhani' }
            }
        }
    }
};

const cashFlowChartData = {
    labels: props.cashFlowData.map(d => d.month),
    datasets: [
        {
            label: 'Inflow',
            backgroundColor: successGreen,
            borderRadius: 2,
            barThickness: 15,
            data: props.cashFlowData.map(d => d.inflow),
            hoverBackgroundColor: getCssVar('--success-green-hover', 'var(--success-green-hover)')
        },
        {
            label: 'Expense',
            backgroundColor: dangerRed,
            borderRadius: 2,
            barThickness: 15,
            data: props.cashFlowData.map(d => d.outflow),
            hoverBackgroundColor: getCssVar('--danger-red-hover', 'var(--danger-red-hover)')
        }
    ]
};

// 2. Category Doughnut Chart Config
const categoryChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '70%',
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: surface2,
            titleColor: textStrong,
            bodyColor: textSoft,
            borderColor: surface12,
            borderWidth: 1,
            padding: 10,
            displayColors: true
        }
    }
};

const categoryChartData = {
    labels: props.categoryBreakdown.map(c => c.category),
    datasets: [
        {
            backgroundColor: [brandCyan, successGreen, warningAmber, dangerRed, accentPurple, accentPink],
            borderColor: surface2,
            borderWidth: 2,
            hoverOffset: 4,
            data: props.categoryBreakdown.map(c => c.total)
        }
    ]
};

// Get category colors for legend
const categoryColors = [brandCyan, successGreen, warningAmber, dangerRed, accentPurple, accentPink];
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        Dashboard
                    </h2>
                    <p class="ui-subtitle">Real-time overview of project finances.</p>
                </div>
            </div>
        </template>

        <div class="dashboard-body">
            <div class="dashboard-container">
                
                <!-- 0. Alerts / Action Items -->
                <div v-if="metrics.over_budget_count > 0" class="dashboard-alert animate-pulse-slow">
                    <div class="dashboard-alert__glow"></div>
                    <div class="dashboard-alert__body">
                        <div class="dashboard-alert__content">
                            <svg xmlns="http://www.w3.org/2000/svg" class="dashboard-alert__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <h3 class="dashboard-alert__title">Attention Required</h3>
                                <p class="dashboard-alert__text">
                                    <span class="dashboard-alert__count">{{ metrics.over_budget_count }}</span> budget categories have exceeded allocation.
                                </p>
                            </div>
                        </div>
                        <Link :href="route('budget-lines.index')" class="dashboard-alert__link">
                            Inspect Lines
                        </Link>
                    </div>
                </div>

                <!-- 1. Key Metrics Cards -->
                <div class="totals-grid totals-grid--4">
                    <!-- Net Balance -->
                    <div class="total-card total-card--cyan">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                        </div>
                        <dt class="total-label">Net Balance</dt>
                        <dd class="total-value">
                            {{ $formatMoney(metrics.net_balance) }}
                        </dd>
                    </div>

                    <!-- Budget Usage -->
                    <div class="total-card total-card--warning">
                        <div class="metric-usage__head">
                            <dt class="total-label">Budget Usage</dt>
                            <span class="metric-usage__badge">
                                {{ metrics.budget_usage_pct }}%
                            </span>
                        </div>
                        <div class="metric-usage__track">
                            <div 
                                class="metric-usage__fill"
                                :class="{
                                    'metric-usage__fill--ok': metrics.budget_usage_pct <= 80,
                                    'metric-usage__fill--warn': metrics.budget_usage_pct > 80 && metrics.budget_usage_pct <= 100,
                                    'metric-usage__fill--danger': metrics.budget_usage_pct > 100
                                }"
                                :style="{ width: Math.min(metrics.budget_usage_pct, 100) + '%' }"
                            ></div>
                        </div>
                        <dd class="metric-usage__meta">
                            <span class="metric-usage__meta-strong">{{ $formatMoney(metrics.total_spent) }}</span> / {{ Math.abs(metrics.total_allocated) < 1 ? '0' : $formatMoney(metrics.total_allocated) }}
                        </dd>
                    </div>

                    <!-- Total Inflows -->
                    <div class="total-card total-card--success">
                         <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <dt class="total-label">Total Inflows</dt>
                        <dd class="total-value">
                            {{ $formatMoney(metrics.total_inflows) }}
                        </dd>
                    </div>

                    <!-- Total Reimbursed -->
                    <div class="total-card total-card--warning">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        </div>
                        <dt class="total-label">Reimbursed</dt>
                        <dd class="total-value">
                            {{ $formatMoney(metrics.total_reimbursed) }}
                        </dd>
                    </div>
                </div>

                <!-- 2. Charts Section -->
                <div class="dashboard-charts">
                     <!-- Cash Flow Chart (Bar) -->
                     <div class="chart-card chart-card--wide">
                        <div class="chart-card__accent brand-accent-x"></div>
                        <h3 class="chart-card__title">
                            Cash Flow Trend
                            <span class="chart-card__subtitle">(Last 6 Months)</span>
                        </h3>
                        <div class="chart-card__plot chart-card__plot--bar">
                            <Bar :data="cashFlowChartData" :options="cashFlowOptions" />
                        </div>
                        <div class="chart-card__legend">
                            <div class="chart-card__legend-item">
                                <span class="chart-card__legend-dot chart-card__legend-dot--green"></span>
                                <span class="chart-card__legend-text">Inflow</span>
                            </div>
                            <div class="chart-card__legend-item">
                                <span class="chart-card__legend-dot chart-card__legend-dot--red"></span>
                                <span class="chart-card__legend-text">Expense</span>
                            </div>
                        </div>
                    </div>

                    <!-- Expense Breakdown (Doughnut) -->
                    <div class="chart-card">
                        <div class="chart-card__accent brand-accent-x"></div>
                        <h3 class="chart-card__title">Expense Breakdown</h3>
                        <div class="chart-card__plot chart-card__plot--donut">
                            <Doughnut :data="categoryChartData" :options="categoryChartOptions" />
                            <!-- Center Text Overlay -->
                            <div class="chart-card__center">
                                <span class="chart-card__center-label">Total</span>
                                <span class="chart-card__center-value">{{ $formatMoney(metrics.total_spent) }}</span>
                            </div>
                        </div>
                        <div v-if="categoryBreakdown.length === 0" class="chart-card__empty">
                            // NO DATA AVAILABLE
                        </div>
                        <!-- Category Legend -->
                        <div v-else class="chart-card__legend-grid">
                            <div 
                                v-for="(cat, i) in categoryBreakdown.slice(0, 6)" 
                                :key="cat.category" 
                                class="chart-card__legend-row"
                            >
                                <div class="chart-card__legend-cell">
                                    <span 
                                        class="chart-card__legend-swatch" 
                                        :style="{ backgroundColor: categoryColors[i] || 'var(--hex-666666)', boxShadow: `0 0 5px ${categoryColors[i]}` }"
                                    ></span>
                                    <span class="chart-card__legend-name">{{ cat.category }}</span>
                                </div>
                                <span class="chart-card__legend-value">{{ ((cat.total / metrics.total_spent) * 100).toFixed(0) }}%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Bottom Grid: Budget Health & Activity & Person Balance -->
                <div class="dashboard-bottom">
                    
                    <!-- Budget Health Table (Wide) -->
                    <div class="shared-matrix">
                        <div class="shared-detail-card-accent brand-accent-x"></div>
                        <div class="shared-matrix__header">
                            <h3 class="shared-card-title">Budget Health Matrix</h3>
                            <Link :href="route('budget-lines.index')" class="shared-matrix__link">View All Lines</Link>
                        </div>
                        
                        <div class="ui-scroll-x">
                            <table class="shared-detail-table">
                                <thead>
                                    <tr>
                                        <th class="shared-matrix__th">Budget Category</th>
                                        <th class="shared-matrix__th shared-align-right">Allocated</th>
                                        <th class="shared-matrix__th shared-align-right">Spent</th>
                                        <th class="shared-matrix__th shared-matrix__th--usage">Usage</th>
                                    </tr>
                                </thead>
                                <tbody class="shared-matrix__body">
                                    <tr v-for="(budget, i) in budgetHealth" :key="i" class="shared-matrix__row">
                                        <td class="shared-matrix__cell shared-matrix__cell--name">{{ budget.name }}</td>
                                        <td class="shared-matrix__cell shared-matrix__cell--muted shared-align-right">{{ $formatMoney(budget.allocated) }}</td>
                                        <td class="shared-matrix__cell shared-matrix__cell--strong shared-align-right">{{ $formatMoney(budget.spent) }}</td>
                                        <td class="shared-matrix__cell">
                                            <div class="shared-matrix__usage">
                                                <div class="shared-matrix__track">
                                                    <div 
                                                        class="shared-matrix__fill"
                                                        :class="{
                                                            'shared-matrix__fill--ok': budget.usage_pct <= 80,
                                                            'shared-matrix__fill--warn': budget.usage_pct > 80 && budget.usage_pct <= 100,
                                                            'shared-matrix__fill--danger': budget.usage_pct > 100
                                                        }"
                                                        :style="{ width: Math.min(budget.usage_pct, 100) + '%' }"
                                                    ></div>
                                                </div>
                                                <span 
                                                    class="shared-matrix__pct"
                                                    :class="{
                                                        'shared-color-success': budget.usage_pct <= 80,
                                                        'shared-color-amber': budget.usage_pct > 80 && budget.usage_pct <= 100,
                                                        'shared-detail-variance--negative': budget.usage_pct > 100
                                                    }"
                                                >
                                                    {{ budget.usage_pct > 999 ? '>999' : budget.usage_pct }}%
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right Sidebar -->
                    <div class="dashboard-sidebar">
                         <!-- Person Balances -->
                         <div class="member-balances">
                            <div class="member-balances__header">
                                <h3 class="member-balances__title">Member Balances</h3>
                                <Link :href="route('contacts.summary')" class="shared-matrix__link">View All</Link>
                            </div>
                            <div class="member-balances__body">
                                <ul class="member-balances__list">
                                    <li 
                                        v-for="(p, i) in sortedPersonBalances.slice(0, 5)" 
                                        :key="p.id" 
                                        class="member-balances__item"
                                    >
                                        <div class="member-balances__person">
                                            <div class="member-balances__avatar">
                                                {{ p.name.substring(0, 2).toUpperCase() }}
                                            </div>
                                            <span class="member-balances__name">{{ p.name }}</span>
                                        </div>
                                        <span class="member-balances__amount" :class="p.balance > 0 ? 'member-balances__amount--danger' : 'member-balances__amount--success'">
                                            {{ $formatMoney(p.balance) }}
                                        </span>
                                    </li>
                                    <li v-if="personBalances.length === 0" class="member-balances__empty">
                                        -- All Accounts Settled --
                                    </li>
                                </ul>
                            </div>
                        </div>

                         <!-- Recent Activity Mini -->
                         <div class="activity-feed">
                             <div class="activity-feed__accent brand-accent-y"></div>
                             <div class="activity-feed__header">
                                 <h3 class="activity-feed__title">Live Feed</h3>
                             </div>
                             <div class="activity-feed__body">
                                 <!-- Timeline Line -->
                                 <div class="activity-feed__line"></div>

                                 <div v-for="item in recentActivity.slice(0, 5)" :key="item.id + item.type" class="activity-feed__item">
                                     <div class="activity-feed__dot">
                                         <span class="activity-feed__icon">
                                             <svg v-if="item.type === 'inflow'" xmlns="http://www.w3.org/2000/svg" class="activity-feed__icon-svg activity-feed__icon-svg--success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                             <svg v-else-if="item.type === 'expense'" xmlns="http://www.w3.org/2000/svg" class="activity-feed__icon-svg activity-feed__icon-svg--cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                             <svg v-else-if="item.type === 'withdrawal'" xmlns="http://www.w3.org/2000/svg" class="activity-feed__icon-svg activity-feed__icon-svg--amber" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                             <svg v-else xmlns="http://www.w3.org/2000/svg" class="activity-feed__icon-svg activity-feed__icon-svg--muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                         </span>
                                     </div>
                                     <div class="activity-feed__content">
                                         <div class="activity-feed__row">
                                             <p class="activity-feed__item-title">{{ item.title }}</p>
                                             <span class="activity-feed__date">{{ item.date_human ? $formatDate(item.date_human) : '—' }}</span>
                                         </div>
                                         <div class="activity-feed__row activity-feed__row--sub">
                                             <p class="activity-feed__desc">{{ item.description }}</p>
                                             <p class="activity-feed__amount" :class="getActivityColor(item.type)">{{ $formatMoney(item.amount) }}</p>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                         </div>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
