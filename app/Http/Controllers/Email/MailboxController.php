<?php

namespace App\Http\Controllers\Email;

use App\Enums\EmailMessageStatus;
use App\Http\Controllers\Concerns\ResolvesAreaRoutes;
use App\Http\Controllers\Controller;
use App\Models\EmailAccount;
use App\Models\EmailDraft;
use App\Models\EmailMessage;
use App\Models\MailboxMessage;
use App\Support\Email\CpanelClient;
use App\Support\Email\CpanelException;
use App\Support\Email\EmailSettings;
use App\Support\Email\SignatureDesigns;
use App\Support\Presenters\EmailPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "My email" for staff (REQ §19.1, §3): the mailboxes assigned to them,
 * one-click webmail sign-in, their signature and what they sent from here.
 */
class MailboxController extends Controller
{
    use ResolvesAreaRoutes;

    /** cPanel's Roundcube, opened directly instead of the webmail app chooser. */
    public const ROUNDCUBE_PATH = '/3rdparty/roundcube/';

    public function index(Request $request, EmailSettings $settings): Response
    {
        $user = $request->user();
        $view = $request->validate(['view' => ['nullable', 'in:sent,trash']])['view'] ?? 'sent';
        $mine = fn () => EmailMessage::query()->where('sent_by', $user->id);

        $accounts = $user->emailAccounts()->orderBy('email')->get()->map(fn (EmailAccount $a) => [
            ...EmailPresenter::account($a),
            'can_send' => (bool) $a->getRelationValue('pivot')?->getAttribute('can_send') && $a->canSendSmtp(),
            'webmail_url' => $a->on_server && $a->isActive() ? $this->areaRoute($request, 'email.webmail', $a) : null,
        ]);

        return Inertia::render('email/Index', [
            'accounts' => $accounts,
            'webmailReady' => $settings->cpanelConfigured(),
            // For setting up a phone or desktop mail app. Passwords come from an admin, never from here.
            'servers' => $accounts->isNotEmpty() && $settings->imap()['host'] !== '' ? ['imap' => $settings->imap(), 'smtp' => $settings->smtp()] : null,
            'signature' => [
                'format' => $user->emailSignature?->format,
                'body' => (string) $user->emailSignature?->body,
                'design' => $user->emailSignature?->design,
                'html' => (string) $user->emailSignature?->html(),
            ],
            'signatureOptions' => [
                'templates' => collect(SignatureDesigns::TEMPLATES)->map(fn (array $t, string $key) => ['key' => $key, ...$t])->values(),
                'defaults' => SignatureDesigns::defaults($user),
                'photoUrl' => SignatureDesigns::photoUrl($user->emailSignature?->design['fields']['photo'] ?? null),
                'maxLocations' => SignatureDesigns::MAX_LOCATIONS,
            ],
            'view' => $view,
            'trashCount' => $mine()->whereNotNull('trashed_at')->count(),
            'sent' => $mine()->when($view === 'trash', fn ($q) => $q->whereNotNull('trashed_at'), fn ($q) => $q->whereNull('trashed_at'))
                ->with('recipient')->latest('id')->paginate(15)->withQueryString()->through(fn (EmailMessage $m) => EmailPresenter::message($m)),
            'folderCounts' => [
                'inbox_unread' => MailboxMessage::query()->visibleTo($user)->where('folder', 'inbox')->where('is_read', false)->count(),
                'drafts' => MailboxMessage::query()->visibleTo($user)->where('folder', 'drafts')->count() + EmailDraft::query()->where('user_id', $user->id)->count(),
                'spam' => MailboxMessage::query()->visibleTo($user)->where('folder', 'spam')->count(),
                'trash' => MailboxMessage::query()->visibleTo($user)->where('folder', 'trash')->count(),
            ],
            'urls' => [
                'inbox' => $this->areaRoute($request, 'email.inbox'),
                'sent' => $this->areaRoute($request, 'email.index'),
                'compose' => $this->areaRoute($request, 'email.compose'),
                'signature' => $this->areaRoute($request, 'email.signature'),
                'signaturePreview' => $this->areaRoute($request, 'email.signature.preview'),
                'signatureImage' => $this->areaRoute($request, 'email.signature.image'),
                'message' => $this->areaRoute($request, 'email.index'),
            ],
            'canManage' => $user->can('email.manage'),
            // Webmail opens with a plain form post into a new tab, outside Inertia, so it needs the token itself.
            'csrfToken' => csrf_token(),
        ]);
    }

    /**
     * Removes an email from "Sent from the system". Only the dashboard copy is
     * hidden (it can be restored); the delivery log, the person's history and
     * anything in the mailbox are untouched. Emails still waiting to send stay.
     */
    public function trash(Request $request, EmailMessage $message): RedirectResponse
    {
        abort_unless($message->sent_by === $request->user()->id, 403);

        if ($message->status === EmailMessageStatus::Queued) {
            $this->toast(['type' => 'error', 'message' => __('This email is still waiting to be sent.')]);

            return back();
        }

        $message->forceFill(['trashed_at' => now()])->save();
        activity('email')->causedBy($request->user())->withProperties(['message' => $message->uuid])->log('Removed an email from the sent list');
        $this->toast(['type' => 'success', 'message' => __('Email removed from your sent list. You can restore it from Deleted.')]);

        return back();
    }

    public function restore(Request $request, EmailMessage $message): RedirectResponse
    {
        abort_unless($message->sent_by === $request->user()->id, 403);

        $message->forceFill(['trashed_at' => null])->save();
        activity('email')->causedBy($request->user())->withProperties(['message' => $message->uuid])->log('Restored an email to the sent list');
        $this->toast(['type' => 'success', 'message' => __('Email restored to your sent list.')]);

        return back();
    }

    /** Remove from, or restore to, the sent list for the ticked emails. Same rules as for one. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:delete,restore'],
            'ids' => ['required', 'array', 'max:'.InboxController::MAX_BULK],
            'ids.*' => ['integer'],
        ]);
        $deleting = $data['action'] === 'delete';

        $messages = EmailMessage::query()->where('sent_by', $request->user()->id)->whereKey($data['ids'])
            ->when($deleting, fn ($q) => $q->whereNull('trashed_at')->where('status', '!=', EmailMessageStatus::Queued), fn ($q) => $q->whereNotNull('trashed_at'))
            ->get();

        foreach ($messages as $message) {
            $message->forceFill(['trashed_at' => $deleting ? now() : null])->save();
            activity('email')->causedBy($request->user())->withProperties(['message' => $message->uuid])
                ->log($deleting ? 'Removed an email from the sent list' : 'Restored an email to the sent list');
        }

        $done = $messages->count();
        $summary = $deleting
            ? trans_choice('{0} No email removed.|{1} 1 email removed from your sent list.|[2,*] :count emails removed from your sent list.', $done)
            : trans_choice('{0} No email restored.|{1} 1 email restored to your sent list.|[2,*] :count emails restored to your sent list.', $done);

        $this->toast(['type' => $done > 0 ? 'success' : 'error', 'message' => $summary]);

        return back();
    }

    /** REQ §19.3: Laravel → Roundcube single sign-on through a one-time cPanel webmail session. */
    public function webmail(Request $request, EmailAccount $account, CpanelClient $cpanel, EmailSettings $settings): HttpResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->emailAccounts()->whereKey($account->id)->exists(), 403, __('This mailbox is not assigned to you.'));

        if (! $account->isActive() || ! $account->on_server) {
            $this->toast(['type' => 'error', 'message' => __('This mailbox is suspended or not on the mail server yet.')]);

            return back();
        }

        try {
            $session = $cpanel->webmailSession($account->local_part, $account->domain, $request->ip());
        } catch (CpanelException $e) {
            report($e);
            $this->toast(['type' => 'error', 'message' => __('Webmail could not be opened: :error', ['error' => $e->getMessage()])]);

            return back();
        }

        activity('email')->causedBy($user)->performedOn($account)->withProperties(['email' => $account->email, 'ip' => $request->ip()])->log('Signed in to webmail');

        return response()->view('email.webmail', [
            'email' => $account->email,
            'action' => $settings->webmailUrl().$session['token'].'/login/',
            'session' => $session['session'],
            'goto' => self::ROUNDCUBE_PATH,
        ])->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }
}
