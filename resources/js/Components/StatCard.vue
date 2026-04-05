<script setup>
defineProps({
    title: String,
    value: [String, Number],
    subtitle: String,
    icon: String,
    color: {
        type: String,
        default: 'cyan', // Default to cyan (primary theme color)
        validator: (v) => ['cyan', 'emerald', 'amber', 'red', 'gray'].includes(v)
    }
});

const colorClasses = {
    cyan: 'stat-card-color-cyan',
    emerald: 'stat-card-color-emerald',
    amber: 'stat-card-color-amber',
    red: 'stat-card-color-red',
    gray: 'stat-card-color-gray',
};

const textColors = {
    cyan: 'ui-text-cyan',
    emerald: 'stat-card-text-emerald',
    amber: 'stat-card-text-amber',
    red: 'stat-card-text-red',
    gray: 'stat-card-text-gray',
};

const shadowColors = {
    cyan: 'stat-card-shadow-cyan',
    emerald: 'stat-card-shadow-emerald',
    amber: 'stat-card-shadow-amber',
    red: 'stat-card-shadow-red',
    gray: 'stat-card-shadow-gray',
};
</script>

<template>
    <div class="stat-card">
        <!-- Top Gradient Glow -->
        <div 
            class="stat-card-glow"
            :class="textColors[color]"
        ></div>

        <div class="stat-card-content">
            <div>
                <div class="stat-card-title">{{ title }}</div>
                <div 
                    class="stat-card-value"
                    :class="[textColors[color], shadowColors[color]]"
                >
                    {{ value }}
                </div>
                <div v-if="subtitle" class="stat-card-subtitle">{{ subtitle }}</div>
            </div>
            
            <div v-if="icon" 
                class="stat-card-icon"
                :class="colorClasses[color]"
            >
                {{ icon }}
            </div>
        </div>
    </div>
</template>
