<?php

use App\Actions\Chat\PortalMessaging;
use App\Enums\Role;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Student;
use App\Notifications\ChatMessageReceived;
use App\Support\Chat\FloatingChat;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(ReferenceDataSeeder::class);
    $this->counselor = $this->userWithRole(Role::Counselor);
    $this->student = Student::factory()->create(['counselor_id' => $this->counselor->id]);
    $this->messaging = app(PortalMessaging::class);
    $this->thread = $this->messaging->threadFor($this->student);
    // threadFor() leaves a partial user on the model; sign in with a complete one.
    $this->student = $this->student->fresh();
});

function say(ChatConversation $thread, $user, string $type, string $body): ChatMessage
{
    return app(PortalMessaging::class)->post($thread, $user, $type, $body);
}

it('shows the student the unread count from staff and clears it when the widget opens the thread', function () {
    say($this->thread, $this->counselor, ChatMessage::STAFF, 'Hello');
    say($this->thread, $this->counselor, ChatMessage::STAFF, 'Send your passport');

    $this->actingAs($this->student->user)->get(route('portal.dashboard'))
        ->assertInertia(fn (Assert $p) => $p->where('floatingChat.mode', 'student')->where('floatingChat.unread', 2));

    $this->actingAs($this->student->user)->getJson(route('portal.chat.widget', ['summary' => 1]))->assertOk()->assertJsonPath('unread', 2);

    $this->actingAs($this->student->user)->getJson(route('portal.chat.widget'))
        ->assertOk()
        ->assertJsonCount(2, 'thread.messages')
        ->assertJsonPath('can_reply', true);

    // Read in the widget: the badge and the full page agree.
    $this->actingAs($this->student->user)->getJson(route('portal.chat.widget', ['summary' => 1]))->assertJsonPath('unread', 0);
    $this->actingAs($this->student->user)->get(route('portal.chat'))->assertInertia(fn (Assert $p) => $p->where('thread.unread', 0));
});

it('counts staff unread the same way as the Live Chat page and drops it once read', function () {
    say($this->thread, $this->student->user, ChatMessage::STUDENT, 'When is my interview?');
    $other = Student::factory()->create(['counselor_id' => $this->userWithRole(Role::Counselor)->id]);
    say($this->messaging->threadFor($other), $other->fresh()->user, ChatMessage::STUDENT, 'Not for this counselor');

    $summary = $this->actingAs($this->counselor)->getJson(route('counselor.chat.widget'))->assertOk();
    $summary->assertJsonPath('unread', 1)->assertJsonCount(1, 'conversations')
        ->assertJsonPath('conversations.0.id', $this->thread->id)
        ->assertJsonPath('conversations.0.unread_count', 1);

    $this->actingAs($this->counselor)->get(route('counselor.chat.portal'))
        ->assertInertia(fn (Assert $p) => $p->where('conversations.data.0.unread_count', 1));

    $this->actingAs($this->counselor)->getJson(route('counselor.chat.widget.thread', $this->thread))
        ->assertOk()->assertJsonPath('can_reply', true)->assertJsonCount(1, 'thread.messages');

    $this->actingAs($this->counselor)->getJson(route('counselor.chat.widget'))->assertJsonPath('unread', 0);
    $this->actingAs($this->counselor)->get(route('counselor.chat.portal'))
        ->assertInertia(fn (Assert $p) => $p->where('conversations.data.0.unread_count', 0));
});

it('never lets staff open a conversation they cannot see', function () {
    $other = Student::factory()->create(['counselor_id' => $this->userWithRole(Role::Counselor)->id]);
    $theirs = $this->messaging->threadFor($other);
    say($theirs, $other->fresh()->user, ChatMessage::STUDENT, 'Private');

    $this->actingAs($this->counselor)->getJson(route('counselor.chat.widget.thread', $theirs))->assertForbidden();
    $this->actingAs($this->student->user)->getJson(route('portal.chat.widget'))->assertOk()->assertJsonCount(0, 'thread.messages');
});

it('clears the bell notification when the conversation is read in the widget', function () {
    say($this->thread, $this->student->user, ChatMessage::STUDENT, 'Hello counselor');
    expect($this->counselor->unreadNotifications()->where('type', ChatMessageReceived::class)->count())->toBe(1);

    $this->actingAs($this->counselor)->getJson(route('counselor.chat.widget.thread', $this->thread))->assertOk();

    expect($this->counselor->unreadNotifications()->where('type', ChatMessageReceived::class)->count())->toBe(0);
});

it('is on by default for the three dashboards and off for areas without chat', function () {
    $admin = $this->userWithRole(Role::SuperAdmin);
    $accounts = $this->userWithRole(Role::Accounts);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertInertia(fn (Assert $p) => $p->where('floatingChat.mode', 'staff'));
    $this->actingAs($this->counselor)->get(route('counselor.dashboard'))->assertInertia(fn (Assert $p) => $p->where('floatingChat.mode', 'staff'));
    $this->actingAs($accounts)->get(route('accounts.dashboard'))->assertInertia(fn (Assert $p) => $p->where('floatingChat', null));
});

it('is switched off everywhere by the admin setting while the sidebar chat keeps working', function () {
    $admin = $this->userWithRole(Role::SuperAdmin);

    $this->actingAs($admin)->put(route('admin.chat.widget-settings.update'), ['enabled' => false, 'side' => 'right', 'x' => 12, 'y' => 36])->assertRedirect();
    expect(app(FloatingChat::class)->enabled())->toBeFalse();

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertInertia(fn (Assert $p) => $p->where('floatingChat', null));
    $this->actingAs($this->counselor)->get(route('counselor.dashboard'))->assertInertia(fn (Assert $p) => $p->where('floatingChat', null));
    $this->actingAs($this->student->user)->get(route('portal.dashboard'))->assertInertia(fn (Assert $p) => $p->where('floatingChat', null));
    $this->actingAs($this->counselor)->getJson(route('counselor.chat.widget'))->assertNotFound();
    $this->actingAs($this->student->user)->getJson(route('portal.chat.widget'))->assertNotFound();

    // The sidebar pages are untouched.
    $this->actingAs($this->counselor)->get(route('counselor.chat.portal'))->assertOk();
    $this->actingAs($this->student->user)->get(route('portal.chat'))->assertOk();

    $this->actingAs($admin)->put(route('admin.chat.widget-settings.update'), ['enabled' => true, 'side' => 'right', 'x' => 12, 'y' => 36])->assertRedirect();
    $this->actingAs($this->counselor)->get(route('counselor.dashboard'))->assertInertia(fn (Assert $p) => $p->where('floatingChat.mode', 'staff'));
});

it('lets only people who manage chat change the setting', function () {
    $this->actingAs($this->counselor)->get(route('admin.chat.widget-settings'))->assertForbidden();
    $this->actingAs($this->student->user)->put(route('admin.chat.widget-settings.update'), ['enabled' => false, 'side' => 'right', 'x' => 12, 'y' => 36])->assertForbidden();
    expect(app(FloatingChat::class)->enabled())->toBeTrue();

    $this->actingAs($this->userWithRole(Role::SuperAdmin))->get(route('admin.chat.widget-settings'))
        ->assertOk()->assertInertia(fn (Assert $p) => $p->component('admin/chat/Widget')->where('enabled', true));
});

it('lets the admin move the button and every dashboard follows', function () {
    $admin = $this->userWithRole(Role::SuperAdmin);

    $this->actingAs($this->counselor)->get(route('counselor.dashboard'))
        ->assertInertia(fn (Assert $p) => $p->where('floatingChat.position', ['side' => 'right', 'x' => 12, 'y' => 36]));

    $this->actingAs($admin)->put(route('admin.chat.widget-settings.update'), ['enabled' => true, 'side' => 'left', 'x' => 40, 'y' => 120])->assertRedirect();

    $this->actingAs($this->counselor)->get(route('counselor.dashboard'))
        ->assertInertia(fn (Assert $p) => $p->where('floatingChat.position', ['side' => 'left', 'x' => 40, 'y' => 120]));
    $this->actingAs($this->student->user)->get(route('portal.dashboard'))
        ->assertInertia(fn (Assert $p) => $p->where('floatingChat.position.side', 'left'));

    $this->actingAs($admin)->put(route('admin.chat.widget-settings.update'), ['enabled' => true, 'side' => 'top', 'x' => 999, 'y' => -1])
        ->assertSessionHasErrors(['side', 'x', 'y']);
    expect(app(FloatingChat::class)->position())->toBe(['side' => 'left', 'x' => 40, 'y' => 120]);
});
