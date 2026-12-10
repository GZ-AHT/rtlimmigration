<script setup lang="ts">
import { APPLY_LINK } from '@/composables/useApplyPopup';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteLink from '@/components/website/SiteLink.vue';
import SocialIcons from '@/components/website/SocialIcons.vue';
import SiteLogo from '@/components/website/SiteLogo.vue';
import { isCurrent, useSite } from '@/composables/useSite';
import type { MenuLink } from '@/types/website';

/**
 * Figma "Header" (node 12:5): dark contact strip, wordmark, main
 * navigation and the "Apply now" button. On desktop the navigation is a
 * pill bar in the theme colour, with fly-out submenus. Links come from Website CMS → Menus; the strip, the
 * login link, the button and stickiness from Site settings → Header.
 */
const page = usePage();
const { text, flag, link, menu, whatsappUrl } = useSite();

const items = computed(() => menu('main'));
const mobileItems = computed(() =>
    menu('mobile').length ? menu('mobile') : items.value,
);
const cta = computed(() => link('header', 'cta'));
// The button opens the application popup unless an admin turns that off.
const ctaHref = computed(() =>
    flag('header', 'apply_popup', true) ? APPLY_LINK : (cta.value?.url ?? ''),
);
const user = computed(() => page.props.auth?.user ?? null);

const open = ref(false);
const openDropdown = ref<string | null>(null);
const openMobileSubmenu = ref<Record<string, boolean>>({});

function toggleMobileSubmenu(label: string): void {
    openMobileSubmenu.value[label] = !openMobileSubmenu.value[label];
}

const active = (item: MenuLink): boolean =>
    isCurrent(item.href, page.url) ||
    item.children.some((child) => isCurrent(child.href, page.url));

/**
 * Desktop menu item: a solid pill when current. On hover, submenu items fill
 * themselves; items in the bar leave that to the gliding highlight (`fill`).
 */
const navItem = (current: boolean, fill = true): string =>
    [
        'flex h-10 cursor-pointer items-center gap-1 px-3 text-[16px] leading-[19.2px] whitespace-nowrap',
        'transition-[background-color,color,border-radius,transform] duration-300 ease-out active:scale-95',
        'outline-none focus-visible:ring-2 focus-visible:ring-site-red/50 motion-reduce:transition-none',
        current
            ? 'rounded-full bg-site-red font-semibold text-white'
            : [
                  'rounded-full font-medium text-site-ink hover:text-site-red',
                  fill && 'hover:bg-site-red/10',
              ].join(' '),
    ].join(' ');

// One highlight that glides along the bar to the item under the pointer.
const glide = ref({ x: 0, width: 0, visible: false, sliding: false });

function moveGlide(event: PointerEvent): void {
    if (event.pointerType !== 'mouse') {
        return;
    }

    const item = event.currentTarget as HTMLElement;

    glide.value = {
        x: item.offsetLeft,
        width: item.offsetWidth,
        visible: true,
        // Entering the bar fades in on the spot; only later moves slide.
        sliding: glide.value.visible,
    };
}

function hideGlide(): void {
    glide.value = { ...glide.value, visible: false };
}

// Submenus open on mouse-over; the short delay forgives a pointer that slips off.
let closeTimer = 0;

function hoverOpen(label: string, event: PointerEvent): void {
    if (event.pointerType !== 'mouse') {
        return;
    }

    window.clearTimeout(closeTimer);
    openDropdown.value = label;
}

function hoverClose(event: PointerEvent): void {
    if (event.pointerType !== 'mouse') {
        return;
    }

    window.clearTimeout(closeTimer);
    closeTimer = window.setTimeout(() => (openDropdown.value = null), 180);
}

/** Touch and keyboard toggle; a mouse click never shuts what hovering opened. */
function toggleDropdown(label: string, event: MouseEvent): void {
    const mouse =
        event.detail > 0 && window.matchMedia('(hover: hover)').matches;

    openDropdown.value = !mouse && openDropdown.value === label ? null : label;
}

function leaveDropdown(event: FocusEvent): void {
    const item = event.currentTarget as HTMLElement;

    if (!item.contains(event.relatedTarget as Node | null)) {
        openDropdown.value = null;
    }
}

function closeAll(): void {
    open.value = false;
    openDropdown.value = null;
}

function getMenuIcon(label: string): string {
    const l = label.toLowerCase();
    if (l.includes('home')) return 'home';
    if (l.includes('visa') || l.includes('immigration'))
        return 'flight_takeoff';
    if (
        l.includes('study') ||
        l.includes('universit') ||
        l.includes('course') ||
        l.includes('education')
    )
        return 'school';
    if (l.includes('skill')) return 'work';
    if (l.includes('about')) return 'info';
    if (l.includes('review') || l.includes('testimonial')) return 'star';
    if (l.includes('contact')) return 'support_agent';
    if (
        l.includes('blog') ||
        l.includes('news') ||
        l.includes('journal') ||
        l.includes('insight')
    )
        return 'article';
    if (l.includes('partner')) return 'handshake';
    if (l.includes('service')) return 'apps';
    if (l.includes('faq')) return 'help_outline';
    return 'arrow_forward';
}

// Close the menus when the visitor moves to another page.
watch(() => page.url, closeAll);

function onKey(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        closeAll();
    }
}

/**
 * Phones only (under 640px): a fixed glass header. Admins pick one of two
 * designs: fold into a floating button while scrolling down (and return when
 * scrolling up), or stay at the top all the time.
 * 'top' = original layout, 'shown' = nav bar only (strip tucked away),
 * 'hidden' = scrolling down. Only transforms and opacity change, and a spacer
 * keeps the page from jumping.
 */
const smart = computed(() => flag('header', 'sticky', true));
const hasStrip = computed(() => flag('header', 'top_bar', true));
const scrollMode = ref<'top' | 'shown' | 'hidden'>('top');
const floating = computed(
    () => smart.value && text('header', 'mobile_scroll') !== 'sticky',
);
const collapsed = computed(
    () => floating.value && scrollMode.value === 'hidden',
);
// Tablet and desktop: the main bar is roomy at the top of the page and
// tightens once you scroll (with a gap, so the page never jumps).
const shrunk = ref(false);
let lastY = 0;
let frame = 0;
let phone: MediaQueryList | null = null;

function updateScroll(): void {
    frame = 0;

    // Two thresholds, so it never flickers around a single scroll position.
    if (window.scrollY > 60) {
        shrunk.value = true;
    } else if (window.scrollY < 10) {
        shrunk.value = false;
    }

    if (!phone?.matches || open.value) {
        lastY = window.scrollY;

        return;
    }

    const y = Math.max(0, window.scrollY);
    const delta = y - lastY;

    if (y <= 8) {
        scrollMode.value = 'top';
    } else if (delta > 4) {
        scrollMode.value = 'hidden';
    } else if (delta < -4) {
        scrollMode.value = 'shown';
    }

    if (Math.abs(delta) > 4 || y <= 8) {
        lastY = y;
    }
}

function onScroll(): void {
    if (!frame) {
        frame = window.requestAnimationFrame(updateScroll);
    }
}

onMounted(() => {
    phone = window.matchMedia('(max-width: 639px)');
    lastY = window.scrollY;
    scrollMode.value = lastY > 8 ? 'hidden' : 'top';
    shrunk.value = lastY > 60;
    window.addEventListener('scroll', onScroll, { passive: true });
});

watch(open, (value) => {
    document.body.style.overflow = value ? 'hidden' : '';
    if (value) {
        document.addEventListener('keydown', onKey);
    } else {
        document.removeEventListener('keydown', onKey);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.cancelAnimationFrame(frame);
    window.clearTimeout(closeTimer);
    document.body.style.overflow = '';
    document.removeEventListener('keydown', onKey);
});
</script>

<template>
    <!-- Keeps the page from jumping: the phone header is fixed, so this holds its place. -->
    <div
        v-if="smart"
        class="sm:hidden"
        :class="hasStrip ? 'h-22' : 'h-14'"
        aria-hidden="true"
    />
    <header
        class="z-40 bg-white"
        :class="[
            smart ? 'sticky top-0' : 'relative',
            // Desktop: the contact strip (38px) scrolls away; the main bar stays.
            smart && hasStrip && 'sm:-top-9.5',
            // The bar loses 14px (tablet) / 32px (desktop) when shrunk; the same
            // margin keeps the page below exactly where it was.
            shrunk && 'sm:mb-3.5 lg:mb-8',
            'motion-reduce:transition-none sm:transition-[margin] sm:duration-300',
            smart &&
                'max-sm:fixed max-sm:inset-x-0 max-sm:top-0 max-sm:bg-white/80 max-sm:shadow-[0_8px_24px_rgba(15,23,42,0.1)] max-sm:ring-1 max-sm:ring-white/60 max-sm:backdrop-blur-[20px] max-sm:backdrop-saturate-150 max-sm:transition-[transform,opacity] max-sm:duration-300 max-sm:ease-[cubic-bezier(0.16,1,0.3,1)] max-sm:ring-inset motion-reduce:max-sm:transition-none',
            smart &&
                scrollMode !== 'top' &&
                !collapsed &&
                hasStrip &&
                'max-sm:-translate-y-8',
            collapsed &&
                'max-sm:pointer-events-none max-sm:-translate-y-[120%] max-sm:opacity-0',
        ]"
        :inert="collapsed ? true : undefined"
        @keydown.esc="openDropdown = null"
    >
        <a
            href="#main"
            class="sr-only z-50 rounded bg-white px-4 py-2 font-semibold focus:not-sr-only focus:absolute focus:top-2 focus:left-2"
            >Skip to content</a
        >

        <!-- Contact and account strip -->
        <div
            v-if="flag('header', 'top_bar', true)"
            class="bg-[#d80027] text-xs leading-[15.6px]"
        >
            <div
                class="mx-auto flex h-9.5 max-w-360 items-center gap-3 px-4 max-sm:h-8 max-sm:px-3 sm:px-6 lg:px-24"
            >
                <a
                    v-if="text('general', 'contact_email')"
                    :href="`mailto:${text('general', 'contact_email')}`"
                    translate="no"
                    class="notranslate flex items-center gap-1.5 truncate font-medium text-white transition-colors duration-300 hover:text-white/75 sm:w-65.5"
                >
                    <AppIcon
                        name="mail"
                        :size="14"
                        class="shrink-0 text-white"
                    />
                    <span class="truncate">{{
                        text('general', 'contact_email')
                    }}</span>
                </a>
                <a
                    v-if="text('general', 'phone')"
                    :href="`tel:${text('general', 'phone').replace(/\s/g, '')}`"
                    translate="no"
                    class="notranslate hidden items-center gap-1.5 font-medium whitespace-nowrap text-white transition-colors duration-300 hover:text-white/75 sm:inline-flex"
                >
                    <AppIcon
                        name="call"
                        :size="14"
                        class="shrink-0 text-white"
                    />
                    <span>{{ text('general', 'phone') }}</span>
                </a>
                <component
                    :is="text('header', 'map_url') ? 'a' : 'span'"
                    v-if="text('general', 'address')"
                    :href="text('header', 'map_url') || undefined"
                    :target="text('header', 'map_url') ? '_blank' : undefined"
                    :rel="
                        text('header', 'map_url')
                            ? 'noopener noreferrer'
                            : undefined
                    "
                    class="ml-auto hidden items-center gap-1.5 truncate text-white transition-colors duration-300 lg:inline-flex lg:w-55 [a&]:hover:text-white/75"
                >
                    <AppIcon
                        name="location_on"
                        :size="14"
                        class="shrink-0 text-white"
                    />
                    <span class="truncate">{{
                        text('general', 'address')
                            .split(',')
                            .slice(-2)
                            .join(',')
                            .trim()
                    }}</span>
                </component>
                <SocialIcons header class="hidden max-lg:ml-auto md:flex" />
                <template v-if="flag('header', 'show_login', true)">
                    <Link
                        v-if="user"
                        href="/dashboard"
                        class="ml-auto inline-flex items-center gap-1.5 font-medium whitespace-pre text-white transition-colors duration-300 hover:text-white/75 lg:ml-0 md:[[data-social]+&]:ml-3"
                    >
                        <AppIcon
                            name="account_circle"
                            :size="15"
                            class="shrink-0 text-white"
                        />
                        <span>My account</span>
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="ml-auto inline-flex items-center gap-1.5 font-medium whitespace-pre text-white transition-colors duration-300 hover:text-white/75 lg:ml-0 md:[[data-social]+&]:ml-3"
                    >
                        <AppIcon
                            name="login"
                            :size="15"
                            class="shrink-0 text-white"
                        />
                        <span>Login</span>
                    </Link>
                </template>
            </div>
        </div>

        <!-- Brand, navigation, call to action -->
        <div class="border-b border-site-line/70 max-sm:border-b-0">
            <div
                class="mx-auto flex max-w-360 items-center gap-6 px-4 motion-reduce:transition-none max-sm:grid max-sm:h-14 max-sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] max-sm:gap-1 max-sm:px-3 sm:px-6 sm:transition-[height] sm:duration-300 lg:px-24"
                :class="shrunk ? 'h-15.5' : 'h-19 lg:h-23.5'"
            >
                <!-- Figma: the logo block spans 96–367px, the nav starts at 438px (47px + the 24px gap). -->
                <SiteLogo
                    sized
                    class="max-sm:order-2 max-sm:justify-self-center xl:min-w-67.75"
                    :img-class="
                        shrunk
                            ? 'max-h-14 max-w-67.5 max-sm:max-h-11 max-sm:max-w-32'
                            : 'max-h-18 max-w-67.5 max-sm:max-h-11 max-sm:max-w-32 lg:max-h-22.5'
                    "
                />

                <nav
                    class="ml-auto hidden h-full xl:ml-0 xl:flex 2xl:ml-11.75"
                    aria-label="Main"
                >
                    <ul
                        class="relative flex items-center gap-0.5 self-center rounded-full border border-site-red/15 bg-site-red/5 p-1"
                        @pointerleave="hideGlide"
                    >
                        <li
                            class="pointer-events-none absolute top-1 left-0 h-10 rounded-full bg-site-red/10 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none"
                            :class="[
                                glide.sliding
                                    ? 'transition-[transform,width,opacity] duration-400'
                                    : 'transition-opacity duration-300',
                                glide.visible ? 'opacity-100' : 'opacity-0',
                            ]"
                            :style="{
                                width: `${glide.width}px`,
                                transform: `translateX(${glide.x}px)`,
                            }"
                            role="presentation"
                            aria-hidden="true"
                        />
                        <li
                            v-for="item in items"
                            :key="item.label"
                            class="relative"
                            @pointerenter="moveGlide"
                        >
                            <div
                                v-if="item.children.length"
                                @pointerenter="hoverOpen(item.label, $event)"
                                @pointerleave="hoverClose"
                                @focusout="leaveDropdown"
                            >
                                <button
                                    type="button"
                                    :class="[
                                        navItem(active(item), false),
                                        !active(item) &&
                                            openDropdown === item.label &&
                                            'text-site-red',
                                    ]"
                                    :aria-expanded="openDropdown === item.label"
                                    @click="toggleDropdown(item.label, $event)"
                                >
                                    {{ item.label }}
                                    <AppIcon
                                        name="expand_more"
                                        :size="18"
                                        class="transition-transform duration-300 motion-reduce:transition-none"
                                        :class="
                                            openDropdown === item.label &&
                                            'rotate-180'
                                        "
                                    />
                                </button>
                                <Transition
                                    enter-active-class="transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none"
                                    enter-from-class="-translate-y-2 scale-95 opacity-0"
                                    leave-active-class="transition-[opacity,transform] duration-200 ease-in motion-reduce:transition-none"
                                    leave-to-class="-translate-y-1 scale-95 opacity-0"
                                >
                                    <!-- The top padding bridges the gap, so the pointer can reach the panel. -->
                                    <div
                                        v-show="openDropdown === item.label"
                                        class="absolute top-full left-0 z-50 origin-top-left pt-3"
                                    >
                                        <ul
                                            class="flex min-w-57.5 flex-col gap-0.5 rounded-3xl border border-site-red/15 bg-white p-1.5 shadow-[0_18px_40px_rgba(15,23,42,0.16)]"
                                        >
                                            <li
                                                v-for="(
                                                    child, index
                                                ) in item.children"
                                                :key="child.label"
                                                class="transition-[opacity,transform] duration-300 ease-out motion-reduce:transition-none"
                                                :class="
                                                    openDropdown !==
                                                        item.label &&
                                                    '-translate-x-2 opacity-0'
                                                "
                                                :style="{
                                                    transitionDelay:
                                                        openDropdown ===
                                                        item.label
                                                            ? `${index * 35}ms`
                                                            : '0ms',
                                                }"
                                            >
                                                <SiteLink
                                                    :href="child.href"
                                                    :new-tab="child.new_tab"
                                                    class="w-full text-left"
                                                    :class="
                                                        navItem(
                                                            isCurrent(
                                                                child.href,
                                                                page.url,
                                                            ),
                                                        )
                                                    "
                                                    @click="openDropdown = null"
                                                    >{{ child.label }}</SiteLink
                                                >
                                            </li>
                                        </ul>
                                    </div>
                                </Transition>
                            </div>
                            <SiteLink
                                v-else
                                :href="item.href"
                                :new-tab="item.new_tab"
                                :class="navItem(active(item), false)"
                                :aria-current="
                                    active(item) ? 'page' : undefined
                                "
                                >{{ item.label }}</SiteLink
                            >
                        </li>
                    </ul>
                </nav>

                <!-- Wrapped: the button sets its own display, so it can't be hidden directly. -->

                <!-- Framed like the menu bar: the same border and tint around a solid pill. -->
                <div
                    v-if="cta"
                    class="hidden rounded-full border border-site-red/15 bg-site-red/5 p-1 max-sm:order-3 max-sm:block max-sm:justify-self-end max-sm:border-0 max-sm:bg-transparent max-sm:p-0 xl:ml-auto xl:block"
                >
                    <SiteLink
                        :href="ctaHref"
                        data-fx="btn"
                        class="flex h-10 items-center justify-center rounded-full bg-site-red px-7 text-[16px] leading-[19.2px] font-semibold whitespace-nowrap text-white transition-[background-color,transform] duration-300 ease-out outline-none hover:bg-site-red-dark focus-visible:ring-2 focus-visible:ring-site-red/50 active:scale-95 motion-reduce:transition-none max-sm:h-9 max-sm:w-18 max-sm:border max-sm:border-site-red/30 max-sm:bg-white max-sm:px-0 max-sm:text-[13px] max-sm:text-site-red max-sm:active:bg-site-red/10"
                    >
                        <!-- Phones have room for the first word only: "Apply". -->
                        <span class="sm:hidden">{{
                            cta.label.split(' ')[0]
                        }}</span>
                        <span class="max-sm:hidden">{{
                            cta.label
                        }}</span></SiteLink
                    >
                </div>

                <!-- Menu button: framed like "Apply now", with uneven lines that fold into a cross. -->
                <button
                    type="button"
                    class="group ml-auto size-11 shrink-0 cursor-pointer rounded-full border border-site-red/15 bg-site-red/5 p-0.5 outline-none focus-visible:ring-2 focus-visible:ring-site-red/50 max-sm:order-1 max-sm:ml-0 max-sm:h-9 max-sm:w-18 max-sm:justify-self-start xl:hidden"
                    :aria-expanded="open"
                    aria-controls="site-mobile-menu"
                    :aria-label="open ? 'Close menu' : 'Open menu'"
                    @click="open = !open"
                >
                    <span
                        class="grid size-full place-items-center rounded-full bg-site-red text-white transition-[background-color,transform] duration-300 ease-out group-hover:bg-site-red-dark group-active:scale-90 motion-reduce:transition-none"
                        aria-hidden="true"
                    >
                        <span
                            class="flex h-3 w-4.5 flex-col items-start justify-between"
                        >
                            <span
                                class="h-0.5 w-full rounded-full bg-current transition-all duration-300 ease-[cubic-bezier(0.68,-0.4,0.27,1.4)] motion-reduce:transition-none"
                                :class="open && 'translate-y-[5px] rotate-45'"
                            />
                            <span
                                class="h-0.5 rounded-full bg-current transition-all duration-300 ease-out motion-reduce:transition-none"
                                :class="
                                    open
                                        ? 'w-3/5 translate-x-2 opacity-0'
                                        : 'w-3/5 group-hover:w-full'
                                "
                            />
                            <span
                                class="h-0.5 rounded-full bg-current transition-all duration-300 ease-[cubic-bezier(0.68,-0.4,0.27,1.4)] motion-reduce:transition-none"
                                :class="
                                    open
                                        ? 'w-full -translate-y-[5px] -rotate-45'
                                        : 'w-4/5 group-hover:w-full'
                                "
                            />
                        </span>
                    </span>
                </button>
            </div>
        </div>

        <!-- Modern Mobile Navigation Drawer -->
        <Teleport to="body">
            <div
                class="fixed inset-0 z-50 xl:hidden"
                :class="!open && 'pointer-events-none'"
            >
                <!-- Backdrop with smooth fade -->
                <Transition
                    enter-active-class="transition-opacity duration-300 ease-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-opacity duration-200 ease-in"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="open"
                        class="fixed inset-0 bg-site-ink/60 backdrop-blur-xs"
                        aria-hidden="true"
                        @click="closeAll"
                    />
                </Transition>

                <!-- Drawer panel: slides in from the left, and back out the same way. -->
                <Transition
                    enter-active-class="transition-transform duration-400 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none"
                    enter-from-class="-translate-x-full"
                    leave-active-class="transition-transform duration-300 ease-in motion-reduce:transition-none"
                    leave-to-class="-translate-x-full"
                >
                    <div
                        v-if="open"
                        id="site-mobile-menu"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Navigation Menu"
                        class="fixed inset-y-0 left-0 flex w-full max-w-[340px] flex-col bg-white shadow-2xl max-sm:w-[86%] sm:max-w-sm"
                    >
                        <!-- Top drawer header -->
                        <div
                            class="flex h-18 items-center justify-between border-b border-site-line/80 px-5 max-sm:h-14 max-sm:px-4"
                        >
                            <SiteLogo @click="closeAll" />
                            <button
                                v-focus="open"
                                type="button"
                                class="grid size-10 place-items-center rounded-xl border border-site-line text-site-ink transition-colors hover:border-site-red hover:text-site-red active:scale-95"
                                aria-label="Close menu"
                                @click="closeAll"
                            >
                                <AppIcon name="close" :size="22" />
                            </button>
                        </div>

                        <!-- Navigation items with icons and accordions -->
                        <nav
                            class="no-scrollbar flex-1 overflow-y-auto px-4 py-4 max-sm:px-3 max-sm:py-3"
                            aria-label="Mobile Navigation"
                        >
                            <ul class="flex flex-col gap-0.5">
                                <li
                                    v-for="item in mobileItems"
                                    :key="item.label"
                                    class="rounded-xl transition-colors"
                                >
                                    <!-- Accordion item if has children -->
                                    <template v-if="item.children.length">
                                        <div class="flex flex-col">
                                            <button
                                                type="button"
                                                class="flex min-h-12 w-full items-center justify-between rounded-xl px-3.5 py-2 text-left text-[15px] font-semibold transition-colors"
                                                :class="
                                                    active(item)
                                                        ? 'bg-site-red/5 text-site-red'
                                                        : 'text-site-ink hover:bg-site-surface'
                                                "
                                                :aria-expanded="
                                                    openMobileSubmenu[
                                                        item.label
                                                    ] ?? active(item)
                                                "
                                                @click="
                                                    toggleMobileSubmenu(
                                                        item.label,
                                                    )
                                                "
                                            >
                                                <span
                                                    class="flex items-center gap-3"
                                                >
                                                    <span
                                                        class="grid size-8 shrink-0 place-items-center rounded-lg"
                                                        :class="
                                                            active(item)
                                                                ? 'bg-site-red/10 text-site-red'
                                                                : 'bg-site-surface text-site-muted'
                                                        "
                                                    >
                                                        <AppIcon
                                                            :name="
                                                                getMenuIcon(
                                                                    item.label,
                                                                )
                                                            "
                                                            :size="18"
                                                        />
                                                    </span>
                                                    <span>{{
                                                        item.label
                                                    }}</span>
                                                </span>
                                                <AppIcon
                                                    name="expand_more"
                                                    :size="20"
                                                    class="shrink-0 text-site-muted transition-transform duration-200"
                                                    :class="
                                                        (openMobileSubmenu[
                                                            item.label
                                                        ] ??
                                                            active(item)) &&
                                                        'rotate-180 text-site-red'
                                                    "
                                                />
                                            </button>

                                            <!-- Collapsible Submenu list -->
                                            <ul
                                                v-show="
                                                    openMobileSubmenu[
                                                        item.label
                                                    ] ?? active(item)
                                                "
                                                class="mt-0.5 mb-1 ml-7.5 flex flex-col border-l-2 border-site-warm-line/80 pl-2"
                                            >
                                                <li
                                                    v-for="child in item.children"
                                                    :key="child.label"
                                                >
                                                    <SiteLink
                                                        :href="child.href"
                                                        :new-tab="child.new_tab"
                                                        class="flex min-h-9.5 items-center gap-2.5 rounded-lg px-3 py-1.5 text-[14px] transition-colors"
                                                        :class="
                                                            isCurrent(
                                                                child.href,
                                                                page.url,
                                                            )
                                                                ? 'bg-site-red/10 font-semibold text-site-red'
                                                                : 'font-medium text-site-ink hover:bg-site-surface'
                                                        "
                                                        @click="closeAll"
                                                    >
                                                        <span
                                                            class="size-1.5 shrink-0 rounded-full"
                                                            :class="
                                                                isCurrent(
                                                                    child.href,
                                                                    page.url,
                                                                )
                                                                    ? 'bg-site-red'
                                                                    : 'bg-site-muted/50'
                                                            "
                                                        />
                                                        <span>{{
                                                            child.label
                                                        }}</span>
                                                    </SiteLink>
                                                </li>
                                            </ul>
                                        </div>
                                    </template>

                                    <!-- Single navigation link -->
                                    <template v-else>
                                        <SiteLink
                                            :href="item.href"
                                            :new-tab="item.new_tab"
                                            class="flex min-h-12 items-center justify-between rounded-xl px-3.5 py-2 text-[15px] font-semibold transition-colors"
                                            :class="
                                                active(item)
                                                    ? 'bg-site-red/5 text-site-red'
                                                    : 'text-site-ink hover:bg-site-surface'
                                            "
                                            @click="closeAll"
                                        >
                                            <span
                                                class="flex items-center gap-3"
                                            >
                                                <span
                                                    class="grid size-8 shrink-0 place-items-center rounded-lg"
                                                    :class="
                                                        active(item)
                                                            ? 'bg-site-red/10 text-site-red'
                                                            : 'bg-site-surface text-site-muted'
                                                    "
                                                >
                                                    <AppIcon
                                                        :name="
                                                            getMenuIcon(
                                                                item.label,
                                                            )
                                                        "
                                                        :size="18"
                                                    />
                                                </span>
                                                <span>{{ item.label }}</span>
                                            </span>
                                        </SiteLink>
                                    </template>
                                </li>
                            </ul>
                        </nav>

                        <!-- Drawer footer: the two actions side by side, then the contacts. -->
                        <div
                            class="border-t border-site-line/80 bg-site-surface/50 p-3"
                        >
                            <div class="flex gap-2">
                                <SiteButton
                                    v-if="cta"
                                    :href="ctaHref"
                                    arrow=""
                                    class="flex-1"
                                    @click="closeAll"
                                >
                                    {{ cta.label }}
                                </SiteButton>

                                <Link
                                    v-if="flag('header', 'show_login', true)"
                                    :href="user ? '/dashboard' : '/login'"
                                    class="flex h-12.5 flex-1 items-center justify-center gap-2 rounded-site-btn border border-site-line bg-white text-sm font-semibold whitespace-nowrap text-site-ink transition-colors hover:border-site-red hover:text-site-red"
                                    @click="closeAll"
                                >
                                    <AppIcon
                                        :name="
                                            user ? 'account_circle' : 'login'
                                        "
                                        :size="18"
                                        class="text-site-red"
                                    />
                                    <span>{{
                                        user ? 'My account' : 'Sign in'
                                    }}</span>
                                </Link>
                            </div>

                            <div class="mt-2 flex gap-2">
                                <a
                                    v-if="text('general', 'phone')"
                                    :href="`tel:${text('general', 'phone').replace(/\s/g, '')}`"
                                    class="flex h-17 flex-1 flex-col items-center justify-center gap-1 rounded-xl border border-site-line bg-white text-[13px] font-semibold text-site-ink transition-[border-color,transform] hover:border-site-red active:scale-95"
                                >
                                    <AppIcon
                                        name="call"
                                        :size="26"
                                        class="text-site-red"
                                    />
                                    <span>Call</span>
                                </a>
                                <a
                                    v-if="whatsappUrl"
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex h-17 flex-1 flex-col items-center justify-center gap-1 rounded-xl border border-site-line bg-white text-[13px] font-semibold text-site-ink transition-[border-color,transform] hover:border-[#25d366] active:scale-95"
                                >
                                    <span
                                        class="grid size-6.5 place-items-center rounded-full bg-[#25d366]"
                                    >
                                        <img
                                            src="/images/site/whatsapp.svg"
                                            alt=""
                                            width="18"
                                            height="18"
                                        />
                                    </span>
                                    <span>WhatsApp</span>
                                </a>
                                <a
                                    v-if="text('general', 'contact_email')"
                                    :href="`mailto:${text('general', 'contact_email')}`"
                                    class="flex h-17 flex-1 flex-col items-center justify-center gap-1 rounded-xl border border-site-line bg-white text-[13px] font-semibold text-site-ink transition-[border-color,transform] hover:border-site-red active:scale-95"
                                >
                                    <AppIcon
                                        name="mail"
                                        :size="26"
                                        class="text-site-red"
                                    />
                                    <span>Email</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </Teleport>
    </header>

    <!-- Collapsed state (phones): a small glass button that opens the same menu. -->
    <button
        v-if="floating"
        type="button"
        class="fixed top-[max(0.75rem,env(safe-area-inset-top))] left-3 z-40 size-12 rounded-full bg-white/80 p-1 shadow-[0_8px_24px_rgba(15,23,42,0.18)] ring-1 ring-white/60 backdrop-blur-[20px] backdrop-saturate-150 transition-[transform,opacity] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] ring-inset active:scale-90 motion-reduce:transition-none sm:hidden"
        :class="
            collapsed && !open
                ? 'scale-100 opacity-100'
                : 'pointer-events-none scale-50 opacity-0'
        "
        :tabindex="collapsed && !open ? 0 : -1"
        :aria-hidden="collapsed && !open ? undefined : 'true'"
        :aria-expanded="open"
        aria-controls="site-mobile-menu"
        aria-label="Open menu"
        @click="open = true"
    >
        <span
            class="grid size-full place-items-center rounded-full bg-site-red text-white"
            aria-hidden="true"
        >
            <span class="flex h-3 w-4.5 flex-col items-start justify-between">
                <span class="h-0.5 w-full rounded-full bg-current" />
                <span class="h-0.5 w-3/5 rounded-full bg-current" />
                <span class="h-0.5 w-4/5 rounded-full bg-current" />
            </span>
        </span>
    </button>
</template>
