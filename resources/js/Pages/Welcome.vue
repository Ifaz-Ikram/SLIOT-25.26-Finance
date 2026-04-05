<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';

const assetBase = usePage().props.assetBase;

defineProps({
    canLogin: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Head title="Login" />
    
    <div class="welcome-screen">
        <!-- Circuit Pattern Background -->
        <div class="welcome-screen__circuit"></div>

        <!-- Main Content Container - Fully Responsive -->
        <div class="welcome-screen__content">
            <main class="welcome-screen__main animate-fade-in-up">
                
                <!-- Desktop/Tablet: Two Column Layout | Mobile: Single Column -->
                <div class="welcome-grid">
                    
                    <!-- Left Column: Branding & Info (Desktop/Tablet) / Top (Mobile) -->
                    <div class="welcome-brand">
                        
                        <!-- Logo -->
                        <div class="welcome-logo-wrap">
                            <div class="welcome-logo-group">
                                <div class="welcome-logo-halo"></div>
                                <img 
                                    :src="`${assetBase}/images/sliot_logo.svg`" 
                                    alt="SLIoT Challenge Logo" 
                                    class="welcome-logo"
                                />
                            </div>
                        </div>
                        
                        <!-- Title -->
                        <div class="welcome-title-group">
                            <h1 class="welcome-title">
                                FINANCE <span class="welcome-title-accent">TRACKER</span>
                            </h1>
                            
                            <p class="welcome-subtitle">
                                Track expenses, reimbursements and approvals for <span class="welcome-subtitle-strong">SLIoT Challenge 25/26</span>.
                            </p>
                        </div>


                    </div>

                    <!-- Right Column: Login Card -->
                    <div class="welcome-login">
                        <div class="welcome-card">
                            <!-- Top gradient line -->
                            <div class="welcome-card__accent brand-accent-x"></div>

                            <div class="welcome-card__body">
                                <div class="welcome-card__header">
                                    <h2 class="welcome-card__eyebrow">Sign In</h2>
                                    <p class="welcome-card__subtext">Sign in with your Google account to continue.</p>
                                </div>

                                <a
                                    :href="route('google.redirect')"
                                    class="welcome-google-button welcome-google-button--pink"
                                >
                                    <!-- Google Logo SVG -->
                                    <svg class="welcome-google-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path fill="currentColor" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                        <path fill="currentColor" opacity="0.9" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                        <path fill="currentColor" opacity="0.9" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                        <path fill="currentColor" opacity="0.9" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                    </svg>
                                    <span>SIGN IN WITH GOOGLE</span>
                                </a>
                                
                                <p class="welcome-card__legal">
                                    Authorized Personnel Only
                                </p>
                            </div>
                        </div>

                        <!-- Feature Highlights - All Screens -->
                        <div class="welcome-features">
                            <div class="welcome-feature welcome-feature--cyan">
                                <div class="welcome-feature__head">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="welcome-feature__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <h3 class="welcome-feature__title">Expense Tracking</h3>
                                </div>
                                <p class="welcome-feature__text">Real-time monitoring of all financial transactions</p>
                            </div>
                            
                            <div class="welcome-feature welcome-feature--purple">
                                <div class="welcome-feature__head">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="welcome-feature__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <h3 class="welcome-feature__title">Budget Control</h3>
                                </div>
                                <p class="welcome-feature__text">Manage allocations and fund withdrawals</p>
                            </div>
                            
                            <div class="welcome-feature welcome-feature--green">
                                <div class="welcome-feature__head">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="welcome-feature__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <h3 class="welcome-feature__title">Team Collaboration</h3>
                                </div>
                                <p class="welcome-feature__text">Seamless multi-user access and permissions</p>
                            </div>
                            
                            <div class="welcome-feature welcome-feature--amber">
                                <div class="welcome-feature__head">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="welcome-feature__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <h3 class="welcome-feature__title">Document Management</h3>
                                </div>
                                <p class="welcome-feature__text">Attach and track payment proof files</p>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</template>
