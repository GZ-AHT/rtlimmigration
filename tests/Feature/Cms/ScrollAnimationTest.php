<?php

use App\Enums\PublishStatus;
use App\Enums\Role;
use App\Models\Page;
use App\Models\TickerMessage;
use App\Support\Cms\ScrollAnimation;
use App\Support\Cms\SectionSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = $this->userWithRole(Role::SuperAdmin);
});

function animationPayload(array $override = []): array
{
    $config = app(ScrollAnimation::class)->config();

    return [...$config, ...$override];
}

it('shows the settings screen with sensible defaults', function () {
    $this->actingAs($this->admin)->get(route('admin.cms.scroll-animation.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/cms/ScrollAnimation')
            ->where('config.enabled', true)
            ->where('config.direction', 'alternate')
            ->where('config.sections.stats.enabled', false)
            ->where('config.sections.faq.enabled', false)
            ->where('config.ticker.enabled', false));
});

it('is limited to people who manage the website', function () {
    $this->get(route('admin.cms.scroll-animation.edit'))->assertRedirect();

    $this->actingAs($this->userWithRole(Role::Student))->get(route('admin.cms.scroll-animation.edit'))->assertForbidden();
    $this->put(route('admin.cms.scroll-animation.update'), animationPayload())->assertForbidden();
});

it('saves settings to the database and reaches the website', function () {
    $payload = animationPayload(['enabled' => true, 'type' => 'reveal', 'direction' => 'right_to_left', 'speed' => 1.5, 'delay' => 200, 'distance' => 80]);
    $payload['sections']['faq']['enabled'] = true;
    $payload['sections']['faq']['type'] = 'marquee';
    $payload['sections']['stats']['elements']['body'] = false;

    $this->actingAs($this->admin)->put(route('admin.cms.scroll-animation.update'), $payload)->assertRedirect();

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('scrollAnimation.type', 'reveal')
        ->where('scrollAnimation.direction', 'right_to_left')
        ->where('scrollAnimation.distance', 80)
        ->where('scrollAnimation.sections.faq.enabled', true)
        ->where('scrollAnimation.sections.faq.type', 'marquee')
        ->where('scrollAnimation.sections.stats.elements.body', false));
});

it('turns everything off globally', function () {
    $this->actingAs($this->admin)->put(route('admin.cms.scroll-animation.update'), animationPayload(['enabled' => false]))->assertRedirect();

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('scrollAnimation.enabled', false));
});

it('rejects values outside the allowed ranges', function () {
    $this->actingAs($this->admin)->put(route('admin.cms.scroll-animation.update'), animationPayload(['type' => 'spin', 'speed' => 9, 'distance' => 5000]))
        ->assertSessionHasErrors(['type', 'speed', 'distance']);
});

it('manages ticker messages and only sends active ones', function () {
    $this->actingAs($this->admin);

    $this->post(route('admin.cms.scroll-animation.messages.store'), ['text' => 'First', 'url' => '/contact', 'is_active' => true])->assertRedirect();
    $this->post(route('admin.cms.scroll-animation.messages.store'), ['text' => 'Second', 'is_active' => true])->assertRedirect();
    $this->post(route('admin.cms.scroll-animation.messages.store'), ['text' => 'Hidden', 'is_active' => false])->assertRedirect();
    $this->put(route('admin.cms.scroll-animation.update'), animationPayload(['ticker' => [...animationPayload()['ticker'], 'enabled' => true]]))->assertRedirect();

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('scrollAnimation.ticker.enabled', true)
        ->has('scrollAnimation.ticker.messages', 2)
        ->where('scrollAnimation.ticker.messages.0.text', 'First')
        ->where('scrollAnimation.ticker.messages.0.url', '/contact'));

    [$first, $second] = TickerMessage::query()->orderBy('id')->get();
    $this->put(route('admin.cms.scroll-animation.messages.reorder'), ['order' => [$second->id, $first->id]])->assertRedirect();
    $this->put(route('admin.cms.scroll-animation.messages.update', $first), ['text' => 'First edited', 'is_active' => true])->assertRedirect();

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('scrollAnimation.ticker.messages.0.text', 'Second')
        ->where('scrollAnimation.ticker.messages.1.text', 'First edited'));

    $this->delete(route('admin.cms.scroll-animation.messages.destroy', $second))->assertRedirect();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('scrollAnimation.ticker.messages', 1));
});

it('hides the ticker while it has no active messages', function () {
    $this->actingAs($this->admin)->put(route('admin.cms.scroll-animation.update'), animationPayload(['ticker' => [...animationPayload()['ticker'], 'enabled' => true]]))->assertRedirect();

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('scrollAnimation.ticker.enabled', false));
});

it('refuses ticker links that are not web addresses', function () {
    $this->actingAs($this->admin)->post(route('admin.cms.scroll-animation.messages.store'), ['text' => 'Bad', 'url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors('url');
    $this->post(route('admin.cms.scroll-animation.messages.store'), ['text' => 'Bad', 'url' => '//evil.example'])->assertSessionHasErrors('url');
});

it('builds the scrolling text band from admin data and shows it on the page', function () {
    $sanitizer = app(SectionSanitizer::class);
    $clean = $sanitizer->clean([[
        'id' => 'band-1', 'type' => 'text_band', 'enabled' => true,
        'data' => ['rows' => [['words' => "Study abroad\n<b>Direct</b> pathways", 'style' => 'bogus', 'direction' => 'left_to_right']], 'speed' => 99],
        'settings' => [],
    ]]);

    expect($clean[0]['data']['rows'][0]['words'])->toBe("Study abroad\nDirect pathways")
        ->and($clean[0]['data']['rows'][0]['style'])->toBe('alternate')
        ->and($clean[0]['data']['rows'][0]['direction'])->toBe('left_to_right')
        ->and($clean[0]['data']['speed'])->toBe(10);

    Page::create(['title' => 'Band', 'slug' => 'band', 'status' => PublishStatus::Published, 'visibility' => 'public', 'sections' => $clean]);
    $this->get('/band')->assertInertia(fn (Assert $page) => $page->where('sections.0.type', 'text_band')->where('sections.0.data.speed', 10));
});

it('keeps only safe text band appearance settings', function () {
    $data = app(SectionSanitizer::class)->clean([[
        'id' => 'band-2', 'type' => 'text_band', 'enabled' => true,
        'data' => ['text_color' => '#FF0000', 'overlay_color' => 'red;background:url(x)', 'motion' => 'auto', 'text_transform' => 'lowercase', 'font_size' => 999],
        'settings' => [],
    ]])[0]['data'];

    expect($data['text_color'])->toBe('#ff0000')
        ->and($data['overlay_color'])->toBe('')
        ->and($data['motion'])->toBe('auto')
        ->and($data['text_transform'])->toBe('lowercase')
        ->and($data['font_size'])->toBe(240)
        ->and($data['font_size_mobile'])->toBe(56)
        ->and($data['direction'])->toBe('rows');
});

it('accepts the letter by letter animation type', function () {
    $this->actingAs($this->admin)->put(route('admin.cms.scroll-animation.update'), animationPayload(['type' => 'letters']))->assertRedirect();

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('scrollAnimation.type', 'letters'));
});
