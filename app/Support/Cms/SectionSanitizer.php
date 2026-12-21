<?php

namespace App\Support\Cms;

use App\Models\Media;
use App\Support\Content\RichText;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cleans a page's sections against SectionTypes before they are stored:
 * unknown types and fields are dropped, text is length-limited and plain,
 * rich text is sanitised, links must be safe, images must exist.
 */
class SectionSanitizer
{
    public const MAX_SECTIONS = 40;

    /** @var array<int, string> media id => 'image' or 'video' */
    private array $knownMedia = [];

    /**
     * @param  array<int, mixed>  $sections
     * @return list<array{id: string, type: string, enabled: bool, data: array<string, mixed>, settings: array<string, mixed>}>
     */
    public function clean(array $sections): array
    {
        if (count($sections) > self::MAX_SECTIONS) {
            throw ValidationException::withMessages(['sections' => __('A page can have at most :max sections.', ['max' => self::MAX_SECTIONS])]);
        }

        $this->knownMedia = Media::query()->whereKey(SectionTypes::mediaIds($sections))->pluck('mime_type', 'id')
            ->map(fn (string $mime) => strstr($mime, '/', true) ?: $mime)->all();
        $clean = [];

        foreach (array_values($sections) as $section) {
            if (! is_array($section) || ! is_string($section['type'] ?? null) || SectionTypes::get($section['type']) === null) {
                continue;
            }

            $type = $section['type'];
            $id = is_string($section['id'] ?? null) && preg_match('/^[A-Za-z0-9-]{6,40}$/', $section['id']) ? $section['id'] : (string) Str::uuid();
            $settings = is_array($section['settings'] ?? null) ? $section['settings'] : [];

            $clean[] = [
                'id' => $id,
                'type' => $type,
                'enabled' => (bool) ($section['enabled'] ?? true),
                'data' => $this->fields(SectionTypes::get($type)['fields'], is_array($section['data'] ?? null) ? $section['data'] : []),
                'settings' => [
                    'background' => array_key_exists((string) ($settings['background'] ?? ''), SectionTypes::BACKGROUNDS) ? (string) $settings['background'] : 'white',
                    'spacing' => array_key_exists((string) ($settings['spacing'] ?? ''), SectionTypes::SPACING) ? (string) $settings['spacing'] : 'default',
                    'anchor' => Str::limit(Str::slug((string) ($settings['anchor'] ?? '')), 40, ''),
                    'hide_on_mobile' => (bool) ($settings['hide_on_mobile'] ?? false),
                    ...$this->appearance($settings),
                ],
            ];
        }

        return $clean;
    }

    /**
     * The custom colour, width, background image, overlay and custom spacing, kept only when a valid one is chosen.
     *
     * @param  array<mixed>  $settings
     * @return array{color?: string, width?: string, bg_image?: int, overlay_color?: string, overlay_opacity?: int, padding_top?: int, padding_bottom?: int, margin_top?: int, margin_bottom?: int}
     */
    private function appearance(array $settings): array
    {
        $color = (string) ($settings['color'] ?? '');
        $width = (string) ($settings['width'] ?? '');
        $bgImage = $settings['bg_image'] ?? null;
        $overlayColor = (string) ($settings['overlay_color'] ?? '');
        $overlayOpacity = $settings['overlay_opacity'] ?? null;

        $hasBgImage = is_numeric($bgImage) && ($this->knownMedia[(int) $bgImage] ?? null) === 'image';
        $hasOverlayColor = (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $overlayColor);
        $opacity = is_numeric($overlayOpacity) ? max(0, min(100, (int) $overlayOpacity)) : null;

        $offsets = [];
        foreach (['padding_top', 'padding_bottom', 'margin_top', 'margin_bottom'] as $key) {
            $value = $settings[$key] ?? null;
            if (is_numeric($value)) {
                $offsets[$key] = max(0, min(400, (int) $value));
            }
        }

        return [
            ...(preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? ['color' => strtolower($color)] : []),
            ...($width !== '' && array_key_exists($width, SectionTypes::WIDTHS) ? ['width' => $width] : []),
            ...($hasBgImage ? ['bg_image' => (int) $bgImage] : []),
            ...($hasOverlayColor ? ['overlay_color' => strtolower($overlayColor)] : []),
            ...($opacity !== null && ($hasBgImage || $hasOverlayColor) ? ['overlay_opacity' => $opacity] : []),
            ...$offsets,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function fields(array $fields, array $data): array
    {
        $out = [];

        foreach ($fields as $key => $field) {
            $value = $data[$key] ?? null;

            $out[$key] = match ($field['type']) {
                'text', 'textarea' => ($field['sanitize'] ?? null) === 'map_embed'
                    ? $this->mapEmbed((string) (is_scalar($value) ? $value : ''), (int) ($field['max'] ?? 1500))
                    : Str::limit(trim(strip_tags((string) (is_scalar($value) ? $value : ''))), (int) ($field['max'] ?? 255), ''),
                'color' => is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : '',
                'richtext' => RichText::clean(is_string($value) ? $value : ''),
                'toggle' => (bool) ($value ?? $field['default'] ?? false),
                'number' => max((int) ($field['min'] ?? 0), min((int) ($field['max'] ?? 1000), (int) (is_numeric($value) ? $value : ($field['default'] ?? 0)))),
                'select' => is_string($value) && array_key_exists($value, $field['options']) ? $value : (string) ($field['default'] ?? array_key_first($field['options'])),
                // An image field only takes an image, a video field only a video.
                'image', 'video' => is_numeric($value) && ($this->knownMedia[(int) $value] ?? null) === $field['type'] ? (int) $value : null,
                'link' => $this->link(is_array($value) ? $value : (is_string($value) ? ['label' => $value, 'url' => ''] : [])),
                'repeater' => array_values(array_map(
                    fn (array $item) => $this->fields($field['fields'], $item),
                    array_slice(array_filter(is_array($value) ? $value : [], 'is_array'), 0, (int) ($field['max'] ?? 12)),
                )),
                default => null,
            };
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array{label: string, url: string}
     */
    private function link(array $value): array
    {
        $url = trim((string) ($value['url'] ?? ''));

        return [
            'label' => Str::limit(trim(strip_tags((string) ($value['label'] ?? ''))), 60, ''),
            'url' => self::safeUrl($url) ? Str::limit($url, 255, '') : '',
        ];
    }

    /** Extract and validate a Google Maps or OpenStreetMap embed URL from an iframe snippet or direct URL. */
    private function mapEmbed(string $raw, int $max): string
    {
        $value = trim($raw);

        if ($value === '') {
            return '';
        }

        if (preg_match('/<iframe\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $value, $matches) === 1) {
            $value = html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $parts = parse_url($value);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowedHosts = ['www.google.com', 'google.com', 'maps.google.com', 'www.openstreetmap.org', 'openstreetmap.org'];

        if ($scheme !== 'https' || ! in_array($host, $allowedHosts, true)) {
            return '';
        }

        return Str::limit($value, $max, '');
    }

    /** Site-relative paths, #anchors, http(s), mailto and tel only: never javascript: or data:. */
    public static function safeUrl(string $url): bool
    {
        if ($url === '') {
            return true;
        }

        return (bool) preg_match('~^(/(?!/)|#|https?://|mailto:|tel:)~i', $url) && ! preg_match('/[\s<>"\']/', $url);
    }
}
