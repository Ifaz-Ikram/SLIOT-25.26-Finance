<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import { computed } from 'vue';

const props = defineProps({
    contacts: Array,
    types: Array,
});

const userPermissions = usePage().props.userPermissions;

const headers = [
    { key: 'contact_code', label: 'Code', sortable: true, filterable: true, class: 'table-shared-col-code' },
    { key: 'name', label: 'Name', sortable: true, filterable: true, class: 'table-parties-col-name' },
    { key: 'type', label: 'Type', sortable: true, filterable: true, class: 'table-parties-col-type' },
    { key: 'email', label: 'Email', sortable: true, filterable: true, class: 'table-parties-col-email' },
    { key: 'actions', label: 'Actions', sortable: false, filterable: false, class: 'table-parties-col-actions' },
];

const deleteContact = (id) => {
    if (confirm('Are you sure you want to delete this contact?')) {
        router.delete(route('contacts.destroy', id), {
            onError: () => {
                alert('Could not delete contact. They might be linked to existing records.');
            }
        });
    }
};

const typeLabels = {
    member: 'Member',
    vendor: 'Vendor',
    external: 'External',
};

const getTypeBadgeClass = (type) => {
    switch (type) {
        case 'member':
            return 'table-parties-type-badge--member';
        case 'vendor':
            return 'table-parties-type-badge--vendor';
        case 'external':
            return 'table-parties-type-badge--external';
        default:
            return 'table-shared-type-badge--default';
    }
};

// Computed Stats
const totalContacts = computed(() => props.contacts.length);
const memberCount = computed(() => props.contacts.filter(c => c.type === 'member').length);
const vendorCount = computed(() => props.contacts.filter(c => c.type === 'vendor').length);
const externalCount = computed(() => props.contacts.filter(c => c.type === 'external').length);
</script>

<template>
    <Head title="Contacts Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">Contacts</h2>
                    <p class="ui-subtitle">Manage committee members and vendors.</p>
                </div>
                <div class="ui-header-actions">
                    <Link 
                        :href="route('contacts.summary')" 
                        class="ui-button ui-button--secondary"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        Summary
                    </Link>
                    <Link 
                        v-if="userPermissions.canCreate"
                        :href="route('contacts.create')" 
                        class="ui-button ui-button--primary"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="ui-icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                        </svg>
                        Add Contact
                    </Link>
                </div>
            </div>
        </template>

        <div class="table-parties">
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
                            <h3 class="ui-guide-title">About Contacts</h3>
                            <p class="ui-guide-text">
                                Contacts track who paid or received money. They are distinct from login users. Internal <strong class="table-parties-guide-strong shared-color-cyan">MEMBERS</strong> and external <strong class="table-parties-guide-strong table-shared-color-warning">VENDORS</strong> allow for tracking liabilities.
                            </p>
                        </div>
                    </div>
                </div>

                
                <!-- Quick Stats Row -->
                 <div class="totals-grid totals-grid--4">
                    <!-- Total -->
                    <div class="total-card">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <dt class="total-label">Total Contacts</dt>
                        <dd class="total-value">{{ totalContacts }}</dd>
                    </div>

                     <!-- Members -->
                    <div class="total-card total-card--cyan">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 12a4 4 0 100-8 4 4 0 000 8zm-7 9a7 7 0 1114 0H5z" />
                            </svg>
                        </div>
                        <dt class="total-label">Members</dt>
                        <dd class="total-value">{{ memberCount }}</dd>
                    </div>

                     <!-- Vendors -->
                    <div class="total-card total-card--purple">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 3h-8a2 2 0 00-2 2v2h12V5a2 2 0 00-2-2zM6 7H4a2 2 0 00-2 2v6a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2h-2" />
                            </svg>
                        </div>
                        <dt class="total-label">Vendors</dt>
                        <dd class="total-value">{{ vendorCount }}</dd>
                    </div>

                    <!-- External -->
                    <div class="total-card total-card--warning">
                        <div class="total-watermark">
                            <svg xmlns="http://www.w3.org/2000/svg" class="total-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12h18M12 3a15 15 0 010 18M12 3a15 15 0 000 18M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <dt class="total-label">External</dt>
                        <dd class="total-value">{{ externalCount }}</dd>
                    </div>
                 </div>

                <!-- Main Content (Table) -->
                <div class="ui-table-card">
                    <div class="ui-table-body">
                        <DataTable 
                            :items="contacts" 
                            :headers="headers"
                            :items-per-page="50"
                            class="records-table"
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
                                <span class="table-parties-name">{{ item.name }}</span>
                            </template>

                            <template #type="{ item }">
                                <span 
                                    class="table-shared-type-badge"
                                    :class="getTypeBadgeClass(item.type)"
                                >
                                    {{ typeLabels[item.type] || item.type }}
                                </span>
                            </template>

                            <template #email="{ item }">
                                <span class="table-parties-email">{{ item.email || '—' }}</span>
                            </template>

                            <template #actions="{ item }">
                                <div class="ui-table-actions">
                                    <Link 
                                        :href="route('contacts.show', item.id)" 
                                        class="ui-table-action"
                                    >
                                        View
                                    </Link>
                                    <Link 
                                        v-if="userPermissions.canEdit"
                                        :href="route('contacts.edit', item.id)" 
                                        class="ui-table-action"
                                    >
                                        Edit
                                    </Link>
                                    <button 
                                        v-if="userPermissions.canDelete"
                                        @click="deleteContact(item.id)"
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
