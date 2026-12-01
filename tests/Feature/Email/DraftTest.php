<?php

use App\Enums\EmailAccountStatus;
use App\Enums\Role;
use App\Models\EmailAccount;
use App\Models\EmailDraft;
use App\Models\EmailMessage;
use App\Models\MailboxMessage;
use App\Support\Email\Imap\ImapConnector;
use App\Support\Email\InboxSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeImap;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake((string) config('documents.disk'));
    Mail::fake();
    Queue::fake();
    $this->imap = new FakeImap;
    app()->instance(ImapConnector::class, $this->imap);
    $this->account = EmailAccount::create([
        'email' => 'drafts@rtl.test', 'local_part' => 'drafts', 'domain' => 'rtl.test', 'password' => 'Secret-Pass-123',
        'status' => EmailAccountStatus::Active, 'on_server' => true,
    ]);
    $this->counselor = $this->userWithRole(Role::Counselor);
    $this->account->users()->attach($this->counselor->id, ['can_send' => true]);
});

it('saves a half-written email, lists it and opens it again', function () {
    $this->actingAs($this->counselor)
        ->post(route('counselor.email.drafts.save'), ['subject' => 'Later', 'to_email' => 'half@', 'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]])
        ->assertSessionHasNoErrors()->assertRedirect();

    $draft = EmailDraft::sole();

    $this->get(route('counselor.email.inbox', ['folder' => 'drafts']))
        ->assertInertia(fn (Assert $page) => $page->where('drafts.0.subject', 'Later')->where('counts.drafts', 1));
    $this->get(route('counselor.email.compose', ['draft' => $draft->id]))
        ->assertInertia(fn (Assert $page) => $page->where('prefill.to_email', 'half@')->where('prefill.saved', ['a.pdf']));
});

it('updates the same draft, keeping only the chosen attachments', function () {
    $this->actingAs($this->counselor)->post(route('counselor.email.drafts.save'), ['files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]]);
    $draft = EmailDraft::sole();
    $old = $draft->attachments[0]['path'];

    $this->post(route('counselor.email.drafts.save'), ['draft_id' => $draft->id, 'subject' => 'Again', 'draft_keep' => [0]])->assertSessionHasNoErrors();
    $kept = EmailDraft::sole()->attachments[0]['path'];
    Storage::disk((string) config('documents.disk'))->assertExists($kept)->assertMissing($old);

    $this->post(route('counselor.email.drafts.save'), ['draft_id' => $draft->id]);
    expect(EmailDraft::sole()->attachments)->toBeNull();
});

it('sends a draft with its attachments and then removes it', function () {
    $this->actingAs($this->counselor)->post(route('counselor.email.drafts.save'), ['files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]]);

    $this->post(route('counselor.email.send'), ['draft_id' => EmailDraft::sole()->id, 'draft_keep' => [0], 'to_email' => 'a@b.test', 'subject' => 'Done', 'body' => 'Hi'])
        ->assertSessionHasNoErrors();

    $sent = EmailMessage::sole();
    expect(EmailDraft::count())->toBe(0)->and($sent->attachments[0]['name'])->toBe('a.pdf');
    Storage::disk((string) config('documents.disk'))->assertExists($sent->attachments[0]['path']);
});

it('keeps drafts private', function () {
    $this->actingAs($this->counselor)->post(route('counselor.email.drafts.save'), ['subject' => 'Mine']);
    $id = EmailDraft::sole()->id;

    $this->actingAs($this->userWithRole(Role::SuperAdmin));
    $this->get(route('admin.email.compose', ['draft' => $id]))->assertNotFound();
    $this->post(route('admin.email.drafts.save'), ['draft_id' => $id])->assertNotFound();
    $this->delete(route('admin.email.drafts.destroy', $id))->assertNotFound();

    $this->actingAs($this->counselor)->delete(route('counselor.email.drafts.destroy', $id))->assertRedirect();
    expect(EmailDraft::count())->toBe(0);
});

it('finishes a webmail draft: everything carries over and the webmail copy goes to Trash', function () {
    $this->imap->put('INBOX.Drafts', ['subject' => 'From webmail', 'to' => ['a@b.test', 'c@b.test'], 'bcc' => ['hidden@b.test'], 'text' => 'Written there']);
    app(InboxSync::class)->sync($this->account);
    $webmail = MailboxMessage::sole();

    $this->actingAs($this->counselor)->get(route('counselor.email.compose', ['inbox' => $webmail->id, 'mode' => 'draft']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('prefill.to_email', 'a@b.test')->where('prefill.cc', 'c@b.test')->where('prefill.bcc', 'hidden@b.test')
            ->where('prefill.subject', 'From webmail')->where('prefill.body', 'Written there')->where('prefill.source_inbox', $webmail->id));

    $this->post(route('counselor.email.send'), ['source_inbox' => $webmail->id, 'to_email' => 'a@b.test', 'subject' => 'From webmail', 'body' => 'Done'])
        ->assertSessionHasNoErrors();

    expect($this->imap->store['INBOX.Drafts'])->toBeEmpty()
        ->and($this->imap->store['INBOX.Trash'])->toHaveCount(1)
        ->and($webmail->refresh()->folder)->toBe('trash');
});

it('keeps a webmail draft in Drafts when an older copy with the same Message-ID is in Trash', function () {
    $this->imap->put('INBOX.Drafts', ['message_id' => 'same@x.test', 'subject' => 'Current']);
    $this->imap->put('INBOX.Trash', ['message_id' => 'same@x.test', 'subject' => 'Older']);

    app(InboxSync::class)->sync($this->account);
    app(InboxSync::class)->sync($this->account);

    expect(MailboxMessage::pluck('folder', 'subject')->all())->toBe(['Current' => 'drafts', 'Older' => 'trash']);
});
