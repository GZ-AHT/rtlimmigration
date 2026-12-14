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

    $this->patchJson(route('admin.media.update', $media), [
        'name' => 'Australia Visa Guide 2026',
        'alt' => 'Student checklist',
    ])->assertOk()->assertJson([
        'name' => 'Australia Visa Guide 2026.pdf',
        'alt' => 'Student checklist',
        'url' => Storage::disk('public')->url($originalPath),
    ]);

    expect($media->fresh()->path)->toBe($originalPath);
    Storage::disk('public')->assertExists($originalPath);
});

it('updates the stored file URL when rename_file is checked and avoids collisions', function () {
    $this->postJson(route('admin.media.store'), ['file' => realPdf('first.pdf')])->assertCreated();
    $first = Media::latest('id')->first();
    $oldFirstPath = $first->path;

    $this->patchJson(route('admin.media.update', $first), [
        'name' => 'Study Guide.pdf',
        'rename_file' => true,
    ])->assertOk();

    $first->refresh();
    expect($first->original_name)->toBe('Study Guide.pdf')
        ->and($first->path)->toEndWith('/study-guide.pdf');
    Storage::disk('public')->assertMissing($oldFirstPath);
    Storage::disk('public')->assertExists($first->path);

    $this->postJson(route('admin.media.store'), ['file' => realPdf('second.pdf')])->assertCreated();
    $second = Media::latest('id')->first();

    $this->patchJson(route('admin.media.update', $second), [
        'name' => 'Study Guide',
        'rename_file' => true,
    ])->assertOk();

    $second->refresh();
    expect($second->original_name)->toBe('Study Guide.pdf')
        ->and($second->path)->toEndWith('/study-guide-2.pdf');
    Storage::disk('public')->assertExists($second->path);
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
