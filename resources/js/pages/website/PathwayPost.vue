<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import SeoHead from '@/components/website/SeoHead.vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { PathwayCard, Seo } from '@/types/website';

/** One pathway article (not a blog post): header, photo, the article, then related pathways. */
defineProps<{
    post: PathwayCard & { content: string };
    related: PathwayCard[];
    seo: Seo;
}>();
</script>

<template>
    <SeoHead :seo="seo" />

    <article>
        <header class="bg-site-sand">
            <div class="site-container py-12 max-sm:py-9 lg:py-16">
                <nav
                    class="text-[13px] text-site-muted"
                    aria-label="Breadcrumb"
                >
                    <Link href="/pathways" class="hover:text-site-red"
                        >Pathways</Link
                    >
                    <span class="mx-2" aria-hidden="true">/</span>
                    <Link
                        :href="`/pathways?category=${post.category.slug}`"
                        class="hover:text-site-red"
                        >{{ post.category.name }}</Link
                    >
                </nav>
                <p
                    class="mt-6 text-[12px] font-semibold tracking-[1.2px] whitespace-pre text-site-red uppercase"
                >
                    {{ post.category.name
                    }}<template v-if="post.country"
                        >{{ '  ·  ' }}{{ post.country }}</template
                    ><template v-if="post.level"
                        >{{ '  ·  ' }}{{ post.level }}</template
                    >
                </p>
                <h1
                    class="mt-3 max-w-[820px] text-[40px] leading-[1.08] font-bold tracking-[-0.03em] text-site-ink max-sm:text-[30px] sm:text-[52px]"
                >
                    {{ post.title }}
                </h1>
                <p
                    v-if="post.summary"
                    class="mt-5 max-w-[680px] text-[17px] leading-[1.6] text-site-muted max-sm:text-[15px]"
                >
                    {{ post.summary }}
                </p>
            </div>
        </header>

        <div class="site-container py-10 max-sm:py-8 lg:py-14">
            <SiteImg
                v-if="post.image"
                :image="post.image"
                eager
                class="mb-10 aspect-[16/7] w-full rounded-[20px] max-sm:mb-6 max-sm:aspect-[16/10]"
            />
            <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side by App\Support\Content\RichText -->
            <div
                class="mx-auto site-prose max-w-[760px]"
                v-html="post.content"
            />

            <div
                class="mx-auto mt-12 flex max-w-[760px] flex-wrap items-center justify-between gap-4 rounded-[16px] bg-site-sand px-6 py-6"
            >
                <p class="text-[16px] font-semibold text-site-ink">
                    Not sure this route fits you?
                </p>
                <SiteButton href="/contact" size="lg"
                    >Talk to an adviser</SiteButton
                >
            </div>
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
                        class="group rounded-[16px] bg-white p-5 transition-shadow hover:shadow-[0_12px_30px_rgba(0,0,0,0.1)]"
                    >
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
                    </Link>
                </div>
            </div>
        </section>
    </article>
</template>
