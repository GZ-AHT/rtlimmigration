<script setup lang="ts">
import SectionHeading from '@/components/website/SectionHeading.vue';

/** About "Company story": editorial narrative beside a clean numbered list. */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        text: string;
        list_title: string;
        items: { title: string; text: string }[];
    };
    dark?: boolean;
}>();
</script>

<template>
    <div
        class="site-container grid items-start gap-8 sm:gap-10 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:gap-14"
    >
        <div class="min-w-0">
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :dark="dark"
                class="[&_h2]:sm:text-[38px] [&_h2]:sm:leading-[1.16] [&_h2]:sm:tracking-[-0.02em]"
            />
            <p
                v-if="data.description"
                class="mt-6 text-[16px] leading-[1.7] sm:text-[17px]"
                :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
            >
                {{ data.description }}
            </p>
            <p
                v-if="data.text"
                class="mt-4 text-[15px] leading-[1.7]"
                :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
            >
                {{ data.text }}
            </p>
        </div>

        <div
            class="min-w-0 rounded-[20px] border p-5 sm:p-7 lg:p-8"
            :class="
                dark
                    ? 'border-white/10 bg-site-panel'
                    : 'border-site-line bg-site-surface/65'
            "
        >
            <h3
                v-if="data.list_title"
                class="text-[20px] leading-[1.3] font-bold sm:text-[22px]"
                :class="dark ? 'text-white' : 'text-site-ink'"
            >
                {{ data.list_title }}
            </h3>
            <ol class="mt-5 flex flex-col divide-y divide-site-rule">
                <li
                    v-for="(item, i) in data.items"
                    :key="i"
                    class="flex items-start gap-4 py-4 first:pt-1 last:pb-1"
                >
                    <span
                        class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full text-[12px] font-bold"
                        :class="
                            dark
                                ? 'bg-site-red/20 text-site-coral'
                                : 'bg-site-red/10 text-site-red'
                        "
                    >
                        {{ String(i + 1).padStart(2, '0') }}
                    </span>
                    <div class="min-w-0">
                        <span
                            class="block text-[16px] leading-6 font-semibold sm:text-[17px]"
                            :class="dark ? 'text-white' : 'text-site-ink'"
                        >
                            {{ item.title }}
                        </span>
                        <span
                            class="mt-1 block text-[14px] leading-6"
                            :class="
                                dark ? 'text-site-on-dark' : 'text-site-muted'
                            "
                        >
                            {{ item.text }}
                        </span>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</template>
