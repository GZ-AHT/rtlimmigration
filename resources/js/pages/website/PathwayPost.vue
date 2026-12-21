<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ShareButtons from '@/components/website/ShareButtons.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import { openApplyPopup } from '@/composables/useApplyPopup';
import { useSite } from '@/composables/useSite';
import type { PathwayCard, Seo } from '@/types/website';

/**
 * One pathway article (not a blog post): a header banner, optional featured
 * image above the article beside a sidebar (enquiry button and share links),
 * then related pathways.
 */
defineProps<{
    post: PathwayCard & { content: string };
    related: PathwayCard[];
    seo: Seo;
}>();

const { media } = useSite();
const bannerImage = computed(() => media.value?.post_banner ?? null);
</script>

<template>
    <SeoHead :seo="seo" />

    <article>
        <header class="relative isolate overflow-hidden bg-site-ink">
            <SiteImg
                v-if="bannerImage"
                :image="bannerImage"
                eager
                alt=""
                class="absolute inset-0 block size-full object-cover"
            />
            <div
                v-if="bannerImage"
                class="absolute inset-0 bg-site-ink/70"
                aria-hidden="true"
            />
            <div class="relative site-container py-16 max-sm:py-12 lg:py-[88px]">
                <nav
                    class="text-[13px] text-white/80"
                    aria-label="Breadcrumb"
                >
                    <Link href="/" class="hover:text-white">Home</Link>
                    <span class="mx-2" aria-hidden="true">/</span>
                    <Link href="/pathways" class="hover:text-white"
                        >Pathways</Link
                    >
                    <span class="mx-2" aria-hidden="true">/</span>
                    <Link
                        :href="`/pathways?category=${post.category.slug}`"
                        class="hover:text-white"
                        >{{ post.category.name }}</Link
                    >
                </nav>
                <p
                    class="mt-6 text-[12px] font-semibold tracking-[1.2px] whitespace-pre text-white uppercase"
                >
                    {{ post.category.name
                    }}<template v-if="post.country"
                        >{{ '  ·  ' }}{{ post.country }}</template
                    ><template v-if="post.level"
                        >{{ '  ·  ' }}{{ post.level }}</template
                    >
                </p>
                <h1
                    class="mt-3 max-w-[820px] text-[40px] leading-[1.08] font-bold tracking-[-0.03em] text-white max-sm:text-[30px] sm:text-[52px]"
                >
                    {{ post.title }}
                </h1>
                <p
                    v-if="post.summary"
                    class="mt-5 max-w-[680px] text-[17px] leading-[1.6] text-white/90 max-sm:text-[15px]"
                >
                    {{ post.summary }}
                </p>
            </div>
        </header>

        <div v-if="post.image" class="site-container pt-8 lg:pt-10">
            <div
                class="overflow-hidden rounded-[18px] bg-site-sand shadow-[0_18px_45px_-24px_rgba(15,23,42,0.28)] sm:rounded-[24px]"
            >
                <SiteImg
                    :image="post.image"
                    eager
                    class="aspect-[16/9] max-h-[600px] w-full object-cover sm:aspect-[16/8]"
                />
            </div>
        </div>

        <div
            class="site-container grid gap-10 py-10 max-sm:py-8 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-14 lg:py-14"
        >
            <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side by App\Support\Content\RichText -->
            <div class="site-prose max-w-[760px]" v-html="post.content" />

            <aside class="space-y-5 lg:sticky lg:top-32 lg:self-start">
                <div class="rounded-[16px] bg-site-sand p-6">
                    <p class="text-[18px] font-semibold text-site-ink">
                        Not sure this route fits you?
                    </p>
                    <p class="mt-2 text-[14px] leading-6 text-site-muted">
                        Leave your details and an adviser will call you.
                    </p>
                    <button
                        type="button"
                        data-fx="btn"
                        class="mt-5 inline-flex h-[50px] w-full cursor-pointer items-center justify-center rounded-site-btn bg-site-red px-5 text-[14px] font-bold text-white transition-colors hover:bg-site-red-dark focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none"
                        @click="
                            openApplyPopup(`Interested in: ${post.title}`, true)
                        "
                    >
                        Talk to an adviser
                    </button>
                </div>
                <ShareButtons :title="post.title" />
            </aside>
        </div>

        <section v-if="related.length" class="bg-site-surface">
            <div class="site-container py-12 max-sm:py-9 lg:py-14">
                <h2 class="text-[26px] font-bold text-site-ink">
                    More in {{ post.category.name }}
                </h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="r in related"
                        :key="r.id"
                        :href="r.url"
                        class="group flex flex-col rounded-[16px] bg-white p-3 transition-shadow hover:shadow-[0_12px_30px_rgba(0,0,0,0.1)]"
                    >
                        <SiteImg
                            v-if="r.image"
                            :image="r.image"
                            alt=""
                            class="h-[180px] w-full rounded-[12px] max-sm:h-[160px]"
                        />
                        <div
                            v-else
                            class="grid h-[180px] w-full place-items-center rounded-[12px] bg-site-blush-panel text-[40px] font-bold text-site-red/40 max-sm:h-[160px]"
                            aria-hidden="true"
                        >
                            RTL
                        </div>
                        <div class="px-2 pt-4 pb-2">
                            <h3
                                class="text-[18px] leading-[24px] font-semibold text-site-ink"
                            >
                                {{ r.title }}
                            </h3>
                            <p
                                class="mt-2 line-clamp-2 text-[13px] leading-5 text-site-muted"
                            >
                                {{ r.summary }}
                            </p>
                            <span
                                class="mt-4 inline-flex items-center gap-1.5 text-[13px] font-semibold text-site-red"
                                >Read more <SiteArrow glyph="↗"
                            /></span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>
    </article>
</template>
