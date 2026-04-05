<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section class="bg-[var(--hex-121212)] p-4 sm:p-6 lg:p-8 rounded-lg border border-gray-800 shadow-xl relative overflow-hidden">
        <!-- Top Gradient Line -->
        <div class="absolute top-0 left-0 right-0 h-1 brand-accent-x"></div>

        <header class="mb-6 sm:mb-8">
            <h2 class="text-xl font-bold text-white uppercase tracking-wide">
                Profile <span class="text-[var(--brand-cyan)]">Information</span>
            </h2>
            <p class="mt-2 text-sm text-gray-400">
                Update your account's profile name and email address.
            </p>
        </header>

        <!-- Notice -->
        <div class="mb-6 sm:mb-8 rounded-lg border border-[rgba(var(--brand-cyan-rgb),0.2)] bg-[var(--hex-0a1012)] p-3 sm:p-4 flex gap-3 sm:gap-4 items-start">
            <div class="p-2 rounded bg-[rgba(var(--brand-cyan-rgb),0.1)] text-[var(--brand-cyan)]">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-1">Account Sync</h4>
                <p class="text-[11px] text-gray-500 leading-relaxed font-medium">
                    This account is linked to your **Google Login**. Make sure your email address is correct so you don't lose access.
                </p>
            </div>
        </div>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="space-y-5 sm:space-y-6"
        >
            <div>
                <InputLabel for="name" value="Name" />
                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full bg-[var(--hex-0a0a0a)] border-gray-700 text-white focus:border-[var(--brand-cyan)] focus:ring-[rgba(var(--brand-cyan-rgb),0.2)]"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email Address" />
                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full bg-[var(--hex-0a0a0a)] border-gray-700 text-white font-mono focus:border-[var(--brand-cyan)] focus:ring-[rgba(var(--brand-cyan-rgb),0.2)]"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-400">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="text-[var(--brand-cyan)] hover:underline decoration-dotted underline-offset-4 focus:outline-none rounded-md italic font-medium"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-bold text-[var(--success-green)] uppercase tracking-wider"
                >
                    A new verification link has been sent to your email.
                </div>
            </div>

            <div class="flex items-center gap-4 pt-6 border-t border-gray-800">
                <PrimaryButton 
                    :disabled="form.processing" 
                    class="bg-[var(--brand-cyan)] hover:bg-[var(--brand-cyan-hover)] text-black shadow-[0_0_15px_rgba(var(--brand-cyan-rgb),0.4)] border-none px-6 sm:px-8 py-3 font-bold uppercase tracking-widest text-[11px] transition-all active:scale-95 whitespace-nowrap"
                >
                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-xs text-[var(--success-green)] font-black uppercase tracking-[0.2em]"
                    >
                        Profile Updated
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
