import type { LinkValue, SiteImage } from '@/types/website';

/** Fields both homepage banner designs share (App\Support\Cms\SectionTypes $banner). */
export type BannerData = {
    eyebrow: string;
    title: string;
    title_accent: string;
    description: string;
    primary: LinkValue;
    secondary: LinkValue;
    media_type: 'image' | 'video';
    image: SiteImage | null;
    video: { url: string; mime: string } | null;
    overlay: 'gradient' | 'solid' | 'brand' | 'light' | 'section' | 'none';
    overlay_opacity: number;
    text_align: 'left' | 'center';
    height: 'standard' | 'compact' | 'tall' | 'screen';
    /** Phones and tablets; missing or 'auto' = as tall as the content. */
    height_tablet?: 'auto' | 'compact' | 'standard' | 'tall' | 'screen';
    height_mobile?: 'auto' | 'compact' | 'standard' | 'tall' | 'screen';
    mobile_video: boolean;
    image_caption: string;
    show_finder: boolean;
    finder_tabs: { label: string; url: string }[];
    finder_help: LinkValue;
};

/** Returns true when a #rrggbb hex colour is perceptually dark (WCAG luminance < 0.45). */
export function isDarkHex(hex?: string | null): boolean {
    if (!hex || !/^#[0-9a-f]{6}$/i.test(hex)) {
        return false;
    }

    const r = parseInt(hex.slice(1, 3), 16) / 255;
    const g = parseInt(hex.slice(3, 5), 16) / 255;
    const b = parseInt(hex.slice(5, 7), 16) / 255;
    const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;

    return lum < 0.45;
}

/** CSS background for the banner overlay (the colour layer over the photo or video). */
export function overlayStyle(
    data: { overlay?: string; overlay_opacity?: number },
    sectionColor?: string,
): Record<string, string> | null {
    const a =
        Math.min(90, Math.max(0, Number(data.overlay_opacity ?? 0))) / 100;

    switch (data.overlay) {
        case 'gradient':
            // Figma: darkest behind the text on the left, lighter on the right.
            return {
                background: `linear-gradient(90deg, rgb(17 19 23 / ${a}) 0%, rgb(17 19 23 / ${a * 0.75}) 45%, rgb(17 19 23 / ${a * 0.35}) 100%)`,
            };
        case 'solid':
            return { background: `rgb(17 19 23 / ${a})` };
        case 'brand':
            return { background: 'var(--color-site-red)', opacity: String(a) };
        case 'light':
            return { background: `rgb(255 255 255 / ${a})` };
        case 'section':
            return {
                background: sectionColor || 'var(--color-site-blush-bg)',
                opacity: String(a),
            };
        default:
            return null;
    }
}

/**
 * Phones and tablets: the text spans the whole width, so the desktop
 * left-to-right fade does not help. A soft top-to-bottom wash keeps white
 * text readable while letting the photo or video show through.
 */
export function mobileOverlayStyle(
    data: Pick<BannerData, 'overlay' | 'overlay_opacity'>,
): Record<string, string> | null {
    if (data.overlay === 'none') {
        return null;
    }

    if (data.overlay === 'brand') {
        return overlayStyle(data);
    }

    const a = Math.min(70, Math.max(0, data.overlay_opacity)) / 100;

    return {
        background: `linear-gradient(180deg, rgb(17 19 23 / ${a * 0.75}) 0%, rgb(17 19 23 / ${a * 0.4}) 45%, rgb(17 19 23 / ${a * 0.85}) 100%)`,
    };
}

// Minimum banner heights per screen size. Full class names, so Tailwind finds them.
const PHONE_HEIGHTS: Record<string, string> = {
    compact: 'max-sm:min-h-[340px]',
    standard: 'max-sm:min-h-[460px]',
    tall: 'max-sm:min-h-[580px]',
    screen: 'max-sm:min-h-[calc(100svh-5.5rem)]',
};
const TABLET_HEIGHTS: Record<string, string> = {
    compact: 'sm:max-lg:min-h-[420px]',
    standard: 'sm:max-lg:min-h-[540px]',
    tall: 'sm:max-lg:min-h-[680px]',
    screen: 'sm:max-lg:min-h-[calc(100svh-7.25rem)]',
};

/** Extra min-height classes for phones and tablets (desktop keeps its own setting). */
export function deviceHeightClasses(
    data: Pick<BannerData, 'height_mobile' | 'height_tablet'>,
): string {
    return [
        PHONE_HEIGHTS[data.height_mobile ?? 'auto'],
        TABLET_HEIGHTS[data.height_tablet ?? 'auto'],
    ]
        .filter(Boolean)
        .join(' ');
}
