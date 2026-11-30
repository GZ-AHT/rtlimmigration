<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A staff member's signature, added under mail they send from this system
 * (REQ §3 "Email Signature"). Roundcube keeps its own signatures.
 *
 * @property int $id
 * @property int $user_id
 * @property string $body Plain text, or the finished HTML for "rich" and "template".
 * @property string $format "text", "rich" or "template"
 * @property array{template: string, fields: array<string, mixed>}|null $design
 */
#[Fillable(['user_id', 'body', 'format', 'design'])]
class EmailSignature extends Model
{
    protected $attributes = ['format' => 'text'];

    protected function casts(): array
    {
        return ['design' => 'array'];
    }

    /** The signature as it goes under an email. Plain text is escaped. */
    public function html(): string
    {
        return $this->format === 'text' ? nl2br(e(str_replace("\r\n", "\n", trim($this->body))), false) : $this->body;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
