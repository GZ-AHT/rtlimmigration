import { onBeforeUnmount, onMounted } from 'vue';
import type { InjectionKey, Ref } from 'vue';
import '../../css/home-3d.css';

/**
 * The homepage design. Set to false to get the plain section styles back:
 * its styles are scoped to the .home-3d wrapper.
 */
export const HOME_3D_ENABLED = true;

export const HOME_3D: InjectionKey<boolean> = Symbol('home-3d');

// Blocks that rise into place the first time they are scrolled to.
const REVEAL = [
    'h2',
    '[data-fx="card"]',
    '[data-fx="stat"]',
    '[data-fx="panel"]',
    '[data-fx="screen"]',
    '[data-fx="photo"]',
].join(',');

/**
 * Entrance animations on scroll for the homepage. There is no tilt or
 * parallax, and visitors who prefer reduced motion get none of it.
 */
export function useHome3d(
    root: Ref<HTMLElement | null>,
    enabled: boolean,
): void {
    const cleanups: (() => void)[] = [];

    function reveal(el: HTMLElement): void {
        if (typeof IntersectionObserver === 'undefined') {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries
                    .filter((entry) => entry.isIntersecting)
                    .forEach((entry, i) => {
                        const target = entry.target as HTMLElement;
                        observer.unobserve(target);
                        delete target.dataset.fxWait;
                        // `translate`, not `transform`, so tilt is untouched.
                        target.animate(
                            [
                                { opacity: 0, translate: '0 36px' },
                                { opacity: 1, translate: '0 0' },
                            ],
                            {
                                duration: 700,
                                delay: i * 90,
                                easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)',
                                fill: 'backwards',
                            },
                        );
                    });
            },
            { rootMargin: '0px 0px -8% 0px' },
        );

        el.querySelectorAll<HTMLElement>(REVEAL).forEach((target) => {
            // Text and cards the scroll animation system moves are its job.
            if (target.hasAttribute('data-sa')) {
                return;
            }

            const box = target.getBoundingClientRect();

            // Only blocks still below the screen, so nothing visible blinks.
            // Cards waiting off to the side in a swipe row are left alone.
            if (box.top > window.innerHeight && box.left < window.innerWidth) {
                // A data attribute survives Vue re-rendering the class list.
                target.dataset.fxWait = '';
                observer.observe(target);
            }
        });

        cleanups.push(() => observer.disconnect());
    }

    onMounted(() => {
        const el = root.value;

        if (
            !enabled ||
            !el ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            return;
        }

        reveal(el);
    });

    onBeforeUnmount(() => cleanups.forEach((cleanup) => cleanup()));
}
