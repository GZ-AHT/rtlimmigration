<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import ArrowLink from '@/components/website/ArrowLink.vue';
import FormField from '@/components/website/FormField.vue';
import PostCard from '@/components/website/PostCard.vue';
import RecaptchaNotice from '@/components/website/RecaptchaNotice.vue';
import SeoHead from '@/components/website/SeoHead.vue';
import ShareButtons from '@/components/website/ShareButtons.vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import { fieldClass } from '@/components/website/form';
import { useRecaptcha } from '@/composables/useRecaptcha';
import { store as storeComment } from '@/routes/blog/comments';
import type { PostCard as Post, Seo, SiteImage } from '@/types/website';

/**
 * Blog article page: editorial header, reading progress bar, structured meta,
 * social sharing, category & tag navigation, author bio, moderated comments
 * and related insights.
 */
type Comment = {
    id: number;
    name: string;
    body: string;
    date: string | null;
    replies: Comment[];
};

type CategoryItem = {
    name: string;
    slug: string;
    count: number;
};

type TagLink = {
    name: string;
    slug: string;
};

const props = withDefaults(
    defineProps<{
        post: Post & {
            content: string;
            tags: string[];
            tag_links?: TagLink[];
            updated_date?: string | null;
            author: {
                name: string;
                job_title: string | null;
                bio: string | null;
                avatar: SiteImage | null;
            } | null;
            allow_comments: boolean;
            preview: boolean;
        };
        categories?: CategoryItem[];
        comments: Comment[];
        related: Post[];
        seo: Seo;
    }>(),
    {
        categories: () => [],
    },
);

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const sent = ref(false);
const replyTo = ref<Comment | null>(null);
const articleRef = ref<HTMLElement | null>(null);
const progress = ref(0);

const form = useForm({
    name: '',
    email: '',
    body: '',
    parent_id: null as number | null,
    website: '',
    recaptcha_token: '',
});
const { token } = useRecaptcha();

const tagItems = computed<TagLink[]>(() =>
    props.post.tag_links?.length
        ? props.post.tag_links
        : props.post.tags.map((name) => ({
              name,
              slug: name
                  .toLowerCase()
                  .trim()
                  .replace(/[^a-z0-9]+/g, '-')
                  .replace(/^-|-$/g, ''),
          })),
);

function initials(name: string): string {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

function updateProgress(): void {
    const el = articleRef.value;

    if (!el) {
        return;
    }

    const rect = el.getBoundingClientRect();
    const total = el.offsetHeight - window.innerHeight * 0.65;

    if (total <= 0) {
        progress.value = 100;

        return;
    }

    const scrolled = Math.max(0, -rect.top);
    progress.value = Math.min(100, Math.round((scrolled / total) * 100));
}

onMounted(() => {
    updateProgress();
    window.addEventListener('scroll', updateProgress, { passive: true });
    window.addEventListener('resize', updateProgress, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', updateProgress);
    window.removeEventListener('resize', updateProgress);
});

function startReply(comment: Comment): void {
    replyTo.value = comment;
    document
        .getElementById('comment-form')
        ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

async function submit(): Promise<void> {
    form.recaptcha_token = await token('comment');
    form.parent_id = replyTo.value?.id ?? null;
    form.submit(storeComment(props.post.url.split('/').pop() ?? ''), {
        preserveScroll: true,
        onSuccess: () => {
            sent.value = true;
            replyTo.value = null;
            form.reset();
        },
    });
}
</script>

<template>
    <SeoHead :seo="seo" />

    <!-- Reading progress indicator -->
    <div
        class="pointer-events-none fixed inset-x-0 top-0 z-50 h-[3px] bg-transparent"
        aria-hidden="true"
    >
        <div
            class="h-full bg-site-red transition-[width] duration-150 motion-reduce:transition-none"
            :style="{ width: `${progress}%` }"
        />
    </div>

    <article ref="articleRef">
        <!-- Editorial header -->
        <header class="border-b border-site-line bg-site-blush-bg">
            <div
                class="site-container max-w-[1160px]! pt-7 pb-10 lg:pt-11 lg:pb-12"
            >
                <div
                    v-if="post.preview"
                    class="mb-6 rounded-[12px] bg-site-ink px-4 py-2.5 text-[13px] font-medium text-white"
                >
                    Preview: this article isn’t published yet. Visitors can’t
                    see it.
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 text-[12px]"
                >
                    <nav aria-label="Breadcrumb">
                        <ol
                            class="flex flex-wrap items-center gap-2 font-semibold text-site-muted uppercase"
                        >
                            <li>
                                <Link
                                    href="/"
                                    class="transition-colors hover:text-site-red"
                                    >Home</Link
                                >
                            </li>
                            <li aria-hidden="true">/</li>
                            <li>
                                <Link
                                    href="/blog"
                                    class="transition-colors hover:text-site-red"
                                    >Blog</Link
                                >
                            </li>
                            <template v-if="post.category">
                                <li aria-hidden="true">/</li>
                                <li>
                                    <Link
                                        :href="`/blog?category=${post.category.slug}`"
                                        class="text-site-ink transition-colors hover:text-site-red"
                                        >{{ post.category.name }}</Link
                                    >
                                </li>
                            </template>
                        </ol>
                    </nav>
                    <Link
                        href="/blog"
                        class="inline-flex items-center gap-1.5 font-semibold text-site-red hover:underline"
                    >
                        <SiteArrow glyph="←" /> All articles
                    </Link>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    <Link
                        v-if="post.category"
                        :href="`/blog?category=${post.category.slug}`"
                        class="inline-flex items-center rounded-full bg-site-red px-3.5 py-1 text-[11px] font-bold tracking-wider text-white uppercase transition-colors hover:bg-site-red-dark"
                    >
                        {{ post.category.name }}
                    </Link>
                    <span
                        class="inline-flex items-center rounded-full border border-site-line bg-white/80 px-3 py-1 text-[11px] font-semibold tracking-wider text-site-muted uppercase"
                    >
                        {{ post.reading_minutes }} min read
                    </span>
                    <span
                        v-if="post.updated_date"
                        class="inline-flex items-center rounded-full border border-site-line bg-white/80 px-3 py-1 text-[11px] font-medium text-site-muted"
                    >
                        Updated {{ post.updated_date }}
                    </span>
                </div>

                <h1
                    class="mt-5 max-w-[920px] text-[28px] leading-[1.15] font-bold tracking-[-0.03em] break-words text-site-ink sm:text-[40px] sm:leading-[1.12] md:text-[48px] md:leading-[1.1]"
                >
                    {{ post.title }}
                </h1>

                <p
                    v-if="post.excerpt"
                    class="mt-5 max-w-[780px] text-[16px] leading-[1.65] text-site-muted sm:text-[19px]"
                >
                    {{ post.excerpt }}
                </p>

                <!-- Author + inline share bar -->
                <div
                    class="mt-7 flex flex-col gap-5 border-t border-site-line/80 pt-6 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-center gap-3.5">
                        <SiteImg
                            v-if="post.author?.avatar"
                            :image="post.author.avatar"
                            :alt="post.author.name"
                            class="size-11 shrink-0 rounded-full object-cover ring-2 ring-white"
                        />
                        <div
                            v-else-if="post.author"
                            class="grid size-11 shrink-0 place-items-center rounded-full bg-site-red text-[13px] font-bold text-white ring-2 ring-white"
                            aria-hidden="true"
                        >
                            {{ initials(post.author.name) }}
                        </div>
                        <div class="min-w-0">
                            <p
                                v-if="post.author"
                                class="text-[14px] font-semibold text-site-ink"
                            >
                                {{ post.author.name }}
                                <span
                                    v-if="post.author.job_title"
                                    class="font-normal text-site-muted"
                                >
                                    · {{ post.author.job_title }}
                                </span>
                            </p>
                            <p class="text-[12px] text-site-muted">
                                <time
                                    v-if="post.date"
                                    :datetime="post.iso_date ?? undefined"
                                    >Published {{ post.date }}</time
                                >
                                <span v-else>RTL Editorial</span>
                            </p>
                        </div>
                    </div>

                    <ShareButtons
                        :title="post.title"
                        heading="Share"
                        variant="inline"
                    />
                </div>
            </div>
        </header>

        <!-- Featured image -->
        <div
            v-if="post.image"
            class="site-container max-w-[1160px]! pt-8 lg:pt-10"
        >
            <div
                class="overflow-hidden rounded-[18px] bg-site-sand shadow-[0_18px_45px_-24px_rgba(15,23,42,0.28)] sm:rounded-[24px]"
            >
                <SiteImg
                    :image="post.image"
                    eager
                    class="aspect-[16/9] max-h-[520px] w-full object-cover"
                />
            </div>
        </div>

        <!-- Article body & sticky sidebar -->
        <div class="site-container max-w-[1160px]!">
            <div
                class="grid gap-10 py-10 lg:grid-cols-[minmax(0,1fr)_320px] lg:gap-12 lg:py-14"
            >
                <div class="min-w-0">
                    <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side by App\Support\Content\RichText -->
                    <div
                        class="site-prose max-w-[760px]"
                        v-html="post.content"
                    />

                    <!-- Category, tags & share footer -->
                    <div
                        class="mt-12 rounded-[20px] border border-site-line bg-site-surface/60 p-6 sm:p-7"
                    >
                        <div
                            v-if="post.category || tagItems.length"
                            class="flex flex-col gap-4 border-b border-site-line pb-5"
                        >
                            <div
                                v-if="post.category"
                                class="flex flex-wrap items-center gap-2"
                            >
                                <span
                                    class="text-[11px] font-bold tracking-wider text-site-muted uppercase"
                                    >Category:</span
                                >
                                <Link
                                    :href="`/blog?category=${post.category.slug}`"
                                    class="inline-flex items-center rounded-full bg-site-red/10 px-3 py-1 text-[12px] font-semibold text-site-red transition-colors hover:bg-site-red hover:text-white"
                                >
                                    {{ post.category.name }}
                                </Link>
                            </div>
                            <div
                                v-if="tagItems.length"
                                class="flex flex-wrap items-center gap-2"
                            >
                                <span
                                    class="text-[11px] font-bold tracking-wider text-site-muted uppercase"
                                    >Tags:</span
                                >
                                <ul
                                    class="flex flex-wrap gap-2"
                                    aria-label="Tags"
                                >
                                    <li v-for="tag in tagItems" :key="tag.name">
                                        <Link
                                            v-if="tag.slug"
                                            :href="`/blog?tag=${tag.slug}`"
                                            class="inline-flex items-center rounded-full border border-site-line bg-white px-3 py-1 text-[12px] font-medium text-site-ink transition-colors hover:border-site-red hover:text-site-red"
                                        >
                                            #{{ tag.name }}
                                        </Link>
                                        <span
                                            v-else
                                            class="inline-flex items-center rounded-full border border-site-line bg-white px-3 py-1 text-[12px] font-medium text-site-ink"
                                        >
                                            #{{ tag.name }}
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div
                            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                            :class="
                                post.category || tagItems.length ? 'pt-5' : ''
                            "
                        >
                            <p class="text-[14px] font-semibold text-site-ink">
                                Found this guide helpful? Share it with others.
                            </p>
                            <ShareButtons
                                :title="post.title"
                                heading="Share"
                                variant="inline"
                            />
                        </div>
                    </div>

                    <!-- Author bio card -->
                    <div
                        v-if="post.author"
                        class="mt-6 flex flex-col gap-4 rounded-[20px] bg-site-sand p-6 sm:flex-row sm:items-start sm:p-7"
                    >
                        <SiteImg
                            v-if="post.author.avatar"
                            :image="post.author.avatar"
                            :alt="post.author.name"
                            class="size-16 shrink-0 rounded-full object-cover"
                        />
                        <div
                            v-else
                            class="grid size-16 shrink-0 place-items-center rounded-full bg-site-red text-[18px] font-bold text-white"
                            aria-hidden="true"
                        >
                            {{ initials(post.author.name) }}
                        </div>
                        <div class="min-w-0">
                            <p
                                class="text-[11px] font-bold tracking-wider text-site-red uppercase"
                            >
                                Written by
                            </p>
                            <p class="mt-1 text-[18px] font-bold text-site-ink">
                                {{ post.author.name }}
                            </p>
                            <p
                                v-if="post.author.job_title"
                                class="text-[13px] font-medium text-site-muted"
                            >
                                {{ post.author.job_title }}
                            </p>
                            <p
                                v-if="post.author.bio"
                                class="mt-2.5 text-[14px] leading-6 text-site-muted"
                            >
                                {{ post.author.bio }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Sticky sidebar -->
                <aside
                    class="flex flex-col gap-6 lg:sticky lg:top-28 lg:self-start"
                >
                    <ShareButtons
                        :title="post.title"
                        heading="Share this article"
                    />

                    <div
                        v-if="categories.length"
                        class="rounded-[20px] border border-site-line bg-white p-6"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[16px] font-semibold text-site-ink">
                                Categories
                            </p>
                            <Link
                                href="/blog"
                                class="text-[12px] font-semibold text-site-red hover:underline"
                            >
                                View all
                            </Link>
                        </div>
                        <ul class="mt-4 flex flex-col gap-1.5">
                            <li v-for="cat in categories" :key="cat.slug">
                                <Link
                                    :href="`/blog?category=${cat.slug}`"
                                    class="flex items-center justify-between rounded-[10px] px-3 py-2 text-[14px] transition-colors"
                                    :class="
                                        post.category?.slug === cat.slug
                                            ? 'bg-site-blush-bg font-semibold text-site-red'
                                            : 'text-site-ink hover:bg-site-surface'
                                    "
                                >
                                    <span class="truncate">{{ cat.name }}</span>
                                    <span
                                        class="ml-2 shrink-0 rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-site-muted"
                                    >
                                        {{ cat.count }}
                                    </span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div class="rounded-[20px] bg-site-ink p-6 text-white">
                        <p
                            class="text-[11px] font-semibold tracking-wider text-site-coral uppercase"
                        >
                            Need guidance?
                        </p>
                        <p class="mt-2 text-[19px] leading-6 font-bold">
                            Have a question about your plans?
                        </p>
                        <p class="mt-2 text-[13px] leading-5 text-site-on-dark">
                            Talk to an RTL adviser for personalised visa and
                            study guidance.
                        </p>
                        <SiteButton
                            href="#book-consultation"
                            class="mt-5 w-full"
                            >Book a consultation</SiteButton
                        >
                    </div>
                </aside>
            </div>
        </div>
    </article>

    <!-- Comments -->
    <section
        v-if="post.allow_comments || comments.length"
        class="bg-site-sand py-14 lg:py-[64px]"
        aria-labelledby="comments-heading"
    >
        <div class="site-container max-w-[1000px]!">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2
                    id="comments-heading"
                    class="text-[26px] font-bold text-site-ink sm:text-[30px]"
                >
                    Comments
                    <span
                        v-if="comments.length"
                        class="ml-1 text-[20px] font-semibold text-site-muted"
                        >({{ comments.length }})</span
                    >
                </h2>
            </div>

            <ul v-if="comments.length" class="mt-7 flex flex-col gap-4">
                <li
                    v-for="c in comments"
                    :key="c.id"
                    class="rounded-[18px] border border-site-line/60 bg-white p-5 sm:p-6"
                >
                    <div class="flex items-start gap-3.5">
                        <div
                            class="grid size-9 shrink-0 place-items-center rounded-full bg-site-blush-bg text-[12px] font-bold text-site-red"
                            aria-hidden="true"
                        >
                            {{ initials(c.name) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[14px] font-semibold text-site-ink">
                                {{ c.name }}
                                <span
                                    v-if="c.date"
                                    class="ml-1 font-normal text-site-muted"
                                    >· {{ c.date }}</span
                                >
                            </p>
                            <p
                                class="mt-2 text-[15px] leading-6 whitespace-pre-line text-site-muted"
                            >
                                {{ c.body }}
                            </p>
                            <button
                                v-if="post.allow_comments"
                                type="button"
                                class="mt-2.5 text-[13px] font-semibold text-site-red hover:underline"
                                @click="startReply(c)"
                            >
                                Reply
                            </button>

                            <ul
                                v-if="c.replies.length"
                                class="mt-4 flex flex-col gap-3 border-l-2 border-site-red/35 pl-4"
                            >
                                <li v-for="r in c.replies" :key="r.id">
                                    <p
                                        class="text-[14px] font-semibold text-site-ink"
                                    >
                                        {{ r.name }}
                                        <span
                                            v-if="r.date"
                                            class="ml-1 font-normal text-site-muted"
                                            >· {{ r.date }}</span
                                        >
                                    </p>
                                    <p
                                        class="mt-1 text-[15px] leading-6 whitespace-pre-line text-site-muted"
                                    >
                                        {{ r.body }}
                                    </p>
                                </li>
                            </ul>
                        </div>
                    </div>
                </li>
            </ul>

            <div
                v-if="post.allow_comments && !post.preview"
                id="comment-form"
                class="mt-8 rounded-[20px] border border-site-line/60 bg-white p-6 sm:p-7"
            >
                <h3 class="text-[18px] font-bold text-site-ink">
                    Leave a comment
                </h3>
                <p
                    v-if="sent"
                    role="status"
                    class="mt-3 rounded-[10px] bg-site-blush-bg px-4 py-3 font-medium text-site-ink"
                >
                    Thank you. Your comment will appear once it has been
                    approved.
                </p>
                <form
                    v-else
                    class="mt-5 grid gap-5 sm:grid-cols-2"
                    novalidate
                    @submit.prevent="submit"
                >
                    <p
                        v-if="replyTo"
                        class="flex items-center justify-between rounded-[10px] bg-site-sand px-4 py-2.5 text-[14px] text-site-ink sm:col-span-2"
                    >
                        <span>Replying to {{ replyTo.name }}</span>
                        <button
                            type="button"
                            class="font-semibold text-site-red hover:underline"
                            @click="replyTo = null"
                        >
                            Cancel
                        </button>
                    </p>
                    <template v-if="!user">
                        <FormField
                            id="c-name"
                            label="Name *"
                            :error="form.errors.name"
                        >
                            <input
                                id="c-name"
                                v-model="form.name"
                                type="text"
                                autocomplete="name"
                                :class="fieldClass"
                            />
                        </FormField>
                        <FormField
                            id="c-email"
                            label="Email (not published) *"
                            :error="form.errors.email"
                        >
                            <input
                                id="c-email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                :class="fieldClass"
                            />
                        </FormField>
                    </template>
                    <FormField
                        id="c-body"
                        label="Your comment *"
                        :error="form.errors.body"
                        class="sm:col-span-2"
                    >
                        <textarea
                            id="c-body"
                            v-model="form.body"
                            rows="4"
                            maxlength="2000"
                            :class="[
                                fieldClass,
                                'h-[120px] resize-y py-[13px]',
                            ]"
                        />
                    </FormField>
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <input
                            v-model="form.website"
                            type="text"
                            tabindex="-1"
                            autocomplete="off"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="h-[50px] rounded-site-btn bg-site-red px-6 text-sm font-semibold text-white transition-colors hover:bg-site-red-dark disabled:opacity-60"
                        >
                            {{ form.processing ? 'Sending…' : 'Post comment' }}
                        </button>
                        <p class="mt-2.5 text-xs text-site-muted">
                            Comments are reviewed before they appear.
                        </p>
                        <RecaptchaNotice class="mt-2" />
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Related articles -->
    <section
        v-if="related.length"
        class="py-14 lg:py-[64px]"
        aria-labelledby="related-heading"
    >
        <div class="site-container">
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <p
                        class="text-[11px] font-semibold text-site-red uppercase"
                    >
                        Keep reading
                    </p>
                    <h2
                        id="related-heading"
                        class="mt-3 text-[28px] leading-[1.1] font-bold tracking-[-0.03em] text-site-ink sm:text-[40px]"
                    >
                        More insights for your next step.
                    </h2>
                </div>
                <ArrowLink href="/blog" class="shrink-0 text-[13px]">
                    View all articles
                </ArrowLink>
            </div>
            <ul
                class="-mx-4 mt-9 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pt-1 pb-4 sm:-mx-6 sm:scroll-px-6 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:grid-cols-3 lg:gap-6"
            >
                <li
                    v-for="p in related"
                    :key="p.id"
                    class="w-[82vw] max-w-[340px] shrink-0 snap-start sm:w-[60vw] md:w-auto md:max-w-none"
                >
                    <PostCard :post="p" />
                </li>
            </ul>
        </div>
    </section>
</template>
