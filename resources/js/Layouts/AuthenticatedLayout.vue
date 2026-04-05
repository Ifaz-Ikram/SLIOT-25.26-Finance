<script setup>
import { Link, usePage } from '@inertiajs/vue3';

import { ref } from 'vue';

const user = usePage().props.auth.user;
const assetBase = usePage().props.assetBase;
const imageLoadError = ref(false);

// Get user initials for avatar
const userInitials = user.name.split(' ').map(n => n.charAt(0)).join('').substring(0, 2).toUpperCase();
</script>

<template>
    <div class="drawer auth-layout">
        <input id="app-drawer" type="checkbox" class="drawer-toggle" />
        
        <div class="drawer-content auth-layout__content">
            <!-- Top navbar for mobile -->
            <header class="auth-topbar">
                <div class="auth-topbar__left">
                    <label for="app-drawer" aria-label="open sidebar" class="btn btn-square btn-ghost auth-topbar__toggle">
                        <svg xmlns="http://www.w3.org/2000/svg" class="auth-topbar__toggle-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </label>
                </div>
                <div class="auth-topbar__title"> <!-- pr-12 to balance the hamburger -->
                    <span class="auth-topbar__brand">SLIoT <span class="auth-topbar__brand-accent">Finance</span></span>
                </div>
            </header>

            <!-- Page content -->
            <main class="auth-main tech-grid-bg">
                <!-- Tech grid overlay -->
                <div class="auth-main__overlay"></div>

                <div class="auth-main__inner">
                    <!-- Page Heading -->
                    <header v-if="$slots.header" class="auth-main__header">
                        <slot name="header" />
                    </header>

                    <slot />
                </div>
            </main>
        </div>

        <!-- Sidebar -->
        <div class="drawer-side auth-sidebar">
            <label for="app-drawer" aria-label="close sidebar" class="drawer-overlay auth-sidebar__overlay"></label>
            <aside class="auth-sidebar__panel">
                <!-- Decorative Border -->
                <div class="auth-sidebar__edge"></div>

                <!-- Logo area -->
                <div class="auth-sidebar__brand">
                    <!-- Top gradient line -->
                    <div class="auth-sidebar__brand-line"></div>
                    <div class="auth-sidebar__brand-content">
                        <div class="auth-sidebar__brand-logo">
                            <img :src="`${assetBase}/images/sliot_logo.svg`" alt="Logo" class="auth-sidebar__brand-image" />
                        </div>
                        <div class="auth-sidebar__brand-text">
                            <h1 class="auth-sidebar__brand-title">SLIoT</h1>
                            <p class="auth-sidebar__brand-subtitle">Finance System</p>
                        </div>
                    </div>
                </div>

                <!-- Navigation -->
                <nav class="auth-sidebar__nav sidebar-scroll">
                    <!-- Mission Control / Overview -->
                    <div class="nav-section">
                        <!-- <h3 class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-[0.15em] mb-4 font-display flex items-center gap-2">
                             <div class="w-1 h-1 rounded-full bg-[var(--brand-cyan)]"></div>
                             Mission Control
                        </h3> -->
                        <ul class="auth-nav-list">
                            <li>
                                <Link 
                                    :href="route('dashboard')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('dashboard') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('dashboard') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('dashboard') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Dashboard</span>
                                </Link>
                            </li>
                            <li>
                                <Link 
                                    :href="route('overview')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('overview') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('overview') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('overview') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Overview</span>
                                </Link>
                            </li>
                            <li>
                                <Link 
                                    :href="route('contacts.summary')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('contacts.summary') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('contacts.summary') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('contacts.summary') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Contact Balances</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Capital Flow / Money In -->
                    <div class="nav-section">
                        <!-- <h3 class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-[0.15em] mb-4 font-display flex items-center gap-2">
                             <div class="w-1 h-1 rounded-full bg-[var(--brand-cyan)]"></div>
                             Capital Flow
                        </h3> -->
                        <ul class="auth-nav-list">
                            <li>
                                <Link 
                                    :href="route('sponsor-inflows.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('sponsor-inflows.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('sponsor-inflows.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('sponsor-inflows.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Sponsor Inflows</span>
                                </Link>
                            </li>
                            <li>
                                <Link 
                                    :href="route('expenses.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('expenses.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('expenses.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('expenses.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Bills & Expenses</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Internal Money Moves -->
                    <div class="nav-section">
                        <!-- <h3 class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-[0.15em] mb-4 font-display flex items-center gap-2">
                             <div class="w-1 h-1 rounded-full bg-[var(--brand-cyan)]"></div>
                             Money Moves
                        </h3> -->
                        <ul class="auth-nav-list">
                            <li>
                                <Link 
                                    :href="route('payments.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('payments.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('payments.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('payments.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Expense Settlements</span>
                                </Link>
                            </li>
                            <li>
                                <Link 
                                    :href="route('cash-advances.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('cash-advances.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('cash-advances.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('cash-advances.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Fund Withdrawals</span>
                                </Link>
                            </li>
                            <li>
                                <Link 
                                    :href="route('internal-reimbursements.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('internal-reimbursements.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('internal-reimbursements.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('internal-reimbursements.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Internal Transfers</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Administration -->
                    <div class="nav-section" v-if="$page.props.permissions.view_users">
                        <!-- <h3 class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-[0.15em] mb-4 font-display flex items-center gap-2">
                             <div class="w-1 h-1 rounded-full bg-[var(--brand-cyan)]"></div>
                             Administration
                        </h3> -->
                        <ul class="auth-nav-list">
                             <li>
                                <Link 
                                    :href="route('users.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('users.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('users.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('users.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Users</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- System Config / Setup -->
                    <div class="nav-section">
                        <!-- <h3 class="px-4 text-[11px] font-bold text-gray-500 uppercase tracking-[0.15em] mb-4 font-display flex items-center gap-2">
                             <div class="w-1 h-1 rounded-full bg-[var(--brand-cyan)]"></div>
                             System Config
                        </h3> -->
                        <ul class="auth-nav-list">
                            <li>
                                <Link 
                                    :href="route('budget-lines.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('budget-lines.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('budget-lines.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('budget-lines.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Budget Lines</span>
                                </Link>
                            </li>
                            <li>
                                <Link 
                                    :href="route('contacts.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('contacts.*') && !route().current('contacts.summary') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('contacts.*') && !route().current('contacts.summary') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('contacts.*') && !route().current('contacts.summary') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Contacts</span>
                                </Link>
                            </li>
                            <li>
                                <Link 
                                    :href="route('settings.index')" 
                                    class="nav-link auth-nav-link"
                                    :class="route().current('settings.*') 
                                        ? 'auth-nav-link--active' 
                                        : 'auth-nav-link--inactive'"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-nav-icon" :class="route().current('settings.*') ? 'auth-nav-icon--active' : 'auth-nav-icon--inactive'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="auth-nav-text" :class="route().current('settings.*') ? 'auth-nav-text--active' : 'auth-nav-text--inactive'">Settings</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>

                <!-- Footer / User Profile -->
                <div class="auth-sidebar__footer">
                    <div class="dropdown dropdown-top auth-member-menu">
                        <div tabindex="0" role="button" class="auth-member-trigger">
                            <div v-if="user.avatar && !imageLoadError" class="auth-member-avatar">
                                <img :src="user.avatar" :alt="user.name" class="auth-member-avatar-image" referrerpolicy="no-referrer" @error="imageLoadError = true" />
                            </div>
                            <div v-else class="auth-member-avatar-fallback">
                                {{ userInitials }}
                            </div>
                            <div class="auth-member-info">
                                <p class="auth-member-name">{{ user.name }}</p>
                                <div class="auth-member-role">
                                    <span class="auth-member-role-badge">
                                        {{ user.roleLabel || user.role }}
                                    </span>
                                </div>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" class="auth-member-gear" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <ul tabindex="0" class="dropdown-content menu auth-member-menu-content">
                             <li class="menu-title auth-member-menu-title">Account</li>
                            <li><Link :href="route('profile.edit')" class="auth-member-menu-link">Profile Settings</Link></li>
                             <div class="divider auth-member-menu-divider"></div>
                            <li><Link :href="route('logout')" method="post" as="button" class="auth-member-menu-link auth-member-menu-link--danger">Log Out</Link></li>
                        </ul>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</template>
