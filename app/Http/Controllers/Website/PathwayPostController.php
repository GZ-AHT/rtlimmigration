<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\PathwayPost;
use App\Models\User;
use App\Support\Cms\SectionHydrator;
use App\Support\Cms\WebsiteSeo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** One pathway article. The list is the "pathways" CMS page, which the homepage finder submits to. */
class PathwayPostController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        $post = PathwayPost::query()->where('slug', $slug)->with(['image', 'country:id,name', 'seo.ogImage'])->firstOrFail();

        abort_if(! $post->is_active && ! $user?->can('cms.manage'), 404);

        $related = PathwayPost::query()->active()->with(['image', 'country:id,name'])
            ->where('category', $post->category)->whereKeyNot($post->id)
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id')->limit(3)->get();

        return Inertia::render('website/PathwayPost', [
            'post' => [
                ...SectionHydrator::pathway($post),
                'content' => (string) $post->content,
            ],
            'related' => $related->map(fn (PathwayPost $p) => SectionHydrator::pathway($p))->values(),
            'seo' => WebsiteSeo::make(
                $post->title,
                $post->summary,
                $post->seo,
                $post->image,
                'article',
                noindex: ! $post->is_active,
                crumbs: [['name' => 'Pathways', 'url' => WebsiteSeo::canonicalFor('pathways')], ['name' => $post->title, 'url' => WebsiteSeo::canonicalFor("pathways/{$post->slug}")]],
                article: ['published' => $post->created_at?->toIso8601String(), 'modified' => $post->updated_at?->toIso8601String()],
            ),
        ]);
    }
}
