<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="guest-layout">
        
        <!-- Left Side: Visual / Decoration (Desktop Only) -->
        <div class="guest-layout__visual">
            <!-- Background Texture -->
            <div class="guest-layout__visual-texture"></div>
            
            <!-- Glow Effects -->
            <div class="guest-layout__visual-glow"></div>
            
            <div class="guest-layout__visual-content">
                 <Link :href="route('home')" class="guest-layout__logo-link">
                    <div class="guest-layout__logo-halo"></div>
                     <ApplicationLogo class="guest-layout__logo" />
                 </Link>

                <h1 class="guest-layout__title">SLIoT <span class="guest-layout__title-accent">Finance</span></h1>
                <p class="guest-layout__subtitle">
                    Secure financial management system for SLIoT Challenge 2025/26.
                </p>

                 <div class="guest-layout__badge">
                    <svg xmlns="http://www.w3.org/2000/svg" class="guest-layout__badge-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="guest-layout__badge-text">Authorized Personnel Only</span>
                </div>
            </div>

            <!-- Footer Info -->
            <div class="guest-layout__visual-footer">
                System v1.0.0 | SLIoT Challenge
            </div>
        </div>

        <!-- Right Side: Form Content -->
        <div class="guest-layout__content">
             <!-- Mobile Background Texture -->
            <div class="guest-layout__mobile-texture"></div>
            
            <!-- Mobile Logo -->
            <div class="guest-layout__mobile-brand">
                <Link :href="route('home')">
                    <ApplicationLogo class="guest-layout__mobile-logo" />
                </Link>
                <h2 class="guest-layout__mobile-title">Finance Tracker</h2>
            </div>
             
             <!-- Content Card -->
            <div class="guest-layout__card">
                 <!-- Top Gradient Line -->
                <div class="guest-layout__card-accent"></div>
                
                <div class="guest-layout__card-body">
                     <slot />
                </div>
            </div>

             <!-- Mobile Footer -->
            <div class="guest-layout__mobile-footer">
                 <div class="guest-layout__mobile-footer-warning">
                    <svg xmlns="http://www.w3.org/2000/svg" class="guest-layout__mobile-footer-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="guest-layout__mobile-footer-text">Authorized Only</span>
                </div>
                <div class="guest-layout__mobile-footer-version">SLIoT Finance v1.0</div>
            </div>
        </div>
    </div>
</template>
