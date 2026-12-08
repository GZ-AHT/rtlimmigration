<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

it('saves a square profile photo, shows it to signed-in users and removes it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('avatar.store'), ['avatar' => UploadedFile::fake()->image('me.png', 900, 600)])
        ->assertSessionHasNoErrors();

    $path = $user->refresh()->avatar_path;
    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($path));

    expect([$width, $height])->toBe([400, 400])
        ->and($user->avatar)->toContain("/avatars/{$user->id}")
        ->and($user->toArray())->not->toHaveKey('avatar_path');

    $this->actingAs(User::factory()->create())->get(route('avatar.show', $user))->assertOk();

    $this->actingAs($user)->delete(route('avatar.destroy'));

    expect($user->refresh()->avatar)->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

it('refuses files that are not pictures and hides photos from guests', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('avatar.store'), ['avatar' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('avatar');

    auth()->logout();
    $this->get(route('avatar.show', $user))->assertRedirect(route('login'));
});
