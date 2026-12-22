<script setup lang="ts">
import { defineAsyncComponent, type Component } from 'vue';
import { youtubeId } from '@/lib/youtube';
import { isDarkHex, overlayStyle } from './banner';
import PageBannerBackdrop from './PageBannerBackdrop.vue';
import HeroCoverSection from './sections/HeroCoverSection.vue';
import HeroSection from './sections/HeroSection.vue';
import type { PublicSection, SiteImage } from '@/types/website';

const AboutSection = defineAsyncComponent(
    () => import('./sections/AboutSection.vue'),
);
const BlogSection = defineAsyncComponent(
    () => import('./sections/BlogSection.vue'),
);
const ContactHeroSection = defineAsyncComponent(
    () => import('./sections/ContactHeroSection.vue'),
);
const ContactSection = defineAsyncComponent(
    () => import('./sections/ContactSection.vue'),
);
const CountriesSection = defineAsyncComponent(
    () => import('./sections/CountriesSection.vue'),
);
const CountrySliderSection = defineAsyncComponent(
    () => import('./sections/CountrySliderSection.vue'),
);
const CoursesSection = defineAsyncComponent(
    () => import('./sections/CoursesSection.vue'),
);
const CtaSection = defineAsyncComponent(
    () => import('./sections/CtaSection.vue'),
);
const FaqSection = defineAsyncComponent(
    () => import('./sections/FaqSection.vue'),
);
const FeaturesSection = defineAsyncComponent(
    () => import('./sections/FeaturesSection.vue'),
);
const GallerySection = defineAsyncComponent(
    () => import('./sections/GallerySection.vue'),
);
const ImageTextSection = defineAsyncComponent(
    () => import('./sections/ImageTextSection.vue'),
);
const LogosSection = defineAsyncComponent(
    () => import('./sections/LogosSection.vue'),
);
const MessageSection = defineAsyncComponent(
    () => import('./sections/MessageSection.vue'),
);
const MissionSection = defineAsyncComponent(
    () => import('./sections/MissionSection.vue'),
);
const NewsletterSection = defineAsyncComponent(
    () => import('./sections/NewsletterSection.vue'),
);
const PageHeroSection = defineAsyncComponent(
    () => import('./sections/PageHeroSection.vue'),
);
const PathwayPostsSection = defineAsyncComponent(
    () => import('./sections/PathwayPostsSection.vue'),
);
const PageIntroSection = defineAsyncComponent(
    () => import('./sections/PageIntroSection.vue'),
);
const PartnerFormSection = defineAsyncComponent(
    () => import('./sections/PartnerFormSection.vue'),
);
const PartnerSection = defineAsyncComponent(
    () => import('./sections/PartnerSection.vue'),
);
const PathwaysSection = defineAsyncComponent(
    () => import('./sections/PathwaysSection.vue'),
);
const RichTextSection = defineAsyncComponent(
    () => import('./sections/RichTextSection.vue'),
);
const SkillSearchSection = defineAsyncComponent(
    () => import('./sections/SkillSearchSection.vue'),
);
const StatsSection = defineAsyncComponent(
    () => import('./sections/StatsSection.vue'),
);
const StepsSection = defineAsyncComponent(
    () => import('./sections/StepsSection.vue'),
);
const StorySection = defineAsyncComponent(
    () => import('./sections/StorySection.vue'),
);
const SuccessStoriesSection = defineAsyncComponent(
    () => import('./sections/SuccessStoriesSection.vue'),
);
const TextBandSection = defineAsyncComponent(
    () => import('./sections/TextBandSection.vue'),
);
const TestimonialsSection = defineAsyncComponent(
    () => import('./sections/TestimonialsSection.vue'),
);
const UniversitiesSection = defineAsyncComponent(
    () => import('./sections/UniversitiesSection.vue'),
);
const VideoPlayerSection = defineAsyncComponent(
    () => import('./sections/VideoPlayerSection.vue'),
);
const VideoSection = defineAsyncComponent(
    () => import('./sections/VideoSection.vue'),
);
const VisitSection = defineAsyncComponent(
    () => import('./sections/VisitSection.vue'),
);

/**
 * Renders a CMS page's sections (types from App\Support\Cms\SectionTypes)
 * with each section's background, spacing, anchor and "hide on phones".
 */
const props = defineProps<{ sections: PublicSection[] }>();

const components: Record<string, Component> = {
    hero: HeroSection,
    hero_cover: HeroCoverSection,
    pathways: PathwaysSection,
    stats: StatsSection,
    about: AboutSection,
    testimonials: TestimonialsSection,
    video: VideoSection,
    video_player: VideoPlayerSection,
    blog: BlogSection,
    faq: FaqSection,
    universities: UniversitiesSection,
    countries: CountriesSection,
    country_slider: CountrySliderSection,
    courses: CoursesSection,
    logos: LogosSection,
    newsletter: NewsletterSection,
    contact: ContactSection,
    partner_form: PartnerFormSection,
    partner: PartnerSection,
    text_band: TextBandSection,
    cta: CtaSection,
    image_text: ImageTextSection,
    rich_text: RichTextSection,
    page_hero: PageHeroSection,
    pathway_posts: PathwayPostsSection,
    story: StorySection,
    mission: MissionSection,
    features: FeaturesSection,
    gallery: GallerySection,
    success_stories: SuccessStoriesSection,
    message: MessageSection,
    contact_hero: ContactHeroSection,
    page_intro: PageIntroSection,
    steps: StepsSection,
    skill_search: SkillSearchSection,
    visit: VisitSection,
};

// Inner-page headers get the decorative banner background behind them.
const BANNER_BACKDROP = ['page_hero', 'page_intro', 'contact_hero'];

// These draw their own padding and background (full-bleed bands).
const SELF_SPACED = [
    'hero',
    'hero_cover',
    'page_hero',
    'page_intro',
    'contact_hero',
    'cta',
    'pathway_posts',
];

const BACKGROUNDS: Record<string, string> = {
    white: 'bg-white',
    surface: 'bg-site-surface',
    sand: 'bg-site-sand',
    blush: 'bg-site-blush-bg',
    navy: 'bg-site-navy',
};

const SPACING: Record<string, string> = {
    default: 'py-14 max-sm:py-10 lg:py-[60px]',
    compact: 'py-10 lg:py-[44px]',
    // Continues the section above on the same background (Figma Contact page).
    joined: 'pt-0 pb-14 lg:pb-[44px]',
    none: 'py-0',
};

const JOINED: Record<string, string> = {
    visit: 'pt-0 pb-12 lg:pb-[14px]',
    // Breathing room between the contact cards above and the form.
    contact: 'pt-8 pb-14 max-sm:pt-6 lg:pt-[56px] lg:pb-[44px]',
};

// Figma homepage frames pad these sections unevenly; "Normal" spacing
// follows them on desktop (measured from the 1440px export).
const FIGMA_PADDING: Record<string, string> = {
    pathways: 'py-14 max-sm:py-10 lg:pt-[58px] lg:pb-[50px]',
    testimonials: 'py-14 max-sm:py-10 lg:py-[44px]',
    video: 'py-14 max-sm:py-10 lg:pt-16 lg:pb-[27px]',
    blog: 'py-14 max-sm:py-10 lg:pt-[59px] lg:pb-[31px]',
    faq: 'py-14 max-sm:py-10 lg:pt-[62px] lg:pb-[77px]',
    // Figma Blog page.
    newsletter: 'py-14 max-sm:py-10 lg:pt-[44px] lg:pb-[58px]',
    partner: 'py-14 max-sm:py-10 lg:py-[72px]',
    text_band: 'py-8 max-sm:py-6 lg:py-[40px]',
    // Owner's reference "Partner application.png".
    partner_form: 'py-14 max-sm:py-10 lg:pt-[55px] lg:pb-[70px]',
    steps: 'py-12 lg:pt-[39px] lg:pb-[94px]',
};

// The full blog listing (Figma Blog page) sits 32px under the page header.
const BLOG_LISTING = 'py-10 lg:pt-8 lg:pb-12';

function padding(section: PublicSection): string {
    const spacing = section.settings.spacing ?? 'default';

    if (SELF_SPACED.includes(section.type)) {
        return '';
    }

    if (spacing === 'default' && section.type === 'blog' && section.data.all) {
        return BLOG_LISTING;
    }

    if (spacing === 'joined' && JOINED[section.type]) {
        return JOINED[section.type];
    }

    return spacing === 'default' && FIGMA_PADDING[section.type]
        ? FIGMA_PADDING[section.type]
        : (SPACING[spacing] ?? SPACING.default);
}

/** A video section with nothing to play yet takes no space on the page. */
function isShown(section: PublicSection): boolean {
    return (
        !!components[section.type] &&
        (section.type !== 'video_player' ||
            !!section.data.video ||
            !!youtubeId(section.data.youtube as string))
    );
}

function bgImage(section: PublicSection): SiteImage | null {
    return section.settings.bg_image ?? null;
}

function hasSectionBackdrop(section: PublicSection): boolean {
    return Boolean(bgImage(section) || section.settings.overlay_color);
}

function bgOverlayStyle(section: PublicSection): Record<string, string> | null {
    if (!hasSectionBackdrop(section)) {
        return null;
    }

    const alpha =
        Math.min(
            100,
            Math.max(0, Number(section.settings.overlay_opacity ?? 55)),
        ) / 100;

    if (section.settings.overlay_color) {
        return {
            backgroundColor: section.settings.overlay_color,
            opacity: String(alpha),
        };
    }

    if (bgImage(section)) {
        return {
            backgroundColor: section.settings.color || '#111317',
            opacity: String(alpha),
        };
    }

    return null;
}

/**
 * The video consultation section sits on sand between white and sand
 * neighbours: when the section above is white, its top 140px fades from
 * white into sand so there is no hard colour break.
 */
function fadesFromAbove(index: number): boolean {
    const section = props.sections[index];
    const above = props.sections[index - 1];

    return (
        section.type === 'video' &&
        !section.settings.color &&
        !hasSectionBackdrop(section) &&
        section.settings.background === 'sand' &&
        !!above &&
        (above.settings.background ?? 'white') === 'white'
    );
}

const BG_CSS: Record<string, string> = {
    white: '#ffffff',
    surface: 'var(--color-site-surface)',
    sand: 'var(--color-site-sand)',
    blush: 'var(--color-site-blush-bg)',
    navy: 'var(--color-site-navy)',
};

function isBgDark(section: PublicSection): boolean {
    if (section.settings.overlay_color) {
        const opacity = Number(section.settings.overlay_opacity ?? 55);

        if (opacity >= 25) {
            return isDarkHex(section.settings.overlay_color);
        }
    }

    if (bgImage(section)) {
        return section.settings.color
            ? isDarkHex(section.settings.color)
            : section.settings.background === 'navy' ||
                  Number(section.settings.overlay_opacity ?? 55) >= 25;
    }

    if (section.settings.color) {
        return isDarkHex(section.settings.color);
    }

    return section.settings.background === 'navy';
}

function bannerImage(section: PublicSection): SiteImage | null {
    return section.type === 'page_intro'
        ? ((section.data.image as SiteImage | null) ?? null)
        : null;
}

function bannerOverlay(section: PublicSection): Record<string, string> | null {
    if (!bannerImage(section)) {
        return null;
    }

    const bg = section.settings.background ?? 'white';

    return overlayStyle(
        {
            overlay: String(section.data.overlay ?? 'gradient'),
            overlay_opacity: Number(section.data.overlay_opacity ?? 65),
        },
        section.settings.color || BG_CSS[bg],
    );
}

function bannerDark(section: PublicSection): boolean {
    if (section.type === 'page_intro' && bannerImage(section)) {
        const tone = String(section.data.text_tone ?? 'auto');

        if (tone === 'light') return true;
        if (tone === 'dark') return false;

        const overlay = String(section.data.overlay ?? 'gradient');
        if (overlay === 'light') return false;
        if (overlay === 'section') return isBgDark(section);

        return true;
    }

    return isBgDark(section);
}

function bannerWash(section: PublicSection): boolean {
    if (
        bannerImage(section) ||
        hasSectionBackdrop(section) ||
        section.settings.color
    ) {
        return false;
    }

    const bg = section.settings.background ?? 'white';

    return bg === 'blush' || bg === 'navy';
}

function bannerAnimation(section: PublicSection): boolean {
    return section.data.show_animation !== false;
}

function sectionStyle(
    section: PublicSection,
): Record<string, string> | undefined {
    const s = section.settings;
    const style: Record<string, string> = {};

    if (s.color) {
        style.backgroundColor = s.color;
    }
    if (typeof s.padding_top === 'number') {
        style.paddingTop = `${s.padding_top}px`;
    }
    if (typeof s.padding_bottom === 'number') {
        style.paddingBottom = `${s.padding_bottom}px`;
    }
    if (typeof s.margin_top === 'number') {
        style.marginTop = `${s.margin_top}px`;
    }
    if (typeof s.margin_bottom === 'number') {
        style.marginBottom = `${s.margin_bottom}px`;
    }

    return Object.keys(style).length ? style : undefined;
}

function classes(section: PublicSection, index: number): string[] {
    const s = section.settings;

    return [
        BACKGROUNDS[s.background ?? 'white'] ?? 'bg-white',
        fadesFromAbove(index)
            ? 'bg-no-repeat [background-image:linear-gradient(to_bottom,#fff,var(--color-site-sand)_140px)] [background-size:100%_140px]'
            : '',
        padding(section),
        s.hide_on_mobile ? 'hidden md:block' : '',
        BANNER_BACKDROP.includes(section.type) || hasSectionBackdrop(section)
            ? 'relative isolate'
            : '',
        // The text band draws its own background layers behind the words.
        section.type === 'text_band' ? 'relative isolate' : '',
        'scroll-mt-28',
        // The width chosen in the page editor (see app.css).
        s.width === 'full'
            ? 'section-full w-full'
            : s.width === 'container'
              ? 'section-boxed'
              : 'w-full',
    ];
}
</script>

<template>
    <template v-for="(section, index) in sections" :key="section.id">
        <section
            v-if="isShown(section)"
            :id="section.settings.anchor || undefined"
            :class="classes(section, index)"
            :style="sectionStyle(section)"
            :data-section="section.type"
            :data-section-index="index"
            class="overflow-x-clip"
        >
            <img
                v-if="bgImage(section)"
                :src="bgImage(section)!.url"
                :alt="bgImage(section)!.alt || ''"
                :width="bgImage(section)!.width ?? undefined"
                :height="bgImage(section)!.height ?? undefined"
                loading="lazy"
                decoding="async"
                class="pointer-events-none absolute inset-0 -z-20 size-full object-cover"
                aria-hidden="true"
            />
            <div
                v-if="bgOverlayStyle(section)"
                class="pointer-events-none absolute inset-0 -z-10"
                :style="bgOverlayStyle(section)!"
                aria-hidden="true"
            />
            <PageBannerBackdrop
                v-if="BANNER_BACKDROP.includes(section.type)"
                :dark="bannerDark(section)"
                :wash="bannerWash(section)"
                :image="bannerImage(section)"
                :overlay="bannerOverlay(section)"
                :animation="bannerAnimation(section)"
            />
            <component
                :is="components[section.type]"
                :data="section.data"
                :records="section.records"
                :dark="
                    BANNER_BACKDROP.includes(section.type)
                        ? bannerDark(section)
                        : isBgDark(section)
                "
                v-bind="
                    section.type === 'features'
                        ? { background: section.settings.background }
                        : section.type === 'cta'
                          ? { customBg: hasSectionBackdrop(section) }
                          : {}
                "
            />
        </section>
    </template>
</template>
