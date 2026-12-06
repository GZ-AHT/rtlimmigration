<?php

namespace App\Http\Controllers\Chat;

use App\Actions\Chat\PortalMessaging;
use App\Enums\ChatKind;
use App\Enums\ModerationStatus;
use App\Http\Controllers\Concerns\ResolvesAreaRoutes;
use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatMessageAttachment;
use App\Support\Chat\FloatingChat;
use App\Support\Presenters\ChatPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * JSON for the floating chat panel in the admin and counselor dashboards.
 * Same conversations, same visibility rules and the same read marks as the
 * Live Chat pages; sending and polling use the existing message routes.
 */
class ChatWidgetController extends Controller
{
    use ResolvesAreaRoutes;

    public function summary(Request $request, FloatingChat $widget): JsonResponse
    {
        abort_unless($widget->enabled(), 404);
        $user = $request->user();

        $conversations = ChatConversation::query()
            ->visibleTo($user)
            ->whereIn('kind', [ChatKind::Portal, ChatKind::Guest])
            ->whereNotNull('last_message_id')
            ->withUnreadFor($user, ChatMessage::MODERATED_SENDERS)
            ->addSelect([
                // The latest message the viewer may read: held ones are never previewed.
                'preview_body' => ChatMessage::query()->select('body')->whereColumn('chat_messages.chat_conversation_id', 'chat_conversations.id')
                    ->whereNotNull('body')->whereNotIn('moderation_status', ModerationStatus::heldValues())->orderByDesc('id')->limit(1),
                'preview_sender' => ChatMessage::query()->select('sender_type')->whereColumn('chat_messages.chat_conversation_id', 'chat_conversations.id')
                    ->whereNotNull('body')->whereNotIn('moderation_status', ModerationStatus::heldValues())->orderByDesc('id')->limit(1),
            ])
            ->with(['student.user:id,name'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        return response()->json([
            'unread' => $widget->unread($user, student: false),
            'conversations' => $conversations->map(fn (ChatConversation $c) => [
                'id' => $c->id,
                'name' => $c->student?->user->name ?? $c->visitorLabel(),
                'kind' => $c->kind->value,
                'kind_label' => $c->kind->label(),
                'preview' => $c->getAttribute('preview_body') ? (string) str((string) $c->getAttribute('preview_body'))->squish()->limit(70) : null,
                'mine' => $c->getAttribute('preview_sender') === ChatMessage::STAFF,
                'last_message_at' => $c->last_message_at?->toIso8601String(),
                'unread_count' => (int) $c->getAttribute('unread_count'),
                'urls' => [
                    'thread' => $this->areaRoute($request, 'chat.widget.thread', $c),
                    'messages' => $this->areaRoute($request, 'chat.messages.index', $c),
                    'send' => $this->areaRoute($request, 'chat.messages.store', $c),
                    'typing' => $this->areaRoute($request, 'chat.typing', $c),
                    'open' => $this->areaRoute($request, 'chat.show', $c),
                ],
            ])->values(),
        ]);
    }

    /** Opens one conversation in the panel: its latest messages, marked read like the full page does. */
    public function thread(Request $request, ChatConversation $conversation, FloatingChat $widget, PortalMessaging $messaging): JsonResponse
    {
        abort_unless($widget->enabled() && $conversation->isNative(), 404);
        $conversation->loadMissing('student.user:id,name');
        Gate::authorize('view', $conversation);

        $user = $request->user();
        $messages = $messaging->messages($conversation);
        $messaging->markRead($conversation, $user);
        $viewer = ChatPresenter::viewer(ChatMessage::STAFF, $user->can('chat.moderate'), $conversation->visitor_name);

        return response()->json([
            'thread' => [
                'messages' => $messages->map(fn (ChatMessage $m) => ChatPresenter::message($m, fn (ChatMessageAttachment $a) => $this->areaRoute($request, 'chat.attachments.show', $a), $viewer))->values()->all(),
                'cursor' => (int) $conversation->last_seq,
                'has_more' => $messages->count() === PortalMessaging::PAGE,
            ],
            'composer' => ChatPresenter::composer(),
            'can_reply' => $user->can('reply', $conversation),
            'name' => $conversation->student?->user->name ?? $conversation->visitorLabel(),
        ]);
    }
}
