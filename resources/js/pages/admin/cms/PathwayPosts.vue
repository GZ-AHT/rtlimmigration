<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ConfirmDialog from '@/components/panel/ConfirmDialog.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import StatusBadge from '@/components/panel/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { create, destroy, edit, index } from '@/routes/admin/cms/pathway-posts';
import type { MediaItem } from '@/types';

type P = {
    id: number;
    title: string;
    slug: string;
    category: string;
    category_label: string;
    country_id: string;
    country: string | null;
    level: string;
    summary: string;
    image: MediaItem | null;
    is_active: boolean;
    is_featured: boolean;
    url: string;
};

defineProps<{
    posts: P[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pathway articles', href: index() }] },
});

const deleting = ref<P | null>(null);
</script>

<template>
    <Head title="Pathway articles" />

    <PageHeader
        eyebrow="Website CMS"
        title="Pathway articles"
        description="Shown on the Pathways page, where the homepage finder sends people. Each article opens its own page. Leave destination and level empty to show it for everyone."
    >
        <template #actions>
            <Button as-child>
                <Link :href="create().url"
                    ><AppIcon name="add" :size="18" /> Add article</Link
                >
            </Button>
        </template>
    </PageHeader>

    <PanelCard>
        <p
            v-if="posts.length === 0"
            class="py-6 text-center text-[13px] text-muted-foreground"
        >
            No pathway articles yet. The Pathways page shows an empty message
            until you add some.
        </p>
        <ul v-else class="divide-y divide-border">
            <li
                v-for="p in posts"
                :key="p.id"
                class="flex items-start gap-3 py-3"
            >
                <img
                    v-if="p.image"
                    :src="p.image.url"
                    alt=""
                    class="size-12 shrink-0 rounded-lg object-cover"
                />
                <div class="min-w-0 flex-1">
                    <p
                        class="text-[13px] font-semibold"
                        :class="
                            p.is_active
                                ? ''
                                : 'text-muted-foreground line-through'
                        "
                    >
                        {{ p.title }}
                    </p>
                    <p class="line-clamp-1 text-[12px] text-muted-foreground">
                        {{ p.summary }}
                    </p>
                    <div class="mt-1 flex flex-wrap gap-1">
                        <StatusBadge :label="p.category_label" tone="neutral" />
                        <StatusBadge
                            v-if="p.country"
                            :label="p.country"
                            tone="neutral"
                        />
                        <StatusBadge
                            v-if="p.is_featured"
                            label="Featured"
                            tone="warning"
                        />
                        <StatusBadge
                            v-if="!p.is_active"
                            label="Hidden"
                            tone="neutral"
                        />
                    </div>
                </div>
                <a
                    :href="p.url"
                    target="_blank"
                    rel="noopener"
                    class="tiny-action"
                    >View</a
                >
                <Link :href="edit(p.id).url" class="tiny-action">Edit</Link>
                <button type="button" class="tiny-action" @click="deleting = p">
                    Delete
                </button>
            </li>
        </ul>
    </PanelCard>

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete “${deleting?.title}”?`"
        confirm-label="Delete"
        destructive
        @update:open="(v) => !v && (deleting = null)"
        @confirm="
            deleting &&
            router.delete(destroy(deleting.id).url, {
                preserveScroll: true,
                onFinish: () => (deleting = null),
            })
        "
    />
</template>
