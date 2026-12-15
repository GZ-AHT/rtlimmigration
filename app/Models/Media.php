<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * An uploaded website file (REQ §21, §23.4): a raster image (no SVG), a video
 * or a PDF. Kept on the public disk so pages can show or link it directly
 * through clean `/media/{slug}` URLs.
 *
 * @property int $id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string|null $slug
 * @property string $mime_type
 * @property int $size
 * @property int|null $width
 * @property int|null $height
 * @property string|null $alt
 * @property int|null $uploaded_by
 */
#[Fillable(['disk', 'path', 'original_name', 'slug', 'mime_type', 'size', 'width', 'height', 'alt', 'uploaded_by'])]
class Media extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $m): void {
            if (blank($m->slug)) {
                $m->slug = self::makeUniqueSlug($m->original_name, $m->path);
            }
        });

        static::deleted(fn (self $m) => Storage::disk($m->disk)->delete($m->path));
    }

    protected function casts(): array
    {
        return ['size' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    public function url(): string
    {
        if (filled($this->slug)) {
            return route('media.show', ['slug' => $this->slug]);
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    public static function makeUniqueSlug(string $originalName, string $path, ?int $ignoreId = null): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($ext === '') {
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        }

        $stem = pathinfo($originalName, PATHINFO_FILENAME);
        $base = Str::limit(Str::slug($stem) ?: 'file', 140, '');
        $suffix = $ext !== '' ? '.'.$ext : '';
        $candidate = $base.$suffix;
        $counter = 2;

        while (self::query()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $candidate = $base.'-'.$counter.$suffix;
            $counter++;
        }

        return $candidate;
    }

    public function isVideo(): bool
    {
        return str_starts_with($this->mime_type, 'video/');
    }

    public function kind(): string
    {
        return match (true) {
            $this->isVideo() => 'video',
            $this->mime_type === 'application/pdf' => 'document',
            default => 'image',
        };
    }

    /** @return array{id: int, url: string, alt: string|null, width: int|null, height: int|null, name: string, size: int, kind: string, mime: string} */
    public function present(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind(),
            'mime' => $this->mime_type,
            'url' => $this->url(),
            'alt' => $this->alt,
            'width' => $this->width,
            'height' => $this->height,
            'name' => $this->original_name,
            'size' => $this->size,
        ];
    }
}
