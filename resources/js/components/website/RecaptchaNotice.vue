<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Google requires this text wherever the reCAPTCHA badge is hidden (see app.css). */
defineProps<{ dark?: boolean }>();

const page = usePage();
const enabled = computed(
    () =>
        (page.props.site as Record<string, Record<string, unknown>>)
            ?.integrations?.recaptcha_enabled === true,
);
</script>

<template>
    <p
        v-if="enabled"
        class="text-[11px] leading-4"
        :class="dark ? 'text-site-soft-gray' : 'text-site-muted'"
    >
        This site is protected by reCAPTCHA and the Google
        <a
            href="https://policies.google.com/privacy"
            target="_blank"
            rel="noopener noreferrer"
            class="underline"
            >Privacy Policy</a
        >
        and
        <a
            href="https://policies.google.com/terms"
            target="_blank"
            rel="noopener noreferrer"
            class="underline"
            >Terms of Service</a
        >
        apply.
    </p>
</template>
