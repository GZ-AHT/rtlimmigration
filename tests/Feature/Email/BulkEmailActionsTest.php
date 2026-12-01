<?php

use App\Enums\EmailAccountStatus;
use App\Enums\EmailMessageStatus;
use App\Enums\Role;
use App\Models\EmailAccount;
use App\Models\EmailDraft;
use App\Models\EmailMessage;
use App\Models\MailboxMessage;
use App\Support\Email\Imap\ImapConnector;
use App\Support\Email\InboxSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\FakeImap;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake((string) config('documents.disk'));
    $this->imap = new FakeImap;
    app()->instance(ImapConnector::class, $this->imap);
    $this->account = EmailAccount::create([
        'email' => 'bulk@rtl.test', 'local_part' => 'bulk', 'domain' => 'rtl.test', 'password' => 'Secret-Pass-123',
        'status' => EmailAccountStatus::Active, 'on_server' => true,
    ]);
    $this->counselor = $this->userWithRole(Role::Counselor);
    $this->account->users()->attach($this->counselor->id, ['can_send' => true]);
});

function syncedInbox(FakeImap $imap, EmailAccount $account, string ...$subjects): array
{
    foreach ($subjects as $subject) {
        $imap->put('INBOX', ['subject' => $subject]);
    }

    app(InboxSync::class)->sync($account);

    return MailboxMessage::orderBy('id')->pluck('id')->all();
}

it('moves the ticked emails to Trash over one connection, then deletes them for good', function () {
    $ids = syncedInbox($this->imap, $this->account, 'One', 'Two', 'Keep');
    $before = $this->imap->connects;

    $this->actingAs($this->counselor)->post(route('counselor.email.inbox.bulk'), ['action' => 'delete', 'ids' => [$ids[0], $ids[1]]])->assertRedirect();

    expect($this->imap->connects - $before)->toBe(1)
        ->and($this->imap->store['INBOX'])->toHaveCount(1)
        ->and($this->imap->store['INBOX.Trash'])->toHaveCount(2);

    // A repeated "move to Trash" must never turn into a permanent delete.
    $this->post(route('counselor.email.inbox.bulk'), ['action' => 'delete', 'ids' => [$ids[0]]]);
    expect($this->imap->store['INBOX.Trash'])->toHaveCount(2);

    $this->post(route('counselor.email.inbox.bulk'), ['action' => 'restore', 'ids' => [$ids[0]]]);
    $this->post(route('counselor.email.inbox.bulk'), ['action' => 'delete_forever', 'ids' => $ids]);

    expect($this->imap->store['INBOX.Trash'])->toBeEmpty()
        ->and($this->imap->store['INBOX'])->toHaveCount(2)
        ->and(MailboxMessage::count())->toBe(2);
});

it('leaves other mailboxes alone', function () {
    $ids = syncedInbox($this->imap, $this->account, 'Private');
    $stranger = $this->userWithRole(Role::Counselor);

    $this->actingAs($stranger)->post(route('counselor.email.inbox.bulk'), ['action' => 'delete', 'ids' => $ids]);

    expect($this->imap->store['INBOX'])->toHaveCount(1)->and(MailboxMessage::sole()->folder)->toBe('inbox');
});

it('changes nothing when the mail server cannot be reached', function () {
    $ids = syncedInbox($this->imap, $this->account, 'Stay');
    $this->imap->fail = true;

    $this->actingAs($this->counselor)->post(route('counselor.email.inbox.bulk'), ['action' => 'delete', 'ids' => $ids])->assertRedirect();

    expect(MailboxMessage::sole()->folder)->toBe('inbox');
});

it('removes and restores only your own sent emails, never ones still waiting to send', function () {
    $make = fn (int $by, EmailMessageStatus $status) => EmailMessage::forceCreate([
        'uuid' => (string) Str::uuid(), 'sent_by' => $by, 'from_email' => 'bulk@rtl.test', 'to_email' => 'a@b.test',
        'subject' => 'S', 'body' => 'B', 'status' => $status,
    ])->id;
    $sent = $make($this->counselor->id, EmailMessageStatus::Sent);
    $queued = $make($this->counselor->id, EmailMessageStatus::Queued);
    $other = $make($this->userWithRole(Role::Counselor)->id, EmailMessageStatus::Sent);

    $this->actingAs($this->counselor)->post(route('counselor.email.messages.bulk'), ['action' => 'delete', 'ids' => [$sent, $queued, $other]]);
    expect(EmailMessage::whereNotNull('trashed_at')->pluck('id')->all())->toBe([$sent]);

    $this->post(route('counselor.email.messages.bulk'), ['action' => 'restore', 'ids' => [$sent]]);
    expect(EmailMessage::whereNotNull('trashed_at')->count())->toBe(0);
});

it('deletes only your own ticked drafts', function () {
    $mine = EmailDraft::create(['user_id' => $this->counselor->id, 'data' => []]);
    $theirs = EmailDraft::create(['user_id' => $this->userWithRole(Role::Counselor)->id, 'data' => []]);

    $this->actingAs($this->counselor)->post(route('counselor.email.drafts.bulk'), ['ids' => [$mine->id, $theirs->id]])->assertRedirect();

    expect(EmailDraft::pluck('id')->all())->toBe([$theirs->id]);
});
