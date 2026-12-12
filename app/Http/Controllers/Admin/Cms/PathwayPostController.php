<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Enums\StudyLevel;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Media;
use App\Models\PathwayPost;
use App\Support\Content\RichText;
use App\Support\Content\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                'content' => (string) $p->content,
                'image' => $p->image?->present(),
                'is_active' => $p->is_active,
                'is_featured' => $p->is_featured,
                'url' => '/pathways/'.$p->slug,
            ]),
            'categories' => collect(PathwayPost::CATEGORIES)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values(),
            'countries' => Country::query()->where('is_destination', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
                ->map(fn ($c) => ['value' => (string) $c->id, 'label' => $c->name])->all(),
            'levels' => array_map(fn (StudyLevel $l) => ['value' => $l->value, 'label' => $l->label()], StudyLevel::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $data = $this->validated($request);
        PathwayPost::create([...$data, 'slug' => Slug::unique(PathwayPost::class, $data['title']), 'sort_order' => (int) PathwayPost::max('sort_order') + 10]);
        $this->toast(['type' => 'success', 'message' => __('Pathway article added.')]);

        return back();
    }

    public function update(Request $request, PathwayPost $pathwayPost): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $pathwayPost->update($this->validated($request));
        $this->toast(['type' => 'success', 'message' => __('Pathway article saved.')]);

        return back();
    }

    public function destroy(PathwayPost $pathwayPost): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $pathwayPost->delete();
        $this->toast(['type' => 'success', 'message' => __('Pathway article deleted.')]);

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(array_keys(PathwayPost::CATEGORIES))],
            'country_id' => ['nullable', 'integer', Rule::exists(Country::class, 'id')],
            'level' => ['nullable', Rule::enum(StudyLevel::class)],
            'summary' => ['nullable', 'string', 'max:300'],
            'content' => ['nullable', 'string', 'max:200000'],
            'image_id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
        ]);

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
