<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ArrowLink from '@/components/website/ArrowLink.vue';
import NewsletterForm from '@/components/website/NewsletterForm.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SocialIcons from '@/components/website/SocialIcons.vue';
import SiteLink from '@/components/website/SiteLink.vue';
import SiteLogo from '@/components/website/SiteLogo.vue';
import { useSite } from '@/composables/useSite';

/**
 * Figma "Footer" (node 12:219): red consultation band, wordmark and
 * description, Explore / Our services / Let's talk columns, copyright and
 * legal links. Text from Site settings → General and Footer; links from
 * Website CMS → Menus.
 */
const { text, flag, link, menu, media, whatsappUrl } = useSite();

const ctaButton = computed(() => link('footer', 'cta_button'));
const copyright = computed(() =>
    text('general', 'copyright').replace(
        '{year}',
        String(new Date().getFullYear()),
    ),
);
const columns = computed(() => [
    { title: 'Explore RTL', items: menu('footer') },
    { title: 'Our services', items: menu('footer_services') },
]);
</script>

<template>
    <footer class="bg-site-navy text-white">
        <!-- Consultation invitation -->
        <div v-if="text('footer', 'cta_title')" class="bg-site-red">
            <div
                class="mx-auto flex max-w-360 flex-col gap-6 px-4 py-9 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-24 lg:py-8.75"
            >
                <div>
                    <p
                        class="text-[24px] leading-[1.24] font-semibold sm:text-[30px] sm:leading-[37.2px]"
                    >
                        {{ text('footer', 'cta_title') }}
                    </p>
                    <p
                        v-if="text('footer', 'cta_text')"
                        class="mt-3 text-[15px] leading-5.25"
                    >
                        {{ text('footer', 'cta_text') }}
                    </p>
                </div>
                <SiteButton
                    v-if="ctaButton"
                    :href="ctaButton.url"
                    variant="light"
                    class="w-full shrink-0 rounded-site-btn sm:w-63.5"
                    >{{ ctaButton.label }}</SiteButton
                >
            </div>
        </div>

        <div class="mx-auto max-w-360 px-4 sm:px-6 lg:px-24">
            <div
                class="grid gap-10 pt-12 pb-10 md:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.3fr] lg:gap-0 lg:pt-9.25 lg:pb-10.5 xl:grid-cols-[412px_246px_264px_1fr]"
            >
                <div class="lg:pr-6 xl:pr-14">
                    <SiteLogo dark />
                    <p
                        v-if="text('footer', 'description')"
                        class="mt-4.5 max-w-88.75 text-[13px] leading-[21.45px] whitespace-pre-line text-site-soft-gray"
                    >
                        {{ text('footer', 'description') }}
                    </p>
                    <SocialIcons />
                </div>

                <div v-for="col in columns" :key="col.title" class="lg:pt-2">
                    <template v-if="col.items.length">
                        <p
                            class="text-[16px] leading-[1.4] font-semibold uppercase"
                        >
                            {{ col.title }}
                        </p>
                        <ul
                            class="mt-5.25 flex flex-col gap-[10.8px] text-[14px] leading-[1.5] sm:text-[16px]"
                        >
                            <li v-for="item in col.items" :key="item.label">
                                <SiteLink
                                    :href="item.href"
                                    :new-tab="item.new_tab"
                                    class="text-site-soft-gray hover:text-white"
                                    >{{ item.label }}</SiteLink
                                >
                            </li>
                        </ul>
                    </template>
                </div>

                <div class="lg:pt-2">
                    <p
                        class="text-[16px] leading-[1.4] font-semibold uppercase"
                    >
                        Let’s talk
                    </p>
                    <ul
                        class="mt-5.25 flex flex-col gap-3 text-[14px] leading-[1.5] text-site-soft-gray sm:text-[16px]"
                    >
                        <li
                            v-if="text('general', 'phone')"
                            class="flex items-center gap-2"
                        >
                            <AppIcon
                                name="call"
                                :size="15"
                                class="shrink-0 text-site-red"
                            />
                            <a
                                :href="`tel:${text('general', 'phone').replace(/\s/g, '')}`"
                                translate="no"
                                class="notranslate hover:text-white"
                                >{{ text('general', 'phone') }}</a
                            >
                        </li>
                        <li
                            v-if="text('general', 'contact_email')"
                            class="flex items-center gap-2"
                        >
                            <AppIcon
                                name="mail"
                                :size="15"
                                class="shrink-0 text-site-red"
                            />
                            <a
                                :href="`mailto:${text('general', 'contact_email')}`"
                                translate="no"
                                class="notranslate break-all hover:text-white"
                                >{{ text('general', 'contact_email') }}</a
                            >
                        </li>
                        <li
                            v-if="text('general', 'address')"
                            class="flex items-start gap-2"
                        >
                            <AppIcon
                                name="location_on"
                                :size="15"
                                class="mt-0.5 shrink-0 text-site-red"
                            />
                            <span>{{ text('general', 'address') }}</span>
                        </li>
                        <li
                            class="flex flex-wrap gap-x-5.5 gap-y-2 pt-1 font-normal"
                        >
                            <ArrowLink
                                v-if="whatsappUrl"
                                :href="whatsappUrl"
                                tone="white"
                                weight="normal"
                                class="text-[14px]! sm:text-[16px]!"
                                >WhatsApp</ArrowLink
                            >
                            <ArrowLink
                                href="/contact"
                                tone="white"
                                weight="normal"
                                class="text-[14px]! sm:text-[16px]!"
                                >Contact us</ArrowLink
                            >
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Highlight banner: logo, photo and a line about RTL. -->
            <div
                v-if="flag('footer', 'show_banner', true)"
                class="mx-auto mb-10 grid max-w-[960px] overflow-hidden rounded-[20px] border-t-4 border-site-red bg-white text-site-ink shadow-[0_18px_44px_rgba(0,0,0,0.3)] md:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]"
            >
                <img
                    :src="
                        media?.footer_banner?.url ??
                        '/images/site/about-team.jpg'
                    "
                    :alt="media?.footer_banner?.alt ?? ''"
                    loading="lazy"
                    class="h-44 w-full object-cover object-right md:h-full md:min-h-60"
                />
                <div
                    class="flex flex-col items-center justify-center px-6 py-7 text-center sm:px-10"
                >
                    <SiteLogo />
                    <p
                        v-if="text('footer', 'banner_title')"
                        class="mt-4 text-[20px] leading-snug font-bold sm:text-[24px]"
                    >
                        {{ text('footer', 'banner_title') }}
                    </p>
                    <p
                        v-if="text('footer', 'banner_text')"
                        class="mt-2 max-w-[420px] text-[14px] leading-6 text-site-muted"
                    >
                        {{ text('footer', 'banner_text') }}
                    </p>
                </div>
            </div>

            <div
                v-if="flag('footer', 'show_newsletter')"
                class="border-t border-[#3c3e43] py-8"
            >
                <NewsletterForm dark source="footer" />
            </div>

            <!-- The extra space below keeps the floating buttons off these links. -->
            <div
                class="flex flex-col gap-4 border-t border-[#3c3e43] py-6 text-[14px] leading-[1.5] text-site-soft-gray sm:pb-24 sm:text-[16px] lg:flex-row lg:items-center lg:justify-between lg:pt-6.75"
            >
                <p class="text-[14px] sm:text-[16px]">{{ copyright }}</p>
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
                <ul class="flex flex-wrap gap-x-7.5 gap-y-2">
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
