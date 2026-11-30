<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';

/**
 * Decorative 3D globe for the 3D homepage banner: a world map in dots,
 * Bangladesh in the colours of its flag (drawn enlarged so it can be seen),
 * flight routes from it to popular destinations, orbit rings and floating
 * glass tiles. Drawn on a plain canvas (no 3D library). It stops while
 * hidden or off screen, and stays still for reduced motion.
 */
type Point = [number, number, number];

const canvas = ref<HTMLCanvasElement | null>(null);

function point(lat: number, lon: number): Point {
    const a = (lat * Math.PI) / 180;
    const o = (lon * Math.PI) / 180;

    return [Math.cos(a) * Math.sin(o), Math.sin(a), Math.cos(a) * Math.cos(o)];
}

const HOME_LAT = 23.75;
const HOME_LON = 90.35;
const home = point(HOME_LAT, HOME_LON);
// Australia, Canada, United Kingdom, New Zealand, Germany.
const places = [
    point(-33.9, 151.2),
    point(51, -96),
    point(51.5, -0.1),
    point(-41.3, 174.8),
    point(52.5, 13.4),
];

type MapData = typeof import('@/components/website/worldMapData');

// Points tried for a land dot; fewer on small globes.
const DENSE = 6000;
const SPARSE = 3600;
const BANGLADESH_ZOOM = 3.5;
const BANDS = 6;

/** The dots of an even (Fibonacci) sphere that fall on land. */
function landDots(map: MapData, count: number): Point[] {
    // Paint the flat map once, then look each dot up in its pixels.
    const sheet = document.createElement('canvas');
    sheet.width = map.MAP_WIDTH;
    sheet.height = Math.ceil(map.MAP_HEIGHT);
    const paint = sheet.getContext('2d', { willReadFrequently: true });

    if (!paint) {
        return [];
    }

    paint.fill(new Path2D(map.LAND));
    const { data } = paint.getImageData(0, 0, sheet.width, sheet.height);
    const found: Point[] = [];

    for (let i = 0; i < count; i++) {
        const y = 1 - (2 * (i + 0.5)) / count;
        const turn = (i * 137.50776) % 360;
        const lat = (Math.asin(y) * 180) / Math.PI;
        const lon = turn > 180 ? turn - 360 : turn;
        const [px, py] = map.project(lat, lon).map(Math.floor);
        const inside =
            px >= 0 && px < sheet.width && py >= 0 && py < sheet.height;

        if (inside && data[(py * sheet.width + px) * 4 + 3] > 127) {
            found.push(point(lat, lon));
        }
    }

    return found;
}

/** Bangladesh's real outline, enlarged about its centre, as points on the globe. */
function bangladesh(map: MapData): Point[][] {
    const [left, top] = map.project(0, 0);
    const perDegree = map.project(0, 1)[0] - left;
    const [midX, midY] = map.project(HOME_LAT, HOME_LON);

    // The mainland only: the small delta islands would read as clutter.
    const [mainland] = map.BANGLADESH.split('z').sort(
        (a, b) => b.length - a.length,
    );

    return [mainland].map((ring) => {
        let x = 0;
        let y = 0;

        // One absolute move (M), then relative lines (l).
        return [...ring.matchAll(/([Ml])(-?[\d.]+)\s*(-?[\d.]+)/g)].map(
            ([, step, dx, dy]) => {
                x = (step === 'M' ? 0 : x) + Number(dx);
                y = (step === 'M' ? 0 : y) + Number(dy);
                const bigX = midX + (x - midX) * BANGLADESH_ZOOM;
                const bigY = midY + (y - midY) * BANGLADESH_ZOOM;

                return point(
                    (top - bigY) / perDegree,
                    (bigX - left) / perDegree,
                );
            },
        );
    });
}

const line = (at: (t: number) => Point): Point[] =>
    Array.from({ length: 73 }, (_, i) => at(i / 72));
const grid: Point[][] = [
    ...[-45, 0, 45].map((lat) => line((t) => point(lat, t * 360))),
    ...[0, 45, 90, 135].map((lon) => line((t) => point(t * 360, lon))),
];

/** A route that rises above the surface on the way. */
const routes: Point[][] = places.map((end) => {
    const angle = Math.acos(
        home[0] * end[0] + home[1] * end[1] + home[2] * end[2],
    );

    return Array.from({ length: 61 }, (_, i) => {
        const t = i / 60;
        const a = Math.sin((1 - t) * angle) / Math.sin(angle);
        const b = Math.sin(t * angle) / Math.sin(angle);
        const lift = 1 + Math.sin(Math.PI * t) * angle * 0.14;

        return [0, 1, 2].map((k) => (home[k] * a + end[k] * b) * lift) as Point;
    });
});

let frame = 0;
let gone = false;
let observer: IntersectionObserver | null = null;
let resizer: ResizeObserver | null = null;

onMounted(() => {
    const el = canvas.value;
    const ctx = el?.getContext('2d');

    if (!el || !ctx) {
        return;
    }

    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const red = getComputedStyle(el).color;
    const tilt = (18 * Math.PI) / 180;
    let size = 0;
    // Dot and line sizes follow the globe, which is smaller on phones.
    let unit = 1;
    let dense: Point[] = [];
    let sparse: Point[] = [];
    let flag: Point[][] = [];

    function draw(time: number): void {
        if (!ctx || !size) {
            return;
        }

        const c = size / 2;
        const radius = size * 0.39;
        // Sway around Dhaka, so the start of every route stays in view.
        const spin = -(HOME_LON * Math.PI) / 180 + Math.sin(time / 4200) * 0.75;
        const sin = Math.sin(spin);
        const cos = Math.cos(spin);
        // Rotate, tilt towards the viewer and project: [x, y, depth].
        const project = ([x, y, z]: Point): Point => {
            const rx = x * cos + z * sin;
            const rz = z * cos - x * sin;
            const ry = y * Math.cos(tilt) - rz * Math.sin(tilt);
            const depth = y * Math.sin(tilt) + rz * Math.cos(tilt);
            const scale = 1 + depth * 0.07;

            return [c + rx * radius * scale, c - ry * radius * scale, depth];
        };
        const stroke = (lines: Point[][], front: number, back: number) => {
            const near = new Path2D();
            const far = new Path2D();
            lines.forEach((points) => {
                let a = project(points[0]);

                for (let i = 1; i < points.length; i++) {
                    const b = project(points[i]);
                    const path = b[2] > 0 ? near : far;
                    path.moveTo(a[0], a[1]);
                    path.lineTo(b[0], b[1]);
                    a = b;
                }
            });
            ctx.globalAlpha = back;
            ctx.stroke(far);
            ctx.globalAlpha = front;
            ctx.stroke(near);
        };
        const disc = (x: number, y: number, r: number) => {
            ctx.beginPath();
            ctx.arc(x, y, r, 0, Math.PI * 2);
            ctx.fill();
        };

        ctx.clearRect(0, 0, size, size);

        ctx.globalAlpha = 1;
        const body = ctx.createRadialGradient(
            c - radius * 0.4,
            c - radius * 0.45,
            radius * 0.1,
            c,
            c,
            radius,
        );
        body.addColorStop(0, 'rgb(105 116 138 / 0.78)');
        body.addColorStop(0.55, 'rgb(34 40 52 / 0.84)');
        body.addColorStop(1, 'rgb(13 16 22 / 0.92)');
        ctx.fillStyle = body;
        disc(c, c, radius);

        ctx.strokeStyle = '#fff';
        ctx.lineWidth = 0.8 * unit;
        stroke(grid, 0.1, 0.03);

        // The continents. The far side shows faintly through the globe.
        // Dots of similar depth share one path: hundreds of times fewer fills.
        const bands = Array.from({ length: BANDS + 1 }, () => new Path2D());
        (size < 300 ? sparse : dense).forEach((dot) => {
            const [x, y, depth] = project(dot);
            const band = depth > 0 ? Math.ceil(depth * BANDS) : 0;
            // Small squares: far cheaper than circles and alike at this size.
            const side = (depth > 0 ? 1.6 + depth * 1.15 : 1.25) * unit;
            bands[Math.min(band, BANDS)].rect(
                x - side / 2,
                y - side / 2,
                side,
                side,
            );
        });
        ctx.fillStyle = '#fff';
        bands.forEach((band, i) => {
            ctx.globalAlpha = i ? 0.42 + ((i - 0.5) / BANDS) * 0.55 : 0.08;
            ctx.fill(band);
        });

        routes.forEach((route, i) => {
            ctx.strokeStyle = red;
            ctx.lineWidth = 2.2 * unit;
            stroke([route], 0.95, 0.18);

            // A light travelling along the route.
            const t = still ? 0.6 : (time / 3200 + i / routes.length) % 1;
            const [x, y, depth] = project(
                route[Math.round(t * (route.length - 1))],
            );
            ctx.fillStyle = '#fff';
            ctx.globalAlpha = depth > 0 ? 1 : 0.2;
            ctx.shadowColor = red;
            ctx.shadowBlur = 12 * unit;
            disc(x, y, 3 * unit);
            ctx.shadowBlur = 0;

            const end = project(places[i]);
            ctx.fillStyle = red;
            ctx.globalAlpha = end[2] > 0 ? 1 : 0.2;
            disc(end[0], end[1], 4 * unit);
        });

        const [x, y, depth] = project(home);

        if (depth <= 0) {
            return;
        }

        // Bangladesh: flag green with the red circle in the middle.
        if (flag.length) {
            const shape = new Path2D();
            flag.forEach((ring) => {
                ring.forEach((corner, i) => {
                    const [px, py] = project(corner);
                    shape[i ? 'lineTo' : 'moveTo'](px, py);
                });
                shape.closePath();
            });
            ctx.lineJoin = 'round';
            // A green glow from wide, faint outlines (a blur is much slower).
            ctx.strokeStyle = '#00d696';
            ctx.globalAlpha = 0.18;
            [12, 7, 3.5].forEach((spread) => {
                ctx.lineWidth = spread * unit;
                ctx.stroke(shape);
            });
            ctx.globalAlpha = 1;
            // Flag green, a shade brighter to stand out on the dark globe.
            ctx.fillStyle = '#008a62';
            ctx.fill(shape);
            // A fine edge, so the jagged coast does not hide the green.
            ctx.strokeStyle = 'rgb(255 255 255 / 0.85)';
            ctx.lineWidth = 0.7 * unit;
            ctx.stroke(shape);
        }

        const pulse = still ? 0.4 : (time / 1800) % 1;
        ctx.strokeStyle = '#fff';
        ctx.lineWidth = 1.5 * unit;
        ctx.globalAlpha = 0.8 * (1 - pulse);
        ctx.beginPath();
        ctx.arc(x, y, radius * (0.08 + pulse * 0.13), 0, Math.PI * 2);
        ctx.stroke();
        ctx.globalAlpha = 1;
        ctx.fillStyle = '#f42a41';
        disc(x, y, radius * 0.052);
    }

    function stop(): void {
        cancelAnimationFrame(frame);
        frame = 0;
    }

    function loop(time: number): void {
        draw(time);
        frame = requestAnimationFrame(loop);
    }

    resizer = new ResizeObserver(() => {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        size = el.clientWidth;
        unit = Math.min(1, Math.max(0.7, size / 390));
        el.width = el.height = Math.round(size * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        draw(still ? 0 : performance.now());
    });
    resizer.observe(el);

    // The map outlines load on their own, so other pages never download them.
    void import('@/components/website/worldMapData').then((map) => {
        if (gone) {
            return;
        }

        dense = landDots(map, DENSE);
        sparse = landDots(map, SPARSE);
        flag = bangladesh(map);
        draw(still ? 0 : performance.now());
    });

    if (!still) {
        observer = new IntersectionObserver(([entry]) => {
            stop();

            if (entry.isIntersecting) {
                frame = requestAnimationFrame(loop);
            }
        });
        observer.observe(el);
    }
});

onBeforeUnmount(() => {
    gone = true;
    cancelAnimationFrame(frame);
    observer?.disconnect();
    resizer?.disconnect();
});
</script>

<template>
    <div class="globe-scene" aria-hidden="true">
        <div class="globe-glow" />
        <div class="globe-ring globe-ring-a">
            <span class="globe-satellite" />
        </div>
        <canvas ref="canvas" class="relative size-full text-site-red" />
        <div class="globe-ring globe-ring-b">
            <span class="globe-satellite" />
        </div>
        <span class="globe-tile top-[8%] left-[2%]">
            <AppIcon name="flight_takeoff" :size="28" />
        </span>
        <span class="globe-tile globe-tile-b top-[19%] right-0">
            <AppIcon name="school" :size="28" />
        </span>
        <span class="globe-tile globe-tile-c bottom-[10%] left-[9%]">
            <AppIcon name="public" :size="28" />
        </span>
    </div>
</template>
