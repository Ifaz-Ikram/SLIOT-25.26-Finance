<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="bg-[var(--hex-121212)] p-4 sm:p-6 lg:p-8 rounded-lg border border-red-900/20 shadow-[0_0_15px_rgba(var(--danger-red-rgb),0.05)] relative overflow-hidden">
        <!-- Top Gradient Line -->
        <div class="absolute top-0 left-0 right-0 h-1 brand-accent-x"></div>
        
        <header class="mb-6 sm:mb-8">
            <h2 class="text-xl font-bold text-red-500 uppercase tracking-wide">
                Delete <span class="text-red-600">Account</span>
            </h2>

            <p class="mt-2 text-sm text-gray-400">
                Permanently delete your account and remove all personal information.
            </p>
        </header>

        <!-- Danger Banner -->
        <div class="mb-6 sm:mb-8 rounded-lg border border-red-600/20 bg-[var(--hex-1a0a0a)] p-4 sm:p-5 flex gap-4 sm:gap-5 items-start">
            <div class="p-2 rounded bg-red-600/10 text-red-500 shrink-0 border border-red-600/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <h4 class="text-xs font-black text-red-500 uppercase tracking-[0.2em] mb-1">Warning</h4>
                <p class="text-[11px] text-gray-500 leading-relaxed font-medium">
                    This action **cannot be undone**. All your data, access, and history will be cleared from the system permanently.
                </p>
            </div>
        </div>

        <DangerButton @click="confirmUserDeletion" class="bg-red-600 hover:bg-red-500 text-white shadow-[0_0_15px_var(--rgba-220-38-38-0_4)] border-none px-8 sm:px-10 py-3 font-bold uppercase tracking-widest text-[11px] whitespace-nowrap">
            Delete Account
        </DangerButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6 sm:p-8 lg:p-10 bg-[var(--hex-121212)] border border-red-900/50 rounded-lg relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1 brand-accent-x"></div>

                <div class="flex items-center gap-3 sm:gap-4 mb-6 sm:mb-8">
                     <div class="w-12 h-12 rounded bg-red-600/10 flex items-center justify-center text-red-500 text-2xl font-bold">
                        !
                     </div>
                     <div>
                        <h2 class="text-xl font-black text-white uppercase tracking-widest">
                            Confirm Deletion
                        </h2>
                        <p class="text-[10px] text-gray-500 uppercase font-bold tracking-wider">Please confirm your password</p>
                     </div>
                </div>

                <p class="text-xs sm:text-sm text-gray-400 leading-relaxed mb-6 sm:mb-8">
                    To delete your account, please enter your password. This will permanently remove your user record from the system.
                </p>

                <div class="space-y-2">
                    <InputLabel
                        for="password"
                        value="Enter Password"
                        class="text-gray-400 text-[10px] font-black uppercase tracking-widest"
                    />

                    <TextInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="block w-full bg-[var(--hex-0a0a0a)] border-gray-800 text-white focus:border-red-600 focus:ring-red-600/20 py-4 px-6 text-lg font-mono"
                        placeholder="••••••••"
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div class="mt-8 sm:mt-10 flex flex-col-reverse sm:flex-row justify-end gap-3 sm:gap-5">
                    <SecondaryButton @click="closeModal" class="border-gray-800 text-gray-500 hover:bg-gray-900 hover:text-white px-8 py-3 uppercase text-[10px] font-black tracking-widest">
                        Cancel
                    </SecondaryButton>

                    <DangerButton
                        class="bg-red-600 hover:bg-red-500 shadow-[0_0_20px_var(--rgba-220-38-38-0_5)] border-none px-10 py-3 uppercase text-[10px] font-black tracking-widest"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Delete My Account
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
