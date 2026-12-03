import type { Directive } from 'vue';

/**
 * Scroll text animation for the public website.
 *
 * Settings come from the database (Website CMS → Scroll animation) and reach
 * the browser as the shared `scrollAnimation` prop. Elements opt in with the
 * `v-scroll-anim` directive; their section is read from the closest
 * `[data-section]` element, so the same directive works in every section.
 *
 * One IntersectionObserver drives everything: an element plays when it enters
 * the screen (from the top or the bottom, so both scroll directions work) and
 * resets when it leaves, ready to play again. "Marquee" elements drift with
 * the scroll position through one shared, throttled scroll listener that is
 * attached only while such an element is on screen. Only `translate`,
 * `opacity` and `clip-path` are animated, so nothing shifts the layout and
 * the homepage's pointer tilt (which uses `transform`) is untouched.
 */

export type AnimationType = 'slide' | 'reveal' | 'marquee' | 'letters';
export type AnimationDirection =
    | 'alternate'
    | 'left_to_right'
    | 'right_to_left';
export type AnimationRole = 'eyebrow' | 'heading' | 'description' | 'body';

export type SectionAnimation = {
    enabled: boolean;
    type: AnimationType | null;
    direction: AnimationDirection | null;
    speed: number | null;
    delay: number | null;
    distance: number | null;
    elements: Partial<Record<AnimationRole, boolean>>;
};

export type TickerConfig = {
    enabled: boolean;
    position: 'top' | 'bottom';
    direction: 'left_to_right' | 'right_to_left';
    speed: number;
    pause_on_hover: boolean;
    label: string;
    messages?: { text: string; url: string | null }[];
};

export type ScrollAnimationConfig = {
    enabled: boolean;
    type: AnimationType;
    direction: AnimationDirection;
    speed: number;
    delay: number;
    distance: number;
    sections: Record<string, SectionAnimation>;
    ticker: TickerConfig;
};

export type AnimationOptions = {
    role: AnimationRole;
    /** Position among sibling items (alternates direction, staggers delay). */
    index?: number;
    /** Overrides the section read from the DOM. */
    section?: string;
};

export type Plan = {
    type: AnimationType;
    fromLeft: boolean;
    distance: number;
    duration: number;
    delay: number;
};

type Resolved = Plan & { drift: boolean };

const BASE_DURATION = 850;
const STAGGER: Record<AnimationRole, number> = {
    eyebrow: 0,
    heading: 90,
    description: 180,
    body: 140,
};

let config: ScrollAnimationConfig | null = null;
const entries = new Map<HTMLElement, AnimationOptions>();
const driftVisible = new Set<HTMLElement>();
let observer: IntersectionObserver | null = null;
let listening = false;
let frame = 0;

export function reducedMotion(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/** Computes how one element animates; shared by the live site and the dashboard preview. */
export function buildPlan(
    settings: {
        type: AnimationType;
        direction: AnimationDirection;
        speed: number;
        delay: number;
        distance: number;
    },
    role: AnimationRole,
    sectionIndex: number,
    index = 0,
    narrow = false,
): Plan {
    const fromLeft =
        settings.direction === 'alternate'
            ? (sectionIndex + (role === 'body' ? index : 0)) % 2 === 0
            : settings.direction === 'left_to_right';
    const stagger =
        role === 'body'
            ? STAGGER.body + Math.min(index, 5) * 90
            : STAGGER[role];

    return {
        type: settings.type,
        fromLeft,
        distance: Math.round(settings.distance * (narrow ? 0.6 : 1)),
        duration: Math.round(BASE_DURATION / Math.max(settings.speed, 0.1)),
        delay: Math.round(settings.delay + stagger),
    };
}

function resolve(el: HTMLElement, options: AnimationOptions): Resolved | null {
    if (!config?.enabled || reducedMotion()) {
        return null;
    }

    const section = el.closest<HTMLElement>('[data-section]');
    const key = options.section ?? section?.dataset.section;
    const rule = key ? config.sections[key] : undefined;

    if (!rule?.enabled || rule.elements[options.role] !== true) {
        return null;
    }

    // Cards waiting off to the side of a swipe row on phones stay as they are.
    if (
        options.role === 'body' &&
        el.getBoundingClientRect().left >= window.innerWidth
    ) {
        return null;
    }

    const plan = buildPlan(
        {
            type: rule.type ?? config.type,
            direction: rule.direction ?? config.direction,
            speed: rule.speed ?? config.speed,
            delay: rule.delay ?? config.delay,
            distance: rule.distance ?? config.distance,
        },
        options.role,
        Number(section?.dataset.sectionIndex ?? 0),
        options.index ?? 0,
        window.innerWidth < 640,
    );

    return { ...plan, drift: plan.type === 'marquee' };
}

function clipHidden(fromLeft: boolean): string {
    return fromLeft
        ? 'inset(-50px 100% -50px -50px)'
        : 'inset(-50px -50px -50px 100%)';
}

const segmenter =
    typeof Intl !== 'undefined' && 'Segmenter' in Intl
        ? new Intl.Segmenter(undefined, { granularity: 'grapheme' })
        : null;

/** Letters of a word; whole grapheme clusters, so Bangla conjuncts stay intact. */
function letters(word: string): string[] {
    return segmenter
        ? [...segmenter.segment(word)].map((s) => s.segment)
        : Array.from(word);
}

/** A heading that is one plain text node can be split into letters safely. */
function splittable(el: HTMLElement): boolean {
    return (
        !!el.querySelector('[data-sa-char]') ||
        (el.childNodes.length === 1 &&
            el.firstChild?.nodeType === Node.TEXT_NODE &&
            !!el.textContent?.trim())
    );
}

/** Wraps every letter in a span (words stay unbroken); returns the letter count. */
export function splitLetters(el: HTMLElement): number {
    const existing = el.querySelectorAll('[data-sa-char]').length;

    if (existing) {
        return existing;
    }

    delete el.dataset.saSplit;

    const text = el.textContent ?? '';
    const fragment = document.createDocumentFragment();
    let index = 0;

    for (const part of text.split(/(\s+)/)) {
        if (!part) {
            continue;
        }

        if (/^\s+$/.test(part)) {
            fragment.append(part);
            continue;
        }

        const word = document.createElement('span');
        word.setAttribute('aria-hidden', 'true');
        word.style.cssText = 'display:inline-block;white-space:nowrap';

        for (const letter of letters(part)) {
            const char = document.createElement('span');
            char.dataset.saChar = '';
            char.style.setProperty('--i', String(index++));
            char.textContent = letter;
            word.append(char);
        }

        fragment.append(word);
    }

    el.dataset.saSplit = text;
    el.setAttribute('aria-label', text.replace(/\s+/g, ' ').trim());
    el.replaceChildren(fragment);

    return index;
}

/** Puts the plain text back. */
export function unsplitLetters(el: HTMLElement): void {
    if (el.dataset.saSplit === undefined) {
        return;
    }

    // If Vue already rewrote the heading (new text), keep what it wrote.
    if (el.querySelector('[data-sa-char]')) {
        el.textContent = el.dataset.saSplit;
    }

    delete el.dataset.saSplit;
    el.removeAttribute('aria-label');
}

/**
 * Inside a sideways swipe row, a shifted card moves the row's snap point: the
 * row scrolls to the shifted position and the card ends up cut off on the left.
 */
function inSwipeRow(el: HTMLElement): boolean {
    for (
        let parent = el.parentElement;
        parent && !parent.matches('[data-section]');
        parent = parent.parentElement
    ) {
        if (['auto', 'scroll'].includes(getComputedStyle(parent).overflowX)) {
            return true;
        }
    }

    return false;
}

function clear(el: HTMLElement): void {
    unsplitLetters(el);
    observer?.unobserve(el);
    driftVisible.delete(el);
    delete el.dataset.sa;
    delete el.dataset.saType;
    ['--sa-x', '--sa-dur', '--sa-delay', '--sa-clip', '--sa-stagger'].forEach(
        (name) => el.style.removeProperty(name),
    );
}

function apply(el: HTMLElement, options: AnimationOptions): void {
    const plan = resolve(el, options);

    if (!plan) {
        clear(el);

        return;
    }

    // Cards in a swipe row fade in where they are.
    const distance = inSwipeRow(el) ? 0 : plan.distance;
    const x = plan.fromLeft ? -distance : distance;
    // Letter by letter is for plain headings; anything else slides instead.
    const type =
        plan.type === 'letters' &&
        !(options.role === 'heading' && splittable(el))
            ? 'slide'
            : plan.type;

    if (type === 'letters') {
        const count = splitLetters(el);
        const speed = BASE_DURATION / plan.duration;
        el.style.setProperty(
            '--sa-stagger',
            `${Math.min(34 / speed, 900 / Math.max(count, 1)).toFixed(1)}ms`,
        );
    } else {
        unsplitLetters(el);
    }

    el.dataset.saType = type;
    el.style.setProperty('--sa-x', `${plan.drift ? 0 : x}px`);
    el.style.setProperty('--sa-dur', `${plan.duration}ms`);
    el.style.setProperty('--sa-delay', `${plan.delay}ms`);
    el.style.setProperty('--sa-clip', clipHidden(plan.fromLeft));
    el.dataset.sa ||= plan.drift ? 'drift' : 'wait';

    if (plan.drift) {
        el.dataset.sa = 'drift';
        el.dataset.saDistance = String(distance);
        el.dataset.saSign = plan.fromLeft ? '-1' : '1';
    } else if (el.dataset.sa === 'drift') {
        el.dataset.sa = 'wait';
    }

    observe(el);
}

function observe(el: HTMLElement): void {
    if (typeof IntersectionObserver === 'undefined') {
        // No observer: show the text rather than leave it hidden.
        el.dataset.sa = 'in';

        return;
    }

    observer ??= new IntersectionObserver(onIntersect, {
        rootMargin: '0px 0px -6% 0px',
        threshold: 0.05,
    });
    observer.unobserve(el);
    observer.observe(el);
}

function onIntersect(list: IntersectionObserverEntry[]): void {
    for (const item of list) {
        const el = item.target as HTMLElement;

        if (el.dataset.sa === 'drift') {
            if (item.isIntersecting) {
                driftVisible.add(el);
            } else {
                driftVisible.delete(el);
            }

            continue;
        }

        el.dataset.sa = item.isIntersecting ? 'in' : 'wait';
    }

    syncScrollListener();
}

function syncScrollListener(): void {
    const needed = driftVisible.size > 0;

    if (needed && !listening) {
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule, { passive: true });
        listening = true;
        schedule();
    } else if (!needed && listening) {
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', schedule);
        cancelAnimationFrame(frame);
        frame = 0;
        listening = false;
    }
}

function schedule(): void {
    if (!frame) {
        frame = requestAnimationFrame(drift);
    }
}

/** Marquee type: the text slides sideways as it travels up the screen. */
function drift(): void {
    frame = 0;
    const height = window.innerHeight || 1;
    const reads: [HTMLElement, number][] = [];

    driftVisible.forEach((el) => {
        const box = el.getBoundingClientRect();
        reads.push([el, ((box.top + box.height / 2) / height - 0.5) * 2]);
    });

    for (const [el, value] of reads) {
        const amplitude = Number(el.dataset.saDistance) * 0.6;
        const sign = Number(el.dataset.saSign);
        const clamped = Math.max(-1, Math.min(1, value));
        el.style.setProperty(
            '--sa-x',
            `${(clamped * amplitude * sign).toFixed(1)}px`,
        );
    }
}

/** Called by the website layout whenever the shared settings change. */
export function setScrollAnimationConfig(next: ScrollAnimationConfig): void {
    config = next;
    entries.forEach((options, el) => apply(el, options));
    syncScrollListener();
}

export const vScrollAnim: Directive<HTMLElement, AnimationOptions> = {
    mounted(el, binding) {
        entries.set(el, binding.value);
        apply(el, binding.value);
    },
    updated(el, binding) {
        const previous = entries.get(el);

        if (
            !previous ||
            previous.role !== binding.value.role ||
            previous.index !== binding.value.index ||
            (el.dataset.saType === 'letters' &&
                !el.querySelector('[data-sa-char]'))
        ) {
            entries.set(el, binding.value);
            apply(el, binding.value);
        }
    },
    unmounted(el) {
        entries.delete(el);
        clear(el);
        syncScrollListener();
    },
};

/** Web Animations keyframes for the dashboard preview (same look as the site). */
export function previewKeyframes(plan: Plan): Keyframe[] {
    const x = plan.fromLeft ? -plan.distance : plan.distance;

    if (plan.type === 'reveal') {
        return [
            {
                opacity: 0,
                translate: `${x / 3}px 0`,
                clipPath: clipHidden(plan.fromLeft),
            },
            { opacity: 1, translate: '0 0', clipPath: 'inset(-50px)' },
        ];
    }

    return [
        { opacity: 0, translate: `${x}px 0` },
        { opacity: 1, translate: '0 0' },
    ];
}
