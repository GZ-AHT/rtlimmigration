<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';

/** "Share this page": the networks visitors use, plus copy link. */
const props = withDefaults(
    defineProps<{
        title: string;
        heading?: string;
        variant?: 'card' | 'inline';
    }>(),
    {
        heading: 'Share this page',
        variant: 'card',
    },
);

const page = usePage();
const origin = ref('');
onMounted(() => (origin.value = window.location.origin));

const url = computed(() => origin.value + page.url);

const networks = computed(() => {
    const u = encodeURIComponent(url.value);
    const t = encodeURIComponent(props.title);

    return [
        {
            label: 'Facebook',
            href: `https://www.facebook.com/sharer/sharer.php?u=${u}`,
            icon: 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z',
        },
        {
            label: 'WhatsApp',
            href: `https://wa.me/?text=${t}%20${u}`,
            icon: 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z',
        },
        {
            label: 'LinkedIn',
            href: `https://www.linkedin.com/sharing/share-offsite/?url=${u}`,
            icon: 'M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z',
        },
        {
            label: 'X',
            href: `https://twitter.com/intent/tweet?url=${u}&text=${t}`,
            icon: 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
        },
    ];
});

const copied = ref(false);

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(url.value);
    } catch {
        // No clipboard access (e.g. plain http): let the visitor copy it.
        window.prompt('Copy this link', url.value);

        return;
    }

    copied.value = true;
    window.setTimeout(() => (copied.value = false), 2000);
}

const round = computed(() =>
    [
        'flex cursor-pointer items-center justify-center rounded-full border border-site-line bg-white text-site-ink transition-colors hover:border-site-red hover:bg-site-red hover:text-white focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none',
        props.variant === 'inline' ? 'size-9' : 'size-11',
    ].join(' '),
);
</script>

<template>
    <div
        :class="
            variant === 'card'
                ? 'rounded-[20px] border border-site-line bg-white p-6'
                : 'flex flex-wrap items-center gap-3'
        "
    >
        <p
            :class="
                variant === 'card'
                    ? 'text-[16px] font-semibold text-site-ink'
                    : 'text-[12px] font-semibold tracking-wider text-site-muted uppercase'
            "
        >
            {{ heading }}
        </p>
        <ul
            :class="
                variant === 'card'
                    ? 'mt-4 flex flex-wrap gap-2.5'
                    : 'flex flex-wrap items-center gap-2'
            "
        >
            <li v-for="n in networks" :key="n.label">
                <a
                    :href="n.href"
                    target="_blank"
                    rel="noopener noreferrer"
                    :class="round"
                    :aria-label="`Share on ${n.label}`"
                    :title="`Share on ${n.label}`"
                >
                    <svg
                        class="size-4"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                        aria-hidden="true"
                    >
                        <path :d="n.icon" />
                    </svg>
                </a>
            </li>
            <li>
                <button
                    type="button"
                    :class="round"
                    aria-label="Copy link"
                    title="Copy link"
                    @click="copy"
                >
                    <AppIcon :name="copied ? 'check' : 'link'" :size="17" />
                </button>
            </li>
        </ul>
        <span
            v-if="copied && variant === 'inline'"
            class="text-[12px] font-medium text-site-red"
            >Link copied</span
        >
        <p class="sr-only" role="status">{{ copied ? 'Link copied' : '' }}</p>
    </div>
</template>
