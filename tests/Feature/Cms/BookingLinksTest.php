<?php

use App\Models\Page;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\WebsiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

/* "Book a consultation" opens the video consultation popup (#book-consultation). */

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->seed([SettingsSeeder::class, ReferenceDataSeeder::class, WebsiteContentSeeder::class]);
});

it('moves existing Book a consultation buttons from the contact page to the booking popup', function () {
    $page = Page::where('slug', 'student-visa')->firstOrFail();
    $sections = $page->sections;
    $sections[0]['data']['button'] = ['label' => 'Book a consultation', 'url' => '/contact'];
    $page->update(['sections' => $sections]);

    $this->seed(WebsiteContentSeeder::class);

    $sections = $page->fresh()->sections;

    expect($sections[0]['data']['button']['url'])->toBe('#book-consultation')
        // Other buttons keep opening the Contact page.
        ->and($sections[1]['data']['link'])->toEqual(['label' => 'Talk to an adviser', 'url' => '/contact']);
});

it('uses the booking popup for the footer button by default', function () {
    $this->get('/student-visa')->assertInertia(fn ($page) => $page->where('site.footer.cta_button.url', '#book-consultation'));
});

it('shows the footer highlight banner with its default text', function () {
    $this->get('/student-visa')->assertInertia(fn ($page) => $page
        ->where('site.footer.show_banner', true)
        ->where('site.footer.banner_title', 'Your bridge to study, work and life abroad.')
        ->where('siteMedia.footer_banner', null));
});
