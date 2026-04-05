<script setup>
import { usePage } from '@inertiajs/vue3';
const assetBase = usePage().props.assetBase;
</script>

<template>
    <img :src="`${assetBase}/images/sliot_logo.svg`" alt="SLIoT Challenge Logo" class="application-logo" />
</template>
