<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { clearAllDrafts } from '@/Composables/useLocalDraft';
import { computed } from 'vue';
import { formatDateTime } from '@/utils';

const props = defineProps({
    settings: Object,
    googleConnected: Boolean,
    canConfigure: Boolean,
    canSync: Boolean,
    syncState: Object,
});

const form = useForm({
    drive_root_folder_id: props.settings.drive_root_folder_id || '',
    sheets_export_spreadsheet_id: props.settings.sheets_export_spreadsheet_id || '',
});

const submit = () => {
    form.post(route('settings.update'));
};

const disconnectGoogle = () => {
    if (confirm('Are you sure you want to disconnect Google Drive?')) {
        router.post(route('settings.google.disconnect'));
    }
};

const exportToSheets = () => {
    router.post(route('export.sheets'));
};

const clearAllDraftsWithConfirm = () => {
    if (confirm('Clear all saved drafts from this device? This cannot be undone.')) {
        clearAllDrafts();
    }
};

const syncStatus = computed(() => props.syncState?.status || 'idle');
const syncQueued = computed(() => Boolean(props.syncState?.queued));
const syncSetupNeeded = computed(() => !props.googleConnected || !form.sheets_export_spreadsheet_id);
const syncLabel = computed(() => {
    if (syncStatus.value === 'syncing') return 'Sync in progress';
    if (syncStatus.value === 'failed') return 'Sync failed';
    if (syncStatus.value === 'queued' || syncQueued.value) return 'Queued to sync';
    if (syncSetupNeeded.value) return 'Setup required';
    if (syncStatus.value === 'success') return 'Up to date';
    return 'Ready to sync';
});
const syncBadgeClass = computed(() => {
    if (syncStatus.value === 'syncing') return 'shared-config-sync-badge--syncing';
    if (syncStatus.value === 'failed') return 'shared-config-sync-badge--failed';
    if (syncStatus.value === 'queued' || syncQueued.value) return 'shared-config-sync-badge--queued';
    if (syncSetupNeeded.value) return 'shared-config-sync-badge--setup';
    if (syncStatus.value === 'success') return 'shared-config-sync-badge--success';
    return 'shared-config-sync-badge--idle';
});
const lastSyncedText = computed(() => {
    const ts = props.syncState?.lastSyncedAt;
    if (!ts) return 'Never';
    return formatDateTime(ts);
});
</script>

<template>
    <Head title="Settings" />

    <AuthenticatedLayout>
        <template #header>
            <div class="ui-header ui-header--split-sm">
                <div class="ui-header-left">
                    <h2 class="ui-title">
                        System <span class="ui-text-cyan">Settings</span>
                    </h2>
                    <p class="ui-subtitle">Configure global application settings and preferences.</p>
                </div>
            </div>
        </template>

        <div class="shared-detail">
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
                            <h3 class="ui-guide-title">Configuration Protocol</h3>
                            <p class="ui-guide-text">
                                Changes made here affect the <span class="shared-config-guide-highlight">entire application</span>. 
                                Ensure you have the correct Google Drive folder and Sheets IDs before saving.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="shared-config-grid">
                    <!-- Google Drive Connection -->
                    <div class="shared-config-card">
                        <div class="shared-config-card-header shared-config-card-header--stacked">
                            <h3 class="shared-card-title">Google Integration</h3>
                             <div class="shared-config-status">
                                <span class="shared-config-status-dot" :class="googleConnected ? 'shared-config-status-dot--online' : 'shared-config-status-dot--offline'"></span>
                                <span class="shared-status-text" :class="googleConnected ? 'shared-color-success' : 'shared-color-muted'">
                                    {{ googleConnected ? 'ONLINE' : 'OFFLINE' }}
                                </span>
                            </div>
                        </div>

                        <div class="shared-panel-row">
                            <div class="shared-config-connection-body">
                                <h4 class="shared-config-connection-title">Drive Connection Status</h4>
                                <p class="shared-muted-text">Required for receipt uploads and backups.</p>
                            </div>
                            
                            <a 
                                v-if="!googleConnected"
                                :href="route('settings.google.connect')"
                                class="shared-config-connect-button"
                            >
                                Connect Google
                            </a>
                            <button 
                                v-else-if="canConfigure"
                                @click="disconnectGoogle"
                                class="shared-config-disconnect-button"
                            >
                                Disconnect
                            </button>
                            <span v-else class="shared-config-connected-text">Connected</span>
                        </div>
                    </div>

                    <!-- Drive & Sheets Settings -->
                    <div class="shared-config-card">
                        <div class="shared-config-card-header">
                            <h3 class="shared-card-title">Drive Resources</h3>
                        </div>

                        <form @submit.prevent="submit" class="shared-config-form">
                            <div class="shared-detail-col">
                                <label class="shared-config-label">
                                    Root Folder ID
                                </label>
                                <div class="shared-config-input-wrap">
                                    <span class="shared-config-input-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="shared-icon-md" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                        </svg>
                                    </span>
                                    <input 
                                        type="text" 
                                        v-model="form.drive_root_folder_id"
                                        class="shared-config-input"
                                        placeholder="Enter Google Drive folder ID"
                                    />
                                </div>
                                <p class="shared-config-help">Found in URL: drive.google.com/drive/folders/...</p>
                            </div>

                            <div class="shared-detail-col">
                                <label class="shared-config-label">
                                    Export Spreadsheet ID
                                </label>
                                <div class="shared-config-input-wrap">
                                    <span class="shared-config-input-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="shared-icon-md" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </span>
                                    <input 
                                        type="text" 
                                        v-model="form.sheets_export_spreadsheet_id"
                                        class="shared-config-input"
                                        placeholder="Enter Google Sheets spreadsheet ID"
                                    />
                                </div>
                                <p class="shared-config-help">Found in URL: docs.google.com/spreadsheets/d/...</p>
                            </div>

                            <div class="shared-config-form-actions">
                                <button 
                                    v-if="canConfigure"
                                    type="submit" 
                                    class="shared-config-primary-button"
                                    :disabled="form.processing"
                                >
                                    <span v-if="form.processing" class="shared-config-spinner">
                                        <svg class="shared-icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="shared-config-spinner-circle" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="shared-config-spinner-path" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                    </span>
                                    Save Configuration
                                </button>
                                <span v-else class="shared-note">Only Finance Lead can modify settings</span>
                            </div>
                        </form>
                    </div>

                    <!-- Data Export -->
                    <div class="shared-config-card">
                        <div class="shared-config-card-header">
                            <h3 class="shared-card-title">Data Actions</h3>
                        </div>

                        <div class="shared-panel-row">
                            <div class="shared-panel-info">
                                <div class="shared-config-action-title-row">
                                    <h4 class="shared-panel-title">Manual Export</h4>
                                    <span
                                        class="shared-config-sync-badge"
                                        :class="syncBadgeClass"
                                    >
                                        {{ syncLabel }}
                                    </span>
                                </div>
                                <p class="shared-muted-text">Push all current data to the configured Google Sheet.</p>
                                <p class="shared-config-action-meta">Last synced: {{ lastSyncedText }}</p>
                            </div>
                            
                            <button 
                                v-if="canSync"
                                @click="exportToSheets"
                                :disabled="!googleConnected || !form.sheets_export_spreadsheet_id"
                                class="shared-config-sync-button"
                            >
                                <span class="shared-config-sync-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="shared-icon-md" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                </span>
                                Sync Now
                            </button>
                            <span v-else class="shared-note">You don't have permission to sync</span>
                        </div>
                    </div>

                    <!-- Draft Storage -->
                    <div class="shared-config-card">
                        <div class="shared-config-card-header">
                            <h3 class="shared-card-title">Draft Storage</h3>
                        </div>

                        <div class="shared-panel-row">
                            <div class="shared-panel-info">
                                <h4 class="shared-panel-title">Clear All Drafts</h4>
                                <p class="shared-muted-text">
                                    Removes all saved form drafts stored on this device.
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="clearAllDraftsWithConfirm"
                                class="shared-config-warning-button"
                            >
                                Clear All Drafts
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </AuthenticatedLayout>
</template>
