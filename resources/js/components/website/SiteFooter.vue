<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ArrowLink from '@/components/website/ArrowLink.vue';
import NewsletterForm from '@/components/website/NewsletterForm.vue';
import SocialIcons from '@/components/website/SocialIcons.vue';
import SiteLink from '@/components/website/SiteLink.vue';
import SiteLogo from '@/components/website/SiteLogo.vue';
import { useSite } from '@/composables/useSite';

/**
 * Website footer: the phone, email and address as cards, then the wordmark
 * and link columns over a navy background. Text
 * from Site settings → General and Footer; links from Website CMS → Menus.
 */
const { text, flag, menu, media } = useSite();

const copyright = computed(() =>
    text('general', 'copyright').replace(
        '{year}',
        String(new Date().getFullYear()),
    ),
);
const contacts = computed(() => {
    const phone = text('general', 'phone');
    const email = text('general', 'contact_email');

    return [
        {
            icon: 'call',
            label: 'Call us',
            value: phone,
            href: `tel:${phone.replace(/\s/g, '')}`,
        },
        {
            icon: 'mail',
            label: 'Email us',
            value: email,
            href: `mailto:${email}`,
        },
        {
            icon: 'location_on',
            label: 'Visit us',
            value: text('general', 'address'),
            href: '',
        },
    ].filter((c) => c.value);
});
const columns = computed(() => [
    { title: 'Explore RTL', items: menu('footer') },
    { title: 'Our services', items: menu('footer_services') },
]);
</script>

<template>
    <footer class="relative isolate overflow-hidden bg-site-navy text-white">
        <!-- Red edge and soft glows behind everything. -->
        <div
            class="h-1 bg-gradient-to-r from-site-red-dark via-site-red to-site-red-dark"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute inset-0 -z-10"
            aria-hidden="true"
        >
            <div
                class="absolute -top-32 -left-32 size-[420px] rounded-full bg-site-red/20 blur-[110px]"
            />
            <div
                class="absolute -right-40 bottom-0 size-[480px] rounded-full bg-site-red/15 blur-[130px]"
            />
        </div>

        <div class="mx-auto max-w-360 px-4 sm:px-6 lg:px-24">
            <!-- How to reach us -->
            <ul
                v-if="contacts.length"
                class="mt-10 grid gap-3 sm:gap-4 md:grid-cols-3 lg:mt-14"
            >
                <li v-for="c in contacts" :key="c.label">
                    <component
                        :is="c.href ? 'a' : 'div'"
                        :href="c.href || undefined"
                        class="group flex h-full items-center gap-4 rounded-[18px] border border-white/10 bg-white/5 px-5 py-4 transition-colors hover:border-site-red hover:bg-white/10"
                    >
                        <span
                            class="grid size-12 shrink-0 place-items-center rounded-full bg-site-red text-white transition-transform group-hover:scale-110"
                        >
                            <AppIcon :name="c.icon" :size="22" />
                        </span>
                        <span class="min-w-0">
                            <span
                                class="block text-[11px] font-semibold tracking-[1.2px] text-site-soft-gray uppercase"
                                >{{ c.label }}</span
                            >
                            <span
                                translate="no"
                                class="notranslate mt-1 block text-[15px] font-semibold break-words sm:text-[16px]"
                                >{{ c.value }}</span
                            >
                        </span>
                    </component>
                </li>
            </ul>

            <div
                class="grid grid-cols-2 gap-x-6 gap-y-10 pt-12 pb-10 lg:grid-cols-[1.6fr_1fr_1fr] lg:pt-14"
            >
                <div class="col-span-2 lg:col-span-1 lg:pr-16">
                    <SiteLogo dark sized img-class="max-w-full" />
                    <p
                        v-if="text('footer', 'description')"
                        class="mt-5 max-w-100 text-[15px] leading-7 whitespace-pre-line text-site-soft-gray"
                    >
                        {{ text('footer', 'description') }}
                    </p>
                    <SocialIcons />
                    <ArrowLink
                        href="/contact"
                        tone="white"
                        class="mt-5 text-[15px]"
                        >Contact us</ArrowLink
                    >
                </div>

                <div v-for="col in columns" :key="col.title">
                    <template v-if="col.items.length">
                        <p
                            class="text-[15px] font-bold tracking-[0.8px] uppercase"
                        >
                            {{ col.title }}
                        </p>
                        <span
                            class="mt-3 block h-[3px] w-10 rounded-full bg-site-red"
                            aria-hidden="true"
                        />
                        <ul
                            class="mt-5 flex flex-col gap-3 text-[14px] sm:text-[16px]"
                        >
                            <li v-for="item in col.items" :key="item.label">
                                <SiteLink
                                    :href="item.href"
                                    :new-tab="item.new_tab"
                                    class="group inline-flex items-center gap-1.5 text-site-soft-gray transition-colors hover:text-white"
                                >
                                    <AppIcon
                                        name="chevron_right"
                                        :size="16"
                                        class="shrink-0 text-site-red transition-transform group-hover:translate-x-1"
                                    />
                                    {{ item.label }}
                                </SiteLink>
                            </li>
                        </ul>
                    </template>
                </div>
            </div>

            <div
                v-if="flag('footer', 'show_newsletter')"
                class="border-t border-white/10 py-8"
            >
                <NewsletterForm dark source="footer" />
            </div>

            <!-- The extra space keeps the floating buttons off these links. -->
            <div
                class="flex flex-col gap-4 border-t border-white/10 py-6 text-[14px] leading-[1.5] text-site-soft-gray max-sm:pr-16 sm:pb-24 sm:max-lg:pr-20 lg:flex-row lg:items-center lg:justify-between"
            >
                <p>{{ copyright }}</p>
                <div
                    v-if="media?.payment_logos?.length"
                    class="flex flex-wrap items-center gap-3"
                >
                    <img
                        v-for="logo in media.payment_logos"
                        :key="logo.url"
                        :src="logo.url"
                        :alt="logo.alt"
                        class="h-6 w-auto rounded bg-white px-1"
                        loading="lazy"
                    />
                </div>
                <ul class="flex flex-wrap gap-x-5 gap-y-2 sm:gap-x-7.5">
                    <li v-for="item in menu('footer_legal')" :key="item.label">
                        <SiteLink
                            :href="item.href"
                            :new-tab="item.new_tab"
                            class="hover:text-white"
                            >{{ item.label }}</SiteLink
                        >
                    </li>
                </ul>
            </div>
        </div>
    </footer>
</template>
