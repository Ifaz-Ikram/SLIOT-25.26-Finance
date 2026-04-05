<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section class="bg-[var(--hex-121212)] p-4 sm:p-6 lg:p-8 rounded-lg border border-gray-800 shadow-xl relative overflow-hidden">
        <!-- Top Gradient Line -->
        <div class="absolute top-0 left-0 right-0 h-1 brand-accent-x"></div>

        <header class="mb-6 sm:mb-8">
            <h2 class="text-xl font-bold text-white uppercase tracking-wide">
                Update <span class="text-purple-400">Password</span>
            </h2>
            <p class="mt-2 text-sm text-gray-400">
                Change your password to keep your account secure.
            </p>
        </header>

        <!-- Security Banner -->
        <div class="mb-6 sm:mb-8 rounded-lg border border-purple-600/20 bg-[var(--hex-120a12)] p-3 sm:p-4 flex gap-3 sm:gap-4 items-start">
            <div class="p-2 rounded bg-purple-600/10 text-purple-400 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 00-2 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-1">Security Hint</h4>
                <p class="text-[11px] text-gray-500 leading-relaxed font-medium">
                    Use a strong password with a mix of letters, numbers, and symbols to protect your treasury data.
                </p>
            </div>
        </div>

        <form @submit.prevent="updatePassword" class="space-y-5 sm:space-y-6">
            <div>
                <InputLabel for="current_password" value="Current Password" />

                <TextInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    class="mt-1 block w-full bg-[var(--hex-0a0a0a)] border-gray-800 text-white focus:border-purple-600 focus:ring-purple-600/20"
                    autocomplete="current-password"
                />

                <InputError
                    :message="form.errors.current_password"
                    class="mt-2"
                />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 pt-4 border-t border-gray-900">
                <div>
                    <InputLabel for="password" value="New Password" />

                    <TextInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="mt-1 block w-full bg-[var(--hex-0a0a0a)] border-gray-800 text-white focus:border-purple-600 focus:ring-purple-600/20"
                        autocomplete="new-password"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div>
                    <InputLabel
                        for="password_confirmation"
                        value="Confirm New Password"
                    />

                    <TextInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        class="mt-1 block w-full bg-[var(--hex-0a0a0a)] border-gray-800 text-white focus:border-purple-600 focus:ring-purple-600/20"
                        autocomplete="new-password"
                    />

                    <InputError
                        :message="form.errors.password_confirmation"
                        class="mt-2"
                    />
                </div>
            </div>

            <div class="flex items-center gap-4 pt-6 border-t border-gray-800">
                <PrimaryButton 
                    :disabled="form.processing" 
                    class="bg-purple-600 hover:bg-purple-500 text-white shadow-[0_0_15px_var(--rgba-147-51-234-0_4)] border-none px-6 sm:px-8 py-3 font-bold uppercase tracking-widest text-[11px] transition-all active:scale-95 whitespace-nowrap"
                >
                    {{ form.processing ? 'Saving...' : 'Change Password' }}
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-xs text-purple-400 font-black uppercase tracking-[0.2em]"
                    >
                        Password Changed
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
