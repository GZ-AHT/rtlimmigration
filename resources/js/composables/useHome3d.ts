import { onBeforeUnmount, onMounted } from 'vue';
import type { InjectionKey, Ref } from 'vue';
import '../../css/home-3d.css';

/**
 * The 3D homepage design. Set to false to get the flat homepage back:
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
 * The motion behind the 3D homepage: pointer tilt on [data-tilt] elements
 * (the value is the maximum angle), pointer parallax on the banner and
 * entrance animations on scroll. Visitors who prefer reduced motion get
 * none of it, and tilt and parallax need a mouse or trackpad.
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

    function pointer(el: HTMLElement): void {
        let tilted: HTMLElement | null = null;
        let frame = 0;

        const reset = (target: HTMLElement): void => {
            ['--rx', '--ry', '--gx', '--gy'].forEach((name) =>
                target.style.removeProperty(name),
            );
            delete target.dataset.fxActive;
        };

        const move = (event: PointerEvent): void => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const from = event.target as Element;
                const target = from.closest<HTMLElement>('[data-tilt]');

                if (tilted && tilted !== target) {
                    reset(tilted);
                }

                tilted = target;

                if (target) {
                    const box = target.getBoundingClientRect();
                    const x = (event.clientX - box.left) / box.width;
                    const y = (event.clientY - box.top) / box.height;
                    const max = Number(target.dataset.tilt) || 6;
                    target.style.setProperty('--rx', `${(0.5 - y) * max}deg`);
                    target.style.setProperty('--ry', `${(x - 0.5) * max}deg`);
                    target.style.setProperty('--gx', `${x * 100}%`);
                    target.style.setProperty('--gy', `${y * 100}%`);
                    target.dataset.fxActive = '';
                }

                const hero = from.closest<HTMLElement>('[data-fx="hero"]');

                if (hero) {
                    const box = hero.getBoundingClientRect();
                    hero.style.setProperty(
                        '--px',
                        String((event.clientX - box.left) / box.width - 0.5),
                    );
                    hero.style.setProperty(
                        '--py',
                        String((event.clientY - box.top) / box.height - 0.5),
                    );
                }
            });
        };

        const leave = (): void => {
            cancelAnimationFrame(frame);

            if (tilted) {
                reset(tilted);
                tilted = null;
            }
        };

        el.addEventListener('pointermove', move, { passive: true });
        el.addEventListener('pointerleave', leave);
        cleanups.push(() => {
            cancelAnimationFrame(frame);
            el.removeEventListener('pointermove', move);
            el.removeEventListener('pointerleave', leave);
        });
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

        if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            pointer(el);
        }
    });

    onBeforeUnmount(() => cleanups.forEach((cleanup) => cleanup()));
}
