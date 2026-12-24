<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ConsultationModal from '@/components/website/ConsultationModal.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import type { Seo } from '@/types/website';

defineProps<{
    open: boolean;
    duration: number;
    seo: Seo;
}>();
</script>

<template>
    <SeoHead :seo="seo" />

    <section class="bg-site-ink py-12 text-white sm:py-16">
        <div class="site-container">
            <nav class="text-[13px] text-white/75" aria-label="Breadcrumb">
                <Link href="/" class="hover:text-white">Home</Link>
                <span class="mx-2" aria-hidden="true">/</span>
                <span class="text-white">Book a video consultation</span>
            </nav>
            <p
                class="mt-5 text-[11px] font-semibold tracking-[1.2px] text-site-coral uppercase"
            >
                Video consultation · {{ duration }} minutes
            </p>
            <h1
                class="mt-2 max-w-[720px] text-[32px] leading-[1.1] font-bold tracking-[-0.03em] sm:text-[46px]"
            >
                Book a video consultation
            </h1>
            <p
                class="mt-3 max-w-[600px] text-[15px] leading-[1.6] text-white/85 sm:text-[17px]"
            >
                Talk to an RTL Immigration adviser face to face, online. Verify
                your email, choose a convenient slot, and get personalised study
                abroad and visa guidance.
            </p>
        </div>
    </section>

    <section class="bg-site-surface py-10 sm:py-14">
        <div class="site-container">
            <ConsultationModal v-if="open" inline />

            <div
                v-else
                class="mx-auto max-w-[560px] rounded-[20px] border border-site-line bg-white p-8 text-center shadow-sm"
            >
                <h2 class="text-[22px] font-bold text-site-ink">
                    Video consultations are currently closed
                </h2>
                <p class="mt-2 text-sm text-site-muted">
                    Please leave your details on our contact page and an adviser
                    will reach out to you directly.
                </p>
                <div class="mt-6">
                    <SiteButton href="/contact">Go to contact page</SiteButton>
                </div>
            </div>
        </div>
    </section>
</template>
