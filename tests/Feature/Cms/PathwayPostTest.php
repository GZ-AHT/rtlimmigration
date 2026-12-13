<?php

use App\Enums\PublishStatus;
use App\Enums\Role;
use App\Models\Country;
use App\Models\Page;
use App\Models\PathwayPost;
use App\Support\Cms\SectionSanitizer;
use App\Support\Cms\SectionTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    Page::create([
        'title' => 'Pathways', 'slug' => 'pathways', 'status' => PublishStatus::Published, 'visibility' => 'public', 'published_at' => now(),
        'sections' => [['id' => 'p1', 'type' => 'pathway_posts', 'enabled' => true, 'data' => SectionTypes::defaults('pathway_posts'), 'settings' => ['background' => 'white', 'spacing' => 'none', 'anchor' => '', 'hide_on_mobile' => false]]],
    ]);
});

function pathway(array $attributes = []): PathwayPost
{
    return PathwayPost::create([
        'title' => 'A route',
        'slug' => 'a-route-'.uniqid(),
        'category' => 'student-visa',
        'summary' => 'Short summary.',
        'content' => '<p>Body</p>',
        ...$attributes,
    ]);
}

it('has a Pathways page that lists the articles of the searched category', function () {
    pathway(['title' => 'Study in Canada', 'category' => 'student-visa']);
    pathway(['title' => 'Visit the UK', 'category' => 'visitor-visa']);

    $this->get('/pathways?category=student-visa')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('website/Page')
            ->where('sections.0.type', 'pathway_posts')
            ->where('sections.0.records.category.name', 'Student visa')
            ->has('sections.0.records.items', 1)
            ->where('sections.0.records.items.0.title', 'Study in Canada'));

    $this->get('/pathways')->assertInertia(fn (Assert $page) => $page
        ->where('sections.0.records.category', null)
        ->has('sections.0.records.items', 2));
});

it('keeps articles for everyone when a destination or level is chosen', function () {
    $canada = Country::query()->create(['name' => 'Canada', 'iso2' => 'CA', 'is_destination' => true]);
    $uk = Country::query()->create(['name' => 'United Kingdom', 'iso2' => 'GB', 'is_destination' => true]);
    pathway(['title' => 'For all']);
    pathway(['title' => 'Canada only', 'country_id' => $canada->id]);
    pathway(['title' => 'UK only', 'country_id' => $uk->id]);
    pathway(['title' => 'Masters only', 'level' => 'master']);

    $this->get('/pathways?country='.$canada->id.'&level=bachelor')
        ->assertInertia(fn (Assert $page) => $page
            ->where('sections.0.records.destination', ['name' => 'Canada', 'iso2' => 'ca'])
            ->has('sections.0.records.items', 2)
            ->where('sections.0.records.items.0.title', fn ($t) => in_array($t, ['For all', 'Canada only'], true)));
});

it('hides inactive articles and opens a single article', function () {
    pathway(['title' => 'Live one', 'slug' => 'live-one']);
    pathway(['title' => 'Hidden one', 'slug' => 'hidden-one', 'is_active' => false]);

    $this->get('/pathways')->assertInertia(fn (Assert $page) => $page->has('sections.0.records.items', 1));
    $this->get('/pathways/live-one')->assertOk()->assertInertia(fn (Assert $page) => $page->component('website/PathwayPost')->where('post.title', 'Live one'));
    $this->get('/pathways/hidden-one')->assertNotFound();
});

it('lets a website manager add, edit and delete articles', function () {
    $admin = $this->userWithRole(Role::SuperAdmin);

    $this->actingAs($admin)->get(route('admin.cms.pathway-posts.index'))->assertOk();

    $this->actingAs($admin)->post(route('admin.cms.pathway-posts.store'), [
        'title' => 'Skilled migration to Australia',
        'category' => 'skilled-migration',
        'summary' => 'Points based.',
        'content' => '<p>Hello</p><script>alert(1)</script>',
    ])->assertSessionHasNoErrors();

    $post = PathwayPost::query()->firstOrFail();
    expect($post->slug)->toBe('skilled-migration-to-australia')->and($post->content)->not->toContain('script');

    $this->actingAs($admin)->put(route('admin.cms.pathway-posts.update', $post), [
        'title' => 'Renamed', 'category' => 'student-visa', 'is_active' => false,
    ])->assertSessionHasNoErrors();
    expect($post->fresh()->title)->toBe('Renamed')->and($post->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->post(route('admin.cms.pathway-posts.store'), ['title' => 'X', 'category' => 'nonsense'])->assertSessionHasErrors('category');

    $this->actingAs($admin)->delete(route('admin.cms.pathway-posts.destroy', $post))->assertSessionHasNoErrors();
    expect(PathwayPost::count())->toBe(0);
});

it('keeps the article manager away from people without website access', function () {
    $this->actingAs($this->userWithRole(Role::Student))->get(route('admin.cms.pathway-posts.index'))->assertForbidden();
});

it('points the seeded finder tabs at the Pathways page and keeps a chosen link', function () {
    $home = Page::create([
        'title' => 'Home', 'slug' => 'home', 'system_key' => 'home', 'status' => PublishStatus::Published, 'visibility' => 'public', 'published_at' => now(),
        'sections' => [['id' => 'h1', 'type' => 'hero_cover', 'enabled' => true, 'data' => ['finder_tabs' => [
            ['label' => 'Schooling visa', 'url' => '/schooling-visa'],
            ['label' => 'Visitor visa', 'url' => '/my-own-page'],
        ]]]],
    ]);

    (require database_path('migrations/2026_12_14_100200_point_finder_tabs_at_pathways.php'))->up();

    expect(array_column($home->fresh()->sections[0]['data']['finder_tabs'], 'url'))->toBe(['', '/my-own-page']);
});

it('adds the video section under the homepage banner once', function () {
    $home = Page::create([
        'title' => 'Home', 'slug' => 'home', 'system_key' => 'home', 'status' => PublishStatus::Published, 'visibility' => 'public', 'published_at' => now(),
        'sections' => [
            ['id' => 'h1', 'type' => 'hero_cover', 'enabled' => true, 'data' => []],
            ['id' => 'c1', 'type' => 'pathways', 'enabled' => true, 'data' => []],
        ],
    ]);
    $migration = require database_path('migrations/2026_12_14_100300_add_video_player_to_home.php');

    $migration->up();
    $migration->up();

    expect(array_column($home->fresh()->sections, 'type'))->toBe(['hero_cover', 'video_player', 'pathways']);
});

it('keeps a valid section colour and width and drops anything else', function () {
    $clean = app(SectionSanitizer::class)->clean([
        ['type' => 'rich_text', 'settings' => ['color' => '#AABBCC', 'width' => 'container']],
        ['type' => 'rich_text', 'settings' => ['color' => 'red;}', 'width' => 'huge']],
    ]);

    expect($clean[0]['settings'])->toMatchArray(['color' => '#aabbcc', 'width' => 'container'])
        ->and($clean[1]['settings'])->not->toHaveKeys(['color', 'width']);
});
