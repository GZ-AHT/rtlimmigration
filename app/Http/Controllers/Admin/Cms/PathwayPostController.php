<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Enums\StudyLevel;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Media;
use App\Models\PathwayPost;
use App\Support\Content\RichText;
use App\Support\Content\SeoRules;
use App\Support\Content\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The articles on the website's Pathways page (what the homepage finder searches). */
class PathwayPostController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('cms.manage');

        return Inertia::render('admin/cms/PathwayPosts', [
            'posts' => PathwayPost::query()->with(['image', 'country:id,name'])->orderBy('category')->orderBy('sort_order')->orderByDesc('id')->get()->map(fn (PathwayPost $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'category' => $p->category,
                'category_label' => $p->categoryLabel(),
                'country_id' => $p->country_id ? (string) $p->country_id : '',
                'country' => $p->country?->name,
                'level' => $p->level ?? '',
                'summary' => (string) $p->summary,
                'is_active' => $p->is_active,
                'is_featured' => $p->is_featured,
                'url' => '/pathways/'.$p->slug,
            ]),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('cms.manage');

        return $this->form(null);
    }

    public function edit(PathwayPost $pathwayPost): Response
    {
        Gate::authorize('cms.manage');

        return $this->form($pathwayPost->load(['image', 'seo.ogImage']));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $data = $this->validated($request);
        $post = PathwayPost::create([
            ...Arr::except($data, ['seo', 'slug']),
            'slug' => Slug::unique(PathwayPost::class, filled($data['slug'] ?? null) ? $data['slug'] : $data['title']),
            'sort_order' => (int) PathwayPost::max('sort_order') + 10,
        ]);
        $post->saveSeo($data['seo'] ?? null);

        $this->toast(['type' => 'success', 'message' => __('Pathway article added.')]);

        return redirect()->route('admin.cms.pathway-posts.index');
    }

    public function update(Request $request, PathwayPost $pathwayPost): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $data = $this->validated($request);
        $pathwayPost->update([
            ...Arr::except($data, ['seo', 'slug']),
            'slug' => Slug::unique(PathwayPost::class, filled($data['slug'] ?? null) ? $data['slug'] : $data['title'], $pathwayPost->id),
        ]);
        $pathwayPost->saveSeo($data['seo'] ?? null);

        $this->toast(['type' => 'success', 'message' => __('Pathway article saved.')]);

        return redirect()->route('admin.cms.pathway-posts.index');
    }

    public function destroy(PathwayPost $pathwayPost): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $pathwayPost->seo()->delete();
        $pathwayPost->delete();
        $this->toast(['type' => 'success', 'message' => __('Pathway article deleted.')]);

        return back();
    }

    private function form(?PathwayPost $post): Response
    {
        return Inertia::render('admin/cms/PathwayPostForm', [
            'post' => $post ? [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'country_id' => $post->country_id ? (string) $post->country_id : '',
                'level' => $post->level ?? '',
                'summary' => (string) $post->summary,
                'content' => (string) $post->content,
                'image' => $post->image?->present(),
                'is_active' => $post->is_active,
                'is_featured' => $post->is_featured,
                'seo' => $post->seoForForm(),
            ] : null,
            'categories' => collect(PathwayPost::CATEGORIES)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values(),
            'countries' => Country::query()->where('is_destination', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
                ->map(fn ($c) => ['value' => (string) $c->id, 'label' => $c->name])->all(),
            'levels' => array_map(fn (StudyLevel $l) => ['value' => $l->value, 'label' => $l->label()], StudyLevel::cases()),
        ]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'regex:/^[a-z0-9-]+$/'],
            'category' => ['required', Rule::in(array_keys(PathwayPost::CATEGORIES))],
            'country_id' => ['nullable', 'integer', Rule::exists(Country::class, 'id')],
            'level' => ['nullable', Rule::enum(StudyLevel::class)],
            'summary' => ['nullable', 'string', 'max:300'],
            'content' => ['nullable', 'string', 'max:200000'],
            'image_id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            ...SeoRules::rules(),
        ], ['slug.regex' => __('Use lowercase letters, numbers and dashes only.')]);

        return [
            ...$data,
            'country_id' => $data['country_id'] ?? null,
            'level' => $data['level'] ?? null,
            'content' => RichText::clean($data['content'] ?? null),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
        ];
    }
}
