<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import { fieldClass } from '@/components/website/form';
import { update } from '@/routes/password';
import { update as otpUpdate } from '@/routes/password/otp';

defineOptions({
    layout: {
        title: 'Choose a new password',
        description:
            'Please enter your new password to regain access to your account',
    },
});

const props = defineProps<{
    /** 'otp' = after a verified code; otherwise an emailed reset link (sent by an admin). */
    mode?: 'otp';
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);
</script>

<template>
    <Head title="Reset password" />

    <Form
        v-bind="mode === 'otp' ? otpUpdate.form() : update.form()"
        :transform="
            (data) => (mode === 'otp' ? data : { ...data, token, email })
        "
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-5"
    >
        <div>
            <label
                for="email"
                class="mb-2 block text-sm font-medium text-site-ink"
            >
                Email address
            </label>
            <input
                id="email"
                type="email"
                name="email"
                autocomplete="email"
                v-model="inputEmail"
                readonly
                :class="[fieldClass, 'cursor-not-allowed opacity-75']"
            />
            <InputError :message="errors.email" class="mt-1.5 text-site-red" />
        </div>

        <div>
            <label
                for="password"
                class="mb-2 block text-sm font-medium text-site-ink"
            >
                New password
            </label>
            <PasswordInput
                id="password"
                name="password"
                autocomplete="new-password"
                v-focus
                placeholder="Enter new password"
                :passwordrules="passwordRules"
                :class="fieldClass"
                :aria-invalid="!!errors.password || undefined"
            />
            <InputError
                :message="errors.password"
                class="mt-1.5 text-site-red"
            />
        </div>

        <div>
            <label
                for="password_confirmation"
                class="mb-2 block text-sm font-medium text-site-ink"
            >
                Confirm new password
            </label>
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                autocomplete="new-password"
                placeholder="Confirm new password"
                :passwordrules="passwordRules"
                :class="fieldClass"
                :aria-invalid="!!errors.password_confirmation || undefined"
            />
            <InputError
                :message="errors.password_confirmation"
                class="mt-1.5 text-site-red"
            />
        </div>

        <button
            type="submit"
            class="mt-2 flex h-13 w-full items-center justify-center gap-2.5 rounded-site-btn bg-site-red text-[15px] font-semibold text-white transition-colors hover:bg-site-red-dark focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none disabled:opacity-60"
            :disabled="processing"
            data-test="reset-password-button"
        >
            <AppIcon
                v-if="processing"
                name="progress_activity"
                :size="18"
                class="animate-spin"
            />
            <AppIcon v-else name="lock_reset" :size="18" />
            <span v-if="processing">Resetting password…</span>
            <template v-else>
                <span>Reset password</span>
                <SiteArrow glyph="→" />
            </template>
        </button>
    </Form>
</template>
