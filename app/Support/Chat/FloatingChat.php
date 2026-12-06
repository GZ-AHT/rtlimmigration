<?php

namespace App\Support\Chat;

use App\Enums\Area;
use App\Enums\ChatKind;
use App\Enums\ModerationStatus;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

/**
 * The floating chat button and panel shown in the student, counselor and
 * admin dashboards. It adds no messaging of its own: it reads and writes the
 * same conversations, messages and read marks as the Live Chat pages, so a
 * message read in one place is read in the other.
 *
 * An admin switches it on or off for everyone at Live Chat → Chat widget
 * (settings group "chat_widget"). It is on until switched off.
 */
class FloatingChat
{
    public function __construct(private SettingsRepository $settings) {}

    public function enabled(): bool
    {
        return (bool) $this->settings->get('chat_widget.enabled', true);
    }

    public const DEFAULT_POSITION = ['side' => 'right', 'x' => 12, 'y' => 36];

    public const MAX_X = 200;

    public const MAX_Y = 300;

    /**
     * Where the button sits: which side of the screen and how far (px) from
     * that edge and from the bottom. Admin-set; the panel follows the button.
     *
     * @return array{side: 'left'|'right', x: int, y: int}
     */
    public function position(): array
    {
        $side = $this->settings->get('chat_widget.side', self::DEFAULT_POSITION['side']);

        return [
            'side' => $side === 'left' ? 'left' : 'right',
            'x' => max(0, min(self::MAX_X, (int) $this->settings->get('chat_widget.x', self::DEFAULT_POSITION['x']))),
            'y' => max(0, min(self::MAX_Y, (int) $this->settings->get('chat_widget.y', self::DEFAULT_POSITION['y']))),
        ];
    }

    /** @param  array{side: string, x: int, y: int}  $position */
    public function save(bool $enabled, array $position): void
    {
        $this->settings->set('chat_widget.enabled', $enabled, public: false);
        $this->settings->set('chat_widget.side', $position['side'] === 'left' ? 'left' : 'right', public: false);
        $this->settings->set('chat_widget.x', $position['x'], public: false);
        $this->settings->set('chat_widget.y', $position['y'], public: false);
    }

    /**
     * What the browser needs to show the widget, or null when this user does
     * not get it: switched off, an area without chat, or no chat access.
     *
     * @return array{mode: 'staff'|'student', unread: int, position: array{side: 'left'|'right', x: int, y: int}, urls: array{summary: string, thread: string, messages: string, send: string, open: string}}|null
     */
    public function for(User $user, ?Area $area): ?array
    {
        if ($area === null || ! $this->enabled()) {
            return null;
        }

        if ($area === Area::Portal) {
            if ($user->student === null || ! Route::has('portal.chat.widget')) {
                return null;
            }

            return [
                'mode' => 'student',
                'unread' => $this->unread($user, student: true),
                'position' => $this->position(),
                'urls' => [
                    'summary' => route('portal.chat.widget', ['summary' => 1], absolute: false),
                    'thread' => route('portal.chat.widget', absolute: false),
                    'messages' => route('portal.chat.messages.index', absolute: false),
                    'send' => route('portal.chat.messages.store', absolute: false),
                    'open' => route('portal.chat', absolute: false),
                ],
            ];
        }

        if (! in_array($area, [Area::Admin, Area::Counselor], true) || ! $user->can('chat.access') || ! Route::has("{$area->value}.chat.widget")) {
            return null;
        }

        return [
            'mode' => 'staff',
            'unread' => $this->unread($user, student: false),
            'position' => $this->position(),
            'urls' => [
                'summary' => route("{$area->value}.chat.widget", absolute: false),
                'thread' => '',
                'messages' => '',
                'send' => '',
                'open' => route("{$area->value}.chat.portal", absolute: false),
            ],
        ];
    }

    /**
     * Unread messages for the badge, counted exactly like the unread numbers
     * on the Live Chat pages: held messages never count, and a message is
     * read once the user's read mark (chat_reads) has passed it.
     */
    public function unread(User $user, bool $student): int
    {
        $conversations = ChatConversation::query()->whereIn('kind', $this->nativeKinds());

        if ($student) {
            $conversations->where('kind', ChatKind::Portal)->whereHas('student', fn (Builder $s) => $s->where('user_id', $user->id));
        } else {
            $conversations->visibleTo($user);
        }

        return ChatMessage::query()
            ->whereIn('chat_conversation_id', $conversations->select('chat_conversations.id'))
            ->whereIn('sender_type', $student ? [ChatMessage::STAFF] : ChatMessage::MODERATED_SENDERS)
            ->whereNotIn('moderation_status', ModerationStatus::heldValues())
            ->whereRaw('chat_messages.id > coalesce((select last_read_message_id from chat_reads where chat_reads.chat_conversation_id = chat_messages.chat_conversation_id and chat_reads.user_id = ?), 0)', [$user->id])
            ->count();
    }

    /** @return list<string> */
    private function nativeKinds(): array
    {
        return array_values(array_map(fn (ChatKind $k) => $k->value, array_filter(ChatKind::cases(), fn (ChatKind $k) => $k->isNative())));
    }
}
