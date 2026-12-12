<?php

use App\Enums\PublishStatus;
use App\Enums\Role;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('saves a built-in page that keeps its reserved address', function () {
    $admin = $this->userWithRole(Role::SuperAdmin);
    $page = Page::forceCreate(['title' => 'Contact us', 'slug' => 'contact', 'system_key' => 'contact', 'status' => PublishStatus::Published, 'visibility' => 'public', 'sections' => []]);

    $this->actingAs($admin)->put(route('admin.pages.update', $page), [
        'title' => 'Contact us now',
        'slug' => 'contact',
        'status' => 'published',
        'visibility' => 'public',
        'sections' => [],
    ])->assertSessionHasNoErrors();

    expect($page->fresh()->title)->toBe('Contact us now')->and($page->fresh()->slug)->toBe('contact');
});

it('still rejects a reserved address on a normal page', function () {
    $admin = $this->userWithRole(Role::SuperAdmin);
    $page = Page::forceCreate(['title' => 'Mine', 'slug' => 'mine', 'status' => PublishStatus::Published, 'visibility' => 'public', 'sections' => []]);

    $this->actingAs($admin)->put(route('admin.pages.update', $page), [
        'title' => 'Mine',
        'slug' => 'contact',
        'status' => 'published',
        'visibility' => 'public',
        'sections' => [],
    ])->assertSessionHasErrors('slug');
});
