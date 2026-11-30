<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';

/**
 * Decorative 3D globe for the 3D homepage banner: a dotted sphere with
 * flight routes from Dhaka to popular destinations, orbit rings and
 * floating glass tiles. Drawn on a plain canvas (no 3D library). It stops
 * while hidden or off screen, and stays still for reduced motion.
 */
type Point = [number, number, number];

const canvas = ref<HTMLCanvasElement | null>(null);

function point(lat: number, lon: number): Point {
    const a = (lat * Math.PI) / 180;
    const o = (lon * Math.PI) / 180;

    return [Math.cos(a) * Math.sin(o), Math.sin(a), Math.cos(a) * Math.cos(o)];
}

const HOME_LON = 90.4;
const home = point(23.8, HOME_LON);
// Australia, Canada, United Kingdom, New Zealand, Germany.
const places = [
    point(-33.9, 151.2),
    point(51, -96),
    point(51.5, -0.1),
    point(-41.3, 174.8),
    point(52.5, 13.4),
];

/** Evenly spread dots (Fibonacci sphere). */
const sphere = (count: number): Point[] =>
    Array.from({ length: count }, (_, i) => {
        const y = 1 - (2 * (i + 0.5)) / count;
        const r = Math.sqrt(1 - y * y);
        const a = i * Math.PI * (3 - Math.sqrt(5));

        return [r * Math.sin(a), y, r * Math.cos(a)];
    });
const dots = sphere(850);
const fewerDots = sphere(480);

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
    let surface = dots;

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
        body.addColorStop(0, 'rgb(255 255 255 / 0.28)');
        body.addColorStop(0.55, 'rgb(32 36 43 / 0.55)');
        body.addColorStop(1, 'rgb(17 19 23 / 0.82)');
        ctx.fillStyle = body;
        disc(c, c, radius);

        ctx.strokeStyle = '#fff';
        ctx.lineWidth = 0.8 * unit;
        stroke(grid, 0.17, 0.04);

        ctx.fillStyle = '#fff';
        surface.forEach((dot) => {
            const [x, y, depth] = project(dot);
            ctx.globalAlpha = depth > 0 ? 0.25 + depth * 0.6 : 0.09;
            disc(x, y, (depth > 0 ? 0.8 + depth * 0.9 : 0.7) * unit);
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

        if (depth > 0) {
            const pulse = still ? 0.4 : (time / 1800) % 1;
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 1.5 * unit;
            ctx.globalAlpha = 1 - pulse;
            ctx.beginPath();
            ctx.arc(x, y, (6 + pulse * 14) * unit, 0, Math.PI * 2);
            ctx.stroke();
            ctx.globalAlpha = 1;
            ctx.fillStyle = '#fff';
            disc(x, y, 5.5 * unit);
            ctx.fillStyle = red;
            disc(x, y, 3 * unit);
        }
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
        surface = size < 300 ? fewerDots : dots;
        el.width = el.height = Math.round(size * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        draw(still ? 0 : performance.now());
    });
    resizer.observe(el);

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
