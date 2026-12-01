<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * An email still being written in the dashboard. Private to the person writing it.
 *
 * @property int $id
 * @property int $user_id
 * @property array<string, mixed> $data
 * @property list<array{name: string, path: string, mime: string, size: int}>|null $attachments
 * @property CarbonInterface $updated_at
 */
class EmailDraft extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'array', 'attachments' => 'array'];
    }
}
