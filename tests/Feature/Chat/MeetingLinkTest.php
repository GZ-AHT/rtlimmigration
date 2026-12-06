<?php

use App\Actions\Chat\PortalMessaging;
use App\Enums\Role;
use App\Models\Student;
use App\Support\Chat\MeetingLink;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(ReferenceDataSeeder::class);
    $this->counselor = $this->userWithRole(Role::Counselor);
    $this->student = Student::factory()->create(['counselor_id' => $this->counselor->id]);
    $this->thread = app(PortalMessaging::class)->threadFor($this->student);
    $this->student = $this->student->fresh();
});

it('accepts only https Zoom and Google Meet links', function (string $link, bool $ok) {
    expect(MeetingLink::normalize($link) !== null)->toBe($ok);
})->with([
    ['https://zoom.us/j/123456789?pwd=abc', true],
    ['https://us02web.zoom.us/j/123456789', true],
    ['https://meet.google.com/abc-defg-hij', true],
    ['http://zoom.us/j/123456789', false],
    ['https://zoom.us.evil.com/j/123456789', false],
    ['https://evilzoom.us/j/123456789', false],
    ['https://meet.google.com.evil.com/abc-defg-hij', false],
    ['https://user:pass@zoom.us/j/123456789', false],
    ['https://zoom.us/', false],
    ['javascript:alert(1)', false],
    ['https://example.com/meeting', false],
    ['https://zoom.us/j/1 23', false],
]);

it('lets the counselor save, show and clear the meeting link', function () {
    $this->actingAs($this->counselor)->patch(route('counselor.chat.update', $this->thread), ['meeting_link' => ' https://meet.google.com/abc-defg-hij '])->assertRedirect();
    expect($this->thread->fresh()->meeting_link)->toBe('https://meet.google.com/abc-defg-hij');

    $this->actingAs($this->counselor)->get(route('counselor.chat.show', $this->thread))
        ->assertInertia(fn (Assert $p) => $p->where('conversation.meeting_link', 'https://meet.google.com/abc-defg-hij'));

    $this->actingAs($this->counselor)->patch(route('counselor.chat.update', $this->thread), ['meeting_link' => null])->assertRedirect();
    expect($this->thread->fresh()->meeting_link)->toBeNull();
});

it('refuses links that are not Zoom or Google Meet', function () {
    $this->actingAs($this->counselor)->patch(route('counselor.chat.update', $this->thread), ['meeting_link' => 'https://example.com/call'])
        ->assertSessionHasErrors('meeting_link');
    expect($this->thread->fresh()->meeting_link)->toBeNull();
});

it('keeps the link away from students and from counselors who cannot see the chat', function () {
    $this->actingAs($this->student->user)->patch(route('counselor.chat.update', $this->thread), ['meeting_link' => 'https://zoom.us/j/123456789'])->assertForbidden();
    $this->actingAs($this->userWithRole(Role::Counselor))->patch(route('counselor.chat.update', $this->thread), ['meeting_link' => 'https://zoom.us/j/123456789'])->assertForbidden();
    expect($this->thread->fresh()->meeting_link)->toBeNull();
});

it('lets an admin set it too and sends it as a normal chat message the student receives', function () {
    $admin = $this->userWithRole(Role::SuperAdmin);
    $this->actingAs($admin)->patch(route('admin.chat.update', $this->thread), ['meeting_link' => 'https://zoom.us/j/123456789'])->assertRedirect();
    expect($this->thread->fresh()->meeting_link)->toBe('https://zoom.us/j/123456789');

    $this->actingAs($admin)->postJson(route('admin.chat.messages.store', $this->thread), ['body' => 'Join our meeting: https://zoom.us/j/123456789'])->assertCreated();

    $this->actingAs($this->student->user)->getJson(route('portal.chat.widget'))
        ->assertOk()->assertJsonPath('thread.messages.0.body', 'Join our meeting: https://zoom.us/j/123456789');
});
