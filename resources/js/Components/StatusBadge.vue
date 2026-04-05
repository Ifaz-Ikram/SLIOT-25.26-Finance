<script setup>
defineProps({
    status: String,
    type: {
        type: String,
        default: 'status', // 'status' or 'approval'
    }
});

const statusColors = {
    draft: 'status-badge-gray',
    ongoing: 'status-badge-cyan',
    done: 'status-badge-success',
    closed: 'status-badge-closed',
    active: 'status-badge-cyan',
    inactive: 'status-badge-danger',
};

const approvalColors = {
    not_required: 'status-badge-gray',
    pending: 'status-badge-warning',
    approved: 'status-badge-success',
    rejected: 'status-badge-danger',
};

const getColor = (status, type) => {
    if (type === 'approval') {
        return approvalColors[status] || 'status-badge-gray';
    }
    return statusColors[status] || 'status-badge-gray';
};

const formatLabel = (status) => {
    if (!status) return '';
    return status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
};
</script>

<template>
    <span 
        class="status-badge" 
        :class="getColor(status, type)"
    >
        {{ formatLabel(status) }}
    </span>
</template>
