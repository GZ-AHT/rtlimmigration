<?php

use App\Enums\Role;
use App\Models\EmailMessage;
use App\Models\User;
use App\Support\Email\SignatureDesigns;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/* Formatted email signatures: ready-made templates, own text and pictures. */

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    Queue::fake();
    $this->seed([SettingsSeeder::class, ReferenceDataSeeder::class]);
    $this->user = $this->userWithRole(Role::Accounts);
    $this->actingAs($this->user);
});

function signatureFields(array $overrides = []): array
{
    return [
        'name' => 'Robaba Tasmia', 'job_title' => 'Manager', 'company' => 'RTL Immigration & Visa Advisory',
        'phones' => '+8809617-100500', 'email' => 'robaba@rtl.test', 'website' => 'rtlimmigration.com',
        'locations' => [['label' => 'BD', 'address' => 'Gulshan 1, Dhaka']], 'photo' => null,
        ...$overrides,
    ];
}

function uploadSignaturePhoto(): string
{
    return test()->postJson(route('accounts.email.signature.image'), ['image' => UploadedFile::fake()->image('me.jpg', 400, 400)])
        ->assertOk()->json('path');
}

it('saves each template with the photo and keeps its fields for editing', function (string $template) {
    $path = uploadSignaturePhoto();
    Storage::disk('public')->assertExists($path);

    $this->put(route('accounts.email.signature'), ['format' => 'template', 'template' => $template, 'fields' => signatureFields(['photo' => $path])])
        ->assertSessionHasNoErrors();

    $signature = User::find($this->user->id)->emailSignature;

    expect($signature->format)->toBe('template')
        ->and($signature->design['template'])->toBe($template)
        ->and($signature->design['fields']['photo'])->toBe($path)
        ->and($signature->html())->toContain('Robaba Tasmia</strong>', 'RTL Immigration &amp; Visa Advisory', 'Gulshan 1, Dhaka', 'href="https://rtlimmigration.com"')
        ->and(str_contains($signature->html(), $path))->toBe(SignatureDesigns::TEMPLATES[$template]['photo']);

    $this->get(route('accounts.email.index'))->assertInertia(fn (Assert $page) => $page
        ->where('signature.format', 'template')
        ->where('signature.design.fields.name', 'Robaba Tasmia')
        ->has('signatureOptions.templates', 4));
})->with(array_keys(SignatureDesigns::TEMPLATES));

it('escapes what is typed into a template', function () {
    $html = $this->postJson(route('accounts.email.signature.preview'), ['template' => 'photo', 'fields' => signatureFields(['name' => '<script>alert(1)</script>', 'email' => 'a"onmouseover="x'])])
        ->assertOk()->json('html');

    expect($html)->not->toContain('<script>', '"onmouseover="')->toContain('&lt;script&gt;');
});

it('only accepts the user’s own uploaded photo', function (string $path) {
    Storage::disk('public')->put('email-signatures/999999/abc.jpg', 'x');
    Storage::disk('public')->put('media/site/abc.jpg', 'x');

    $this->put(route('accounts.email.signature'), ['format' => 'template', 'template' => 'photo', 'fields' => signatureFields(['photo' => $path])])
        ->assertSessionHasErrors('fields.photo');
})->with(['email-signatures/999999/abc.jpg', 'media/site/abc.jpg', 'https://tracker.test/pixel.jpg']);

it('refuses files that are not small JPG or PNG pictures', function (UploadedFile $file) {
    $this->postJson(route('accounts.email.signature.image'), ['image' => $file])->assertJsonValidationErrors('image');
})->with([
    'svg' => fn () => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml'),
    'pdf' => fn () => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf'),
    'too big' => fn () => UploadedFile::fake()->image('x.jpg')->size(3000),
]);

it('keeps bold text and pictures in a hand-written signature but removes unsafe markup', function () {
    $this->put(route('accounts.email.signature'), ['format' => 'rich', 'body' => '<p><strong>Robaba</strong> <a href="javascript:alert(1)">x</a></p><p onclick="x()"><img src="https://rtl.test/a.jpg" width="180" onerror="x()"></p><script>x()</script>'])
        ->assertSessionHasNoErrors();

    expect(User::find($this->user->id)->emailSignature->body)
        ->toContain('<strong>Robaba</strong>', 'https://rtl.test/a.jpg', 'width="180"')
        ->not->toContain('javascript:', 'onclick', 'onerror', '<script');
});

it('keeps blank lines in a hand-written signature', function () {
    $this->put(route('accounts.email.signature'), ['format' => 'rich', 'body' => '<p>Regards,</p><p></p><p>Robaba</p>']);

    expect(User::find($this->user->id)->emailSignature->body)->toContain('<p style="margin:0 0 4px"><br');
});

it('removes the signature when the editor is left empty', function () {
    $this->put(route('accounts.email.signature'), ['format' => 'rich', 'body' => '<p>Hi</p>']);
    $this->put(route('accounts.email.signature'), ['format' => 'rich', 'body' => '<p></p>'])->assertSessionHasNoErrors();

    expect(User::find($this->user->id)->emailSignature)->toBeNull();
});

it('adds the formatted signature to a sent email, and still escapes a plain text one', function () {
    $send = fn () => $this->post(route('accounts.email.send'), ['to_email' => 'rafi@example.test', 'subject' => 'Hi', 'body' => 'Hello.', 'include_signature' => true])
        ->assertSessionHasNoErrors();

    $this->put(route('accounts.email.signature'), ['format' => 'template', 'template' => 'photo', 'fields' => signatureFields()]);
    $send();
    expect(EmailMessage::latest('id')->first()->body)->toContain('<table role="presentation"', 'Robaba Tasmia</strong>');

    $this->put(route('accounts.email.signature'), ['body' => "Team <b>\nAccounts"]);
    $this->actingAs(User::find($this->user->id));
    $send();
    expect(EmailMessage::latest('id')->first()->body)->toContain("Team &lt;b&gt;<br>\nAccounts");
});
