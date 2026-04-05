<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    items: {
        type: Array,
        required: true,
    },
    headers: {
        type: Array,
        required: true,
        // Expected format: { key: 'name', label: 'Name', sortable: true, filterable: true, type: 'text', class: 'text-left' }
    },
    enableSearch: {
        type: Boolean,
        default: true,
    },
    enablePagination: {
        type: Boolean,
        default: true,
    },
    itemsPerPage: {
        type: Number,
        default: 50,
    }
});

// State
const searchQuery = ref('');
const sortKey = ref(null);
const sortOrder = ref('asc'); // 'asc' or 'desc'
const filters = ref({});
const currentPage = ref(1);
const perPage = ref(props.itemsPerPage);

// Initialize filters
props.headers.forEach(header => {
    if (header.filterable) {
        filters.value[header.key] = '';
    }
});

// Sort Function
const sort = (key) => {
    if (sortKey.value === key) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortOrder.value = 'asc';
    }
};

// Main Computed Property
const processedItems = computed(() => {
    let result = [...props.items];

    // 1. Column Search (Filter)
    Object.keys(filters.value).forEach(key => {
        const value = filters.value[key];
        if (value) {
            const lowerValue = value.toLowerCase();
            result = result.filter(item => {
                const itemVal = getNestedValue(item, key);
                return String(itemVal || '').toLowerCase().includes(lowerValue);
            });
        }
    });

    // 2. Global Search
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        result = result.filter(item => {
            return props.headers.some(header => {
                const val = getNestedValue(item, header.key);
                return String(val || '').toLowerCase().includes(query);
            });
        });
    }

    // 3. Sorting
    if (sortKey.value) {
        result.sort((a, b) => {
            const valA = getNestedValue(a, sortKey.value);
            const valB = getNestedValue(b, sortKey.value);

            if (valA === valB) return 0;
            
            // Handle Dates
            if (props.headers.find(h => h.key === sortKey.value)?.type === 'date') {
                return sortOrder.value === 'asc' 
                    ? new Date(valA) - new Date(valB)
                    : new Date(valB) - new Date(valA);
            }

            // Handle Numbers
            if (typeof valA === 'number' && typeof valB === 'number') {
                return sortOrder.value === 'asc' ? valA - valB : valB - valA;
            }

            // Default String Sort
            const strA = String(valA || '').toLowerCase();
            const strB = String(valB || '').toLowerCase();
            if (strA < strB) return sortOrder.value === 'asc' ? -1 : 1;
            if (strA > strB) return sortOrder.value === 'asc' ? 1 : -1;
            return 0;
    });
    }

    return result;
});

// Pagination Logic
const totalPages = computed(() => Math.ceil(processedItems.value.length / perPage.value));

const paginatedItems = computed(() => {
    if (!props.enablePagination) return processedItems.value;
    const start = (currentPage.value - 1) * perPage.value;
    const end = start + perPage.value;
    return processedItems.value.slice(start, end);
});

// Helper to access "paid_by.name" from object
const getNestedValue = (obj, path) => {
    return path.split('.').reduce((o, i) => (o ? o[i] : null), obj);
};

// Reset page when filtering
watch([searchQuery, filters], () => {
    currentPage.value = 1;
}, { deep: true });

</script>

<template>
    <div class="data-table">
        <!-- Top Controls -->
        <div class="data-table-controls" v-if="enableSearch">
            <h3 class="data-table-title">Records</h3>
            <div class="data-table-actions">
                 <div class="data-table-search-wrap">
                    <input 
                        type="text" 
                        v-model="searchQuery" 
                        placeholder="Search..." 
                        class="data-table-search-input" 
                    />
                </div>
                <div class="data-table-count">
                    {{ paginatedItems.length }}/{{ processedItems.length }}
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="data-table-card">
            <div class="data-table-scroll">
                <table class="data-table-table">
                    <thead>
                        <tr class="data-table-head-row">
                            <th 
                                v-for="header in headers" 
                                :key="header.key" 
                                :class="[header.class, 'data-table-th']"
                            >
                                <div 
                                    class="data-table-sort"
                                    @click="header.sortable && sort(header.key)"
                                >
                                    {{ header.label }}
                                    <span v-if="header.sortable" class="data-table-sort-icons">
                                        <span :class="{ 'ui-text-cyan': sortKey === header.key && sortOrder === 'asc' }">▲</span>
                                        <span :class="{ 'ui-text-cyan': sortKey === header.key && sortOrder === 'desc' }">▼</span>
                                    </span>
                                </div>

                                <!-- Column Filter Input -->
                                <div v-if="header.filterable" class="data-table-filter">
                                    <input 
                                        type="text" 
                                        v-model="filters[header.key]" 
                                        class="data-table-filter-input"
                                        :placeholder="`Filter...`"
                                        @click.stop
                                    />
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="data-table-body">
                        <tr 
                            v-for="(item, idx) in paginatedItems" 
                            :key="item.id"
                            class="data-table-row"
                        >
                            <td 
                                v-for="header in headers" 
                                :key="header.key" 
                                :class="[header.class, 'data-table-cell']"
                            >
                                <slot :name="header.key" :item="item">
                                    <span class="data-table-cell-text">{{ getNestedValue(item, header.key) || '—' }}</span>
                                </slot>
                            </td>
                        </tr>
                        <tr v-if="paginatedItems.length === 0">
                            <td :colspan="headers.length" class="data-table-empty">
                                -- No records found --
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination Controls -->
        <div v-if="enablePagination && totalPages > 1" class="data-table-pagination">
             <span class="data-table-pager-info">Page {{ currentPage }} of {{ totalPages }}</span>
            <div class="data-table-pager-actions">
                <button 
                    class="data-table-pager-btn" 
                    :disabled="currentPage === 1" 
                    @click="currentPage--"
                >Previous</button>
                <button 
                    class="data-table-pager-btn" 
                    :disabled="currentPage === totalPages" 
                    @click="currentPage++"
                >Next</button>
            </div>
        </div>
    </div>
</template>
