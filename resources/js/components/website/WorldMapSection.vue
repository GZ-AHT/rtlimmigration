<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import {
    BANGLADESH,
    COUNTRIES,
    LAND,
    MAP_HEIGHT,
    MAP_WIDTH,
    project,
} from '@/components/website/worldMapData';
import { flag } from '@/lib/flag';

/**
 * Homepage "From Bangladesh to the World": planes fly from Dhaka to the
 * destinations in the pathway finder, and each country lights up when its
 * plane lands. Map points are real latitudes and longitudes (capitals);
 * Bangladesh is drawn enlarged around its true position so it can be seen.
 * Animation stops off screen and is still for reduced motion.
 */
type Destination = {
    code: string;
    name: string;
    at: [number, number];
    /** Height of the curve's control point; smaller flies higher. */
    bend: [number, number];
    label: [number, number, 'start' | 'middle' | 'end'];
};

const DESTINATIONS: Destination[] = [
    {
        code: 'au',
        name: 'Australia',
        at: project(-35.28, 149.13),
        bend: [880, 185],
        label: [-10, 19, 'end'],
    },
    {
        code: 'ca',
        name: 'Canada',
        at: project(45.42, -75.7),
        bend: [505, -75],
        label: [-10, -7, 'end'],
    },
    {
        code: 'gb',
        name: 'United Kingdom',
        at: project(51.51, -0.13),
        bend: [615, 0],
        label: [-10, 3, 'end'],
    },
    {
        code: 'us',
        name: 'United States',
        at: project(38.9, -77.04),
        bend: [500, 5],
        label: [-10, 17, 'end'],
    },
    {
        code: 'nz',
        name: 'New Zealand',
        at: project(-41.29, 174.78),
        bend: [955, 160],
        label: [8, -12, 'end'],
    },
    {
        code: 'dk',
        name: 'Denmark',
        at: project(55.68, 12.57),
        bend: [640, -25],
        label: [2, -11, 'middle'],
    },
    {
        code: 'am',
        name: 'Armenia',
        at: project(40.18, 44.5),
        bend: [680, 95],
        label: [0, 22, 'middle'],
    },
    {
        code: 'de',
        name: 'Germany',
        at: project(52.52, 13.4),
        bend: [635, 62],
        label: [-4, 21, 'middle'],
    },
];

const [homeX, homeY] = project(23.75, 90.35);

const routes = DESTINATIONS.map((d) => ({
    ...d,
    d: `M${homeX} ${homeY}Q${d.bend[0]} ${d.bend[1]} ${d.at[0]} ${d.at[1]}`,
    duration: 3000 + Math.hypot(d.at[0] - homeX, d.at[1] - homeY) * 5.5,
}));

// Every plane repeats on the same cycle, one setting off after another.
const CYCLE = 10_000;
const STAGGER = 1150;
const LIT_FOR = 2800;
const PLANE =
    'M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z';

const root = ref<HTMLElement | null>(null);
const map = ref<SVGSVGElement | null>(null);
const planes: SVGGElement[] = [];
const trails: SVGPathElement[] = [];
const lit = shallowRef<string[]>([]);
const running = ref(false);
const width = ref(1200);

// Map units per screen pixel decide how much markers grow on small screens.
// Phones leave out the empty Pacific on the left, so the map is larger.
const viewLeft = computed(() => (width.value < 500 ? 186 : 0));
const viewWidth = computed(() => MAP_WIDTH - viewLeft.value);
const unit = computed(() => viewWidth.value / width.value);
const scale = computed(() => Math.max(1, unit.value * 0.95));
const homeScale = computed(
    () => 3.4 * Math.min(1.7, Math.max(1, unit.value * 0.68)),
);
const showLabels = computed(() => width.value >= 680);

let frame = 0;
let started = 0;
let observer: IntersectionObserver | null = null;
let resizer: ResizeObserver | null = null;

/** Puts a plane (and the glowing trail behind it) part-way along its route. */
function place(i: number, t: number, opacity: number): void {
    const plane = planes[i];
    const trail = trails[i];

    if (!plane || !trail) {
        return;
    }

    const { at, bend } = routes[i];
    const r = 1 - t;
    const x = r * r * homeX + 2 * r * t * bend[0] + t * t * at[0];
    const y = r * r * homeY + 2 * r * t * bend[1] + t * t * at[1];
    const dx = r * (bend[0] - homeX) + t * (at[0] - bend[0]);
    const dy = r * (bend[1] - homeY) + t * (at[1] - bend[1]);
    // The icon points up, so turn it a quarter further than the heading.
    const angle = (Math.atan2(dy, dx) * 180) / Math.PI + 90;

    plane.setAttribute(
        'transform',
        `translate(${x} ${y}) rotate(${angle}) scale(${scale.value})`,
    );
    plane.style.opacity = String(opacity);
    // pathLength is 1 and measured along the curve, so t is close enough.
    trail.style.strokeDashoffset = String(0.16 - t);
    trail.style.opacity = String(opacity);
}

function tick(now: number): void {
    started ||= now;
    const arrived: string[] = [];

    routes.forEach((route, i) => {
        const since = now - started - i * STAGGER;
        const local = since < 0 ? -1 : since % CYCLE;

        if (local >= 0 && local < route.duration) {
            const p = local / route.duration;
            const eased = 0.5 - Math.cos(Math.PI * p) / 2;
            // Fade in on take-off and out on landing.
            place(i, eased, Math.min(1, p * 8, (1 - p) * 10));

            return;
        }

        place(i, 0, 0);

        if (local >= route.duration && local < route.duration + LIT_FOR) {
            arrived.push(route.code);
        }
    });

    if (arrived.join() !== lit.value.join()) {
        lit.value = arrived;
    }

    frame = requestAnimationFrame(tick);
}

onMounted(() => {
    if (map.value) {
        resizer = new ResizeObserver(([entry]) => {
            width.value = entry.contentRect.width || width.value;
        });
        resizer.observe(map.value);
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        // A still picture: planes on their way, every destination marked.
        lit.value = routes.map((r) => r.code);
        requestAnimationFrame(() =>
            routes.forEach((_, i) => place(i, 0.62, 1)),
        );

        return;
    }

    if (root.value) {
        observer = new IntersectionObserver(([entry]) => {
            cancelAnimationFrame(frame);
            running.value = entry.isIntersecting;

            if (entry.isIntersecting) {
                frame = requestAnimationFrame(tick);
            }
        });
        observer.observe(root.value);
    }
});

onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    observer?.disconnect();
    resizer?.disconnect();
});
</script>

<template>
    <section
        ref="root"
        class="world-map w-full overflow-hidden bg-white py-14 max-sm:py-10 lg:py-[72px]"
        :class="running && 'is-running'"
        aria-label="From Bangladesh to the World"
    >
        <div class="site-container">
            <SectionHeading
                title="From Bangladesh to the World"
                description="Your journey to global opportunities starts here."
                class="text-center [&_h2]:mt-0 [&_p]:mx-auto"
            />

            <div class="map-card mt-8 max-sm:-mx-2 max-sm:mt-6 lg:mt-11">
                <svg
                    ref="map"
                    :viewBox="`${viewLeft} 0 ${viewWidth} ${MAP_HEIGHT}`"
                    class="block h-auto w-full"
                    role="img"
                    :aria-label="`World map of flights from Bangladesh to ${DESTINATIONS.map((d) => d.name).join(', ')}`"
                >
                    <defs>
                        <pattern
                            id="map-dots"
                            width="4.6"
                            height="4.6"
                            patternUnits="userSpaceOnUse"
                        >
                            <circle cx="2.3" cy="2.3" r="1.35" fill="#bcc1cb" />
                        </pattern>
                        <radialGradient id="map-glow-red">
                            <stop
                                offset="0"
                                stop-color="var(--color-site-red)"
                                stop-opacity="0.55"
                            />
                            <stop
                                offset="1"
                                stop-color="var(--color-site-red)"
                                stop-opacity="0"
                            />
                        </radialGradient>
                        <radialGradient id="map-glow-green">
                            <stop
                                offset="0"
                                stop-color="#00a676"
                                stop-opacity="0.5"
                            />
                            <stop
                                offset="1"
                                stop-color="#00a676"
                                stop-opacity="0"
                            />
                        </radialGradient>
                    </defs>

                    <path :d="LAND" fill="#eef0f4" />
                    <path :d="LAND" fill="url(#map-dots)" />

                    <path
                        v-for="d in DESTINATIONS"
                        :key="d.code"
                        :d="COUNTRIES[d.code]"
                        class="map-country"
                        :class="lit.includes(d.code) && 'is-lit'"
                    />

                    <g fill="none" stroke-linecap="round">
                        <path
                            v-for="route in routes"
                            :key="`dots-${route.code}`"
                            :d="route.d"
                            class="map-route"
                            :style="{
                                strokeWidth: 1.7 * scale,
                                '--dash': 6.5 * scale + 0.1,
                            }"
                            :stroke-dasharray="`0.1 ${6.5 * scale}`"
                        />
                        <path
                            v-for="(route, i) in routes"
                            :key="`trail-${route.code}`"
                            :ref="(el) => (trails[i] = el as SVGPathElement)"
                            :d="route.d"
                            pathLength="1"
                            class="map-trail"
                            :style="{ strokeWidth: 2.2 * scale }"
                        />
                    </g>

                    <!-- Destinations -->
                    <g
                        v-for="d in DESTINATIONS"
                        :key="d.code"
                        :transform="`translate(${d.at[0]} ${d.at[1]}) scale(${scale})`"
                        class="map-stop"
                        :class="lit.includes(d.code) && 'is-lit'"
                    >
                        <circle
                            r="17"
                            fill="url(#map-glow-red)"
                            class="map-halo"
                        />
                        <circle r="4" class="map-ripple" />
                        <circle r="3.6" class="map-dot" />
                        <text
                            v-if="showLabels"
                            :x="d.label[0]"
                            :y="d.label[1]"
                            :text-anchor="d.label[2]"
                            class="map-label"
                        >
                            {{ d.name }}
                        </text>
                    </g>

                    <!-- Bangladesh, in the colours of its flag -->
                    <g :transform="`translate(${homeX} ${homeY})`">
                        <circle
                            :r="13 * homeScale"
                            fill="url(#map-glow-green)"
                            class="map-home-glow"
                        />
                        <path
                            :d="BANGLADESH"
                            :transform="`scale(${homeScale}) translate(${-homeX} ${-homeY})`"
                            fill="#006a4e"
                            stroke="#fff"
                            stroke-width="1.5"
                            stroke-linejoin="round"
                            vector-effect="non-scaling-stroke"
                            class="map-home-shape"
                        />
                        <circle :r="2.5 * homeScale" class="map-home-ripple" />
                        <circle :r="2.5 * homeScale" fill="#f42a41" />
                    </g>

                    <!-- Planes -->
                    <g
                        v-for="(route, i) in routes"
                        :key="route.code"
                        :ref="(el) => (planes[i] = el as SVGGElement)"
                        class="map-plane"
                        style="opacity: 0"
                    >
                        <path
                            :d="PLANE"
                            transform="scale(0.82) translate(-11.5 -12)"
                        />
                    </g>

                    <g
                        :transform="`translate(${homeX} ${homeY + 9.5 * homeScale + 11 * scale}) scale(${scale})`"
                    >
                        <rect
                            x="-43"
                            y="-10"
                            width="86"
                            height="20"
                            rx="10"
                            fill="#006a4e"
                        />
                        <text
                            y="4.2"
                            text-anchor="middle"
                            fill="#fff"
                            font-size="12"
                            font-weight="700"
                        >
                            Bangladesh
                        </text>
                    </g>
                </svg>
            </div>

            <ul
                class="mt-6 flex flex-wrap justify-center gap-2.5 max-sm:mt-4 max-sm:gap-2"
                aria-label="Destinations"
            >
                <li
                    v-for="d in DESTINATIONS"
                    :key="d.code"
                    class="map-chip inline-flex h-10 items-center gap-2 rounded-full border px-4 text-[14px] font-medium text-site-ink max-sm:h-9 max-sm:px-3 max-sm:text-[13px]"
                    :class="lit.includes(d.code) && 'is-lit'"
                >
                    <span aria-hidden="true">{{ flag(d.code) }}</span
                    >{{ d.name }}
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.map-card {
    border: 1px solid var(--color-site-line);
    border-radius: 24px;
    padding: clamp(6px, 1.6vw, 22px);
    background:
        radial-gradient(
            60% 70% at 74% 42%,
            rgb(0 106 78 / 0.06),
            transparent 70%
        ),
        #fff;
    box-shadow:
        0 1px 2px rgb(25 27 32 / 0.05),
        0 36px 70px -36px rgb(25 27 32 / 0.35);
}

@media (max-width: 639px) {
    .map-card {
        border-radius: 16px;
    }
}

.map-country {
    fill: var(--color-site-red);
    fill-opacity: 0.13;
    stroke: var(--color-site-red);
    stroke-opacity: 0.25;
    stroke-width: 0.6;
    transition:
        fill-opacity 0.5s,
        stroke-opacity 0.5s,
        filter 0.5s;
}

.map-country.is-lit {
    fill-opacity: 0.55;
    stroke-opacity: 1;
    filter: drop-shadow(
        0 0 5px color-mix(in srgb, var(--color-site-red) 60%, transparent)
    );
}

/* Dotted flight paths that stream towards the destination. */
.map-route {
    stroke: var(--color-site-red);
    stroke-opacity: 0.6;
}

.is-running .map-route {
    animation: map-stream 0.6s linear infinite;
}

@keyframes map-stream {
    to {
        /* One dot and gap, so the loop has no jump. */
        stroke-dashoffset: calc(var(--dash) * -1px);
    }
}

.map-trail {
    stroke: var(--color-site-red);
    stroke-dasharray: 0.16 2;
    opacity: 0;
}

.map-plane {
    fill: var(--color-site-ink);
    stroke: #fff;
    stroke-width: 1.4;
    paint-order: stroke;
}

.map-dot {
    fill: #fff;
    stroke: var(--color-site-red);
    stroke-width: 2;
    transition: fill 0.3s;
}

.map-stop.is-lit .map-dot {
    fill: var(--color-site-red);
    stroke: #fff;
}

.map-halo {
    opacity: 0;
    transition: opacity 0.4s;
}

.map-stop.is-lit .map-halo {
    opacity: 1;
}

.map-ripple,
.map-home-ripple {
    fill: none;
    stroke-width: 1.6;
    opacity: 0;
}

.map-ripple {
    stroke: var(--color-site-red);
}

.map-home-ripple {
    stroke: #f42a41;
}

.map-stop.is-lit .map-ripple {
    animation: map-ripple 1.4s ease-out 2;
}

.is-running .map-home-ripple {
    animation: map-ripple 2s ease-out infinite;
}

.is-running .map-home-glow {
    animation: map-breathe 3s ease-in-out infinite;
}

.map-ripple,
.map-home-ripple,
.map-home-glow {
    transform-box: fill-box;
    transform-origin: center;
}

@keyframes map-ripple {
    from {
        opacity: 0.9;
        transform: scale(1);
    }
    to {
        opacity: 0;
        transform: scale(4);
    }
}

@keyframes map-breathe {
    50% {
        opacity: 0.6;
        transform: scale(1.18);
    }
}

.map-home-shape {
    filter: drop-shadow(0 5px 7px rgb(0 70 50 / 0.45));
}

.map-label {
    fill: var(--color-site-ink);
    stroke: #fff;
    stroke-width: 3.5;
    stroke-linejoin: round;
    paint-order: stroke;
    font-size: 12px;
    font-weight: 600;
    transition: fill 0.3s;
}

.map-stop.is-lit .map-label {
    fill: var(--color-site-red);
}

.map-chip {
    border-color: var(--color-site-line);
    background: #fff;
    transition:
        border-color 0.4s,
        background-color 0.4s,
        box-shadow 0.4s,
        translate 0.4s;
}

.map-chip.is-lit {
    border-color: var(--color-site-red);
    background: color-mix(in srgb, var(--color-site-red) 8%, #fff);
    box-shadow: 0 10px 20px -10px
        color-mix(in srgb, var(--color-site-red) 75%, transparent);
    translate: 0 -2px;
}

@media (prefers-reduced-motion: reduce) {
    .map-country,
    .map-chip,
    .map-dot,
    .map-halo,
    .map-label {
        transition: none;
    }

    .map-chip.is-lit {
        translate: none;
    }

    .map-stop.is-lit .map-ripple {
        animation: none;
    }
}
</style>
