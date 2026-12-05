import { onBeforeUnmount, onMounted } from 'vue';
import type { Ref } from 'vue';
import { reducedMotion } from '@/lib/scrollAnimation';

/**
 * Scrolling text band: each row slides sideways with the scroll position, in
 * both scroll directions. A row holds one group of phrases repeated enough
 * times to cover the screen plus a spare, and its offset wraps by exactly one
 * group's width, so there is never a gap or a jump. One passive scroll
 * listener runs only while the band is on screen.
 */
export function useScrollBand(
    root: Ref<HTMLElement | null>,
    speed: () => number,
    motion: () => 'scroll' | 'auto' | 'none' = () => 'scroll',
): void {
    let rows: HTMLElement[] = [];
    let visible = false;
    let frame = 0;
    // Continuous motion: distance covered so far and the last frame's time.
    let drifted = 0;
    let last = 0;
    let observer: IntersectionObserver | undefined;
    let resizer: ResizeObserver | undefined;
    const widths = new Map<HTMLElement, number>();

    function update(now: number): void {
        frame = 0;

        if (!root.value) {
            return;
        }

        const mode = reducedMotion() ? 'none' : motion();

        const box = root.value.getBoundingClientRect();
        // Pixels scrolled since the band was centred on screen.
        let travelled = box.top + box.height / 2 - window.innerHeight / 2;
        let rate = 0.12 + speed() * 0.09;

        if (mode === 'auto') {
            // Capped, so a background tab doesn't jump when it wakes up.
            drifted += last ? Math.min(now - last, 50) / 1000 : 0;
            last = now;
            travelled = -drifted;
            rate = speed() * 20;
        } else if (mode === 'none') {
            travelled = 0;
        }

        rows.forEach((row) => {
            const width = widths.get(row) || 0;

            if (!width) {
                return;
            }

            const sign = row.dataset.direction === 'left_to_right' ? 1 : -1;
            // Wrap into [-width, 0) so copies always cover the screen.
            const offset =
                ((((sign * -travelled * rate) % width) + width) % width) -
                width;
            row.style.transform = `translate3d(${offset.toFixed(1)}px,0,0)`;
        });

        if (mode === 'auto' && visible) {
            schedule();
        }
    }

    function schedule(): void {
        if (!frame) {
            frame = requestAnimationFrame(update);
        }
    }

    function measure(): void {
        const el = root.value;

        if (!el) {
            return;
        }

        rows = [...el.querySelectorAll<HTMLElement>('[data-band-row]')];
        rows.forEach((row) => {
            const unit = row.querySelector<HTMLElement>('[data-band-unit]');
            widths.set(row, unit?.getBoundingClientRect().width ?? 0);
        });
        schedule();
    }

    onMounted(() => {
        measure();
        resizer = new ResizeObserver(measure);
        if (root.value) {
            resizer.observe(root.value);
        }

        void document.fonts?.ready.then(measure);
        observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting === visible) {
                    return;
                }

                visible = entry.isIntersecting;

                if (visible) {
                    window.addEventListener('scroll', schedule, {
                        passive: true,
                    });
                    window.addEventListener('resize', schedule, {
                        passive: true,
                    });
                    schedule();
                } else {
                    last = 0;
                    window.removeEventListener('scroll', schedule);
                    window.removeEventListener('resize', schedule);
                }
            },
            { rootMargin: '200px 0px' },
        );
        if (root.value) {
            observer.observe(root.value);
        }
    });

    onBeforeUnmount(() => {
        observer?.disconnect();
        resizer?.disconnect();
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', schedule);
        cancelAnimationFrame(frame);
    });
}
