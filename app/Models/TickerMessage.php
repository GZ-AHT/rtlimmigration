<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One message in the website news ticker (Website CMS → Scroll animation).
 *
 * @property int $id
 * @property string $text
 * @property string|null $url
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['text', 'url', 'is_active', 'sort_order'])]
class TickerMessage extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
