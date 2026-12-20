<?php

use App\Enums\Role;
use App\Models\Media;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(ReferenceDataSeeder::class);
    Storage::fake('public');
    $this->actingAs($this->userWithRole(Role::SuperAdmin));
});

function realPdf(string $name = 'guide.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF");
}

it('stores a PDF as a document with a link', function () {
    $this->postJson(route('admin.media.store'), ['file' => realPdf()])
        ->assertCreated()
        ->assertJson(['kind' => 'document', 'name' => 'guide.pdf', 'width' => null]);

    Storage::disk('public')->assertExists(Media::sole()->path);
});

it('refuses a file that only has a PDF name', function () {
    // A real upload object: fake files take their type from the name, not the contents.
    $path = tempnam(sys_get_temp_dir(), 'pdf');
    file_put_contents($path, '<html><script>alert(1)</script></html>');
    $fake = new UploadedFile($path, 'page.pdf', 'application/pdf', null, true);

    $this->postJson(route('admin.media.store'), ['file' => $fake])->assertJsonValidationErrors('file');

    expect(Media::count())->toBe(0);
});

it('keeps PDF files out of the image and video pickers', function () {
    $this->postJson(route('admin.media.store'), ['file' => realPdf()])->assertCreated();
    $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->image('photo.jpg')])->assertCreated();

    $names = fn (string $kind) => array_column($this->getJson(route('admin.media.index', ['kind' => $kind]))->json('data'), 'name');

    expect($names('image'))->toBe(['photo.jpg'])
        ->and($names('video'))->toBe([])
        ->and($names('document'))->toBe(['guide.pdf']);
});

it('renames a PDF display name while preserving its extension and link', function () {
    $this->postJson(route('admin.media.store'), ['file' => realPdf('scan_01.pdf')])->assertCreated();
    $media = Media::sole();
    $originalPath = $media->path;
    $originalUrl = $media->url();

    expect($originalUrl)->toEndWith('/media/scan-01.pdf')
        ->and($originalUrl)->not->toContain('/storage/media/');

    $this->patchJson(route('admin.media.update', $media), [
        'name' => 'Australia Visa Guide 2026',
        'alt' => 'Student checklist',
    ])->assertOk()->assertJson([
        'name' => 'Australia Visa Guide 2026.pdf',
        'alt' => 'Student checklist',
        'url' => $originalUrl,
    ]);

    expect($media->fresh()->path)->toBe($originalPath);
    Storage::disk('public')->assertExists($originalPath);
});

it('updates the clean media URL when rename_file is checked without changing storage path', function () {
    $this->postJson(route('admin.media.store'), ['file' => realPdf('first.pdf')])->assertCreated();
    $first = Media::latest('id')->first();
    $oldFirstPath = $first->path;

    $this->patchJson(route('admin.media.update', $first), [
        'name' => 'Study Guide.pdf',
        'rename_file' => true,
    ])->assertOk();

    $first->refresh();
    expect($first->original_name)->toBe('Study Guide.pdf')
        ->and($first->slug)->toBe('study-guide.pdf')
        ->and($first->url())->toEndWith('/media/study-guide.pdf')
        ->and($first->path)->toBe($oldFirstPath);
    Storage::disk('public')->assertExists($first->path);

    $this->postJson(route('admin.media.store'), ['file' => realPdf('second.pdf')])->assertCreated();
    $second = Media::latest('id')->first();

    $this->patchJson(route('admin.media.update', $second), [
        'name' => 'Study Guide',
        'rename_file' => true,
    ])->assertOk();

    $second->refresh();
    expect($second->original_name)->toBe('Study Guide.pdf')
        ->and($second->slug)->toBe('study-guide-2.pdf')
        ->and($second->url())->toEndWith('/media/study-guide-2.pdf');
    Storage::disk('public')->assertExists($second->path);
});

it('serves media via clean URLs and redirects legacy storage links without exposing direct paths', function () {
    $this->postJson(route('admin.media.store'), ['file' => realPdf('Brochure 2026.pdf')])->assertCreated();
    $media = Media::sole();

    $response = $this->get('/media/'.$media->slug);
    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $viewer = $this->withHeaders([
        'Accept' => 'text/html,application/xhtml+xml',
        'Sec-Fetch-Dest' => 'document',
    ])->get('/media/'.$media->slug);
    $viewer->assertOk()
        ->assertSee('<link rel="icon"', false)
        ->assertSee('?raw=1', false);

    $this->withHeaders([
        'Accept' => 'text/html,application/xhtml+xml',
        'Sec-Fetch-Dest' => 'document',
    ])->get('/media/'.$media->slug.'?raw=1')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $legacySubpath = substr($media->path, strlen('media/'));
    $this->get('/storage/media/'.$legacySubpath)
        ->assertRedirect($media->url())
        ->assertStatus(301);

    $this->get('/storage/media/2026/12/non-existent.pdf')->assertNotFound();
    $this->get('/storage/media/../.env')->assertNotFound();
});

it('refuses an empty or extension-only media name on rename', function () {
    $this->postJson(route('admin.media.store'), ['file' => realPdf('guide.pdf')])->assertCreated();
    $media = Media::sole();

    $this->patchJson(route('admin.media.update', $media), ['name' => '   '])
        ->assertJsonValidationErrors('name');

    $this->patchJson(route('admin.media.update', $media), ['name' => '.pdf'])
        ->assertJsonValidationErrors('name');

    expect($media->fresh()->original_name)->toBe('guide.pdf');
});
