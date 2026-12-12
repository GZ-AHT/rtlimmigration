<script setup lang="ts">
import {
    SelectContent,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectScrollDownButton,
    SelectScrollUpButton,
    SelectTrigger,
    SelectViewport,
} from 'reka-ui';
import { computed } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import type { Option } from '@/types/website';

/**
 * Dropdown for the homepage "Find your pathway" box, used instead of a native
 * <select> because browsers do not let the open list be styled. v-model is the
 * chosen value, '' when nothing is chosen.
 */
const props = defineProps<{
    id: string;
    placeholder: string;
    /** Shorter placeholder shown on phones and tablets. */
    shortPlaceholder?: string;
    options: Option[];
}>();

const model = defineModel<string>({ default: '' });

// The list cannot hold an empty value, so "nothing chosen" has a stand-in.
const NONE = '__none';

const value = computed({
    get: () => model.value || NONE,
    set: (next: string) => (model.value = next === NONE ? '' : next),
});

const chosenLabel = computed(
    () => props.options.find((o) => o.value === model.value)?.label ?? '',
);

const items = computed(() => [
    { value: NONE, label: props.placeholder },
    ...props.options,
]);
</script>

<template>
    <SelectRoot v-model="value">
        <SelectTrigger
            :id="id"
            :aria-required="true"
            class="group flex max-w-full cursor-pointer items-center gap-2.5 text-left font-medium transition-colors outline-none hover:text-site-red focus-visible:underline data-[state=open]:text-site-red max-lg:w-full max-lg:justify-between max-lg:text-[14px] max-lg:focus-visible:no-underline"
            :class="
                model ? 'text-site-ink' : 'text-site-ink max-lg:text-black/55'
            "
        >
            <span class="min-w-0 truncate">
                <template v-if="chosenLabel">{{ chosenLabel }}</template>
                <template v-else>
                    <span :class="shortPlaceholder && 'max-lg:hidden'">{{
                        placeholder
                    }}</span>
                    <span v-if="shortPlaceholder" class="lg:hidden">{{
                        shortPlaceholder
                    }}</span>
                </template>
            </span>
            <AppIcon
                name="expand_more"
                :size="20"
                class="shrink-0 transition-transform duration-150 group-data-[state=open]:rotate-180 motion-reduce:transition-none"
            />
        </SelectTrigger>
        <!-- Inside the website root, so the theme colours still apply. -->
        <SelectPortal to="#site-root">
            <SelectContent
                position="popper"
                align="start"
                :side-offset="8"
                :collision-padding="12"
                :body-lock="false"
                class="z-[60] flex max-h-[min(360px,var(--reka-select-content-available-height))] w-[max(260px,var(--reka-select-trigger-width))] max-w-[calc(100vw-24px)] flex-col overflow-hidden rounded-xl border border-site-line bg-white font-site shadow-[0_16px_40px_rgba(0,0,0,0.18)] data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:slide-in-from-top-1"
            >
                <SelectScrollUpButton
                    class="flex h-7 items-center justify-center border-b border-site-line text-site-muted"
                >
                    <AppIcon name="expand_less" :size="18" />
                </SelectScrollUpButton>
                <SelectViewport class="p-1.5">
                    <SelectItem
                        v-for="item in items"
                        :key="item.value"
                        :value="item.value"
                        class="flex min-h-11 cursor-pointer items-center justify-between gap-3 rounded-lg px-3 py-2 text-[15px] leading-snug outline-none select-none data-[highlighted]:bg-site-sand data-[highlighted]:text-site-red data-[state=checked]:bg-site-red/10 data-[state=checked]:font-semibold data-[state=checked]:text-site-red max-lg:text-[14px]"
                        :class="
                            item.value === NONE
                                ? 'text-site-muted'
                                : 'text-site-ink'
                        "
                    >
                        <SelectItemText>{{ item.label }}</SelectItemText>
                        <SelectItemIndicator class="flex shrink-0">
                            <AppIcon name="check" :size="18" />
                        </SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
                <SelectScrollDownButton
                    class="flex h-7 items-center justify-center border-t border-site-line text-site-muted"
                >
                    <AppIcon name="expand_more" :size="18" />
                </SelectScrollDownButton>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
