<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A pathway article: what a visa route involves, who it suits and how to
 * start. Listed on the Pathways page, where the homepage finder sends people.
 * Not a blog post: it has no author, comments or tags.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $category
 * @property int|null $country_id
 * @property string|null $level
 * @property string|null $summary
 * @property string|null $content
 * @property int|null $image_id
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $sort_order
 * @property-read Media|null $image
 * @property-read Country|null $country
 */
#[Fillable(['title', 'slug', 'category', 'country_id', 'level', 'summary', 'content', 'image_id', 'is_active', 'is_featured', 'sort_order'])]
class PathwayPost extends Model
{
    use HasSeo;

    /** The four finder tabs: slug => label. */
    public const CATEGORIES = [
        'student-visa' => 'Student visa',
        'schooling-visa' => 'Schooling visa',
        'visitor-visa' => 'Visitor visa',
        'skilled-migration' => 'Skilled migration',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_featured' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /** @return BelongsTo<Media, $this> */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
