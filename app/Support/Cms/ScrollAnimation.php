<?php

namespace App\Support\Cms;

use App\Models\TickerMessage;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Scroll animation settings: a global switch, defaults, a per-section
 * override (keyed by CMS section type) and the news ticker options. Stored
 * as one JSON setting; the ticker messages live in `ticker_messages`.
 * What the browser needs is cached and rebuilt on every save.
 */
class ScrollAnimation
{
    private const KEY = 'scroll_animation.config';

    private const CACHE = 'scroll_animation.frontend';

    public const TYPES = ['slide', 'reveal', 'marquee', 'letters'];

    public const DIRECTIONS = ['alternate', 'left_to_right', 'right_to_left'];

    public const ELEMENTS = ['eyebrow', 'heading', 'description', 'body'];

    public const LIMITS = [
        'speed' => [0.5, 2.0],
        'delay' => [0, 1500],
        'distance' => [8, 200],
    ];

    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * The section types that can be animated, with the text blocks each one
     * has and whether it is on out of the box. Only suitable places start
     * enabled: the rest are one click away in the dashboard.
     *
     * @return array<string, array{label: string, elements: list<string>, on: bool}>
     */
    public static function sections(): array
    {
        $text = ['eyebrow', 'heading', 'description'];

        return [
            'hero' => ['label' => 'Homepage banner', 'elements' => $text, 'on' => true],
            'hero_cover' => ['label' => 'Cover banner', 'elements' => $text, 'on' => true],
            'pathways' => ['label' => 'Immigration services', 'elements' => [...$text, 'body'], 'on' => true],
            'stats' => ['label' => 'Statistics and counters', 'elements' => ['body'], 'on' => false],
            'about' => ['label' => 'About us', 'elements' => $text, 'on' => true],
            'features' => ['label' => 'Why choose us', 'elements' => [...$text, 'body'], 'on' => true],
            'countries' => ['label' => 'Countries and destinations', 'elements' => [...$text, 'body'], 'on' => true],
            'country_slider' => ['label' => 'Country slider', 'elements' => $text, 'on' => false],
            'testimonials' => ['label' => 'Testimonials', 'elements' => [...$text, 'body'], 'on' => true],
            'steps' => ['label' => 'How it works (steps)', 'elements' => ['body'], 'on' => true],
            'story' => ['label' => 'Our story', 'elements' => $text, 'on' => true],
            'mission' => ['label' => 'Mission and values', 'elements' => [...$text, 'body'], 'on' => true],
            'cta' => ['label' => 'Call to action', 'elements' => ['heading', 'description'], 'on' => true],
            'courses' => ['label' => 'Courses', 'elements' => $text, 'on' => false],
            'universities' => ['label' => 'Universities', 'elements' => $text, 'on' => false],
            'blog' => ['label' => 'Blog and journal', 'elements' => $text, 'on' => false],
            'faq' => ['label' => 'FAQ', 'elements' => $text, 'on' => false],
            'partner' => ['label' => 'Partner invitation', 'elements' => $text, 'on' => false],
            'image_text' => ['label' => 'Image and text', 'elements' => $text, 'on' => false],
            'gallery' => ['label' => 'Gallery', 'elements' => $text, 'on' => false],
            'success_stories' => ['label' => 'Success stories showcase', 'elements' => $text, 'on' => true],
            'logos' => ['label' => 'Partner logos', 'elements' => $text, 'on' => false],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $sections = [];

        foreach (self::sections() as $key => $meta) {
            $sections[$key] = [
                'enabled' => $meta['on'],
                'type' => null,
                'direction' => null,
                'speed' => null,
                'delay' => null,
                'distance' => null,
                'elements' => array_fill_keys($meta['elements'], true),
            ];
        }

        return [
            'enabled' => true,
            'type' => 'slide',
            'direction' => 'alternate',
            'speed' => 1.0,
            'delay' => 0,
            'distance' => 48,
            'sections' => $sections,
            'ticker' => [
                'enabled' => false,
                'position' => 'top',
                'direction' => 'right_to_left',
                'speed' => 60,
                'pause_on_hover' => true,
                'label' => 'Latest',
            ],
        ];
    }

    /**
     * Saved settings over the defaults, cleaned to known keys and ranges.
     *
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return $this->clean((array) $this->settings->get(self::KEY, []));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function clean(array $input): array
    {
        $base = self::defaults();
        $out = [
            'enabled' => (bool) ($input['enabled'] ?? $base['enabled']),
            'type' => $this->pick($input['type'] ?? null, self::TYPES) ?? $base['type'],
            'direction' => $this->pick($input['direction'] ?? null, self::DIRECTIONS) ?? $base['direction'],
            'speed' => $this->number($input['speed'] ?? null, 'speed') ?? $base['speed'],
            'delay' => (int) ($this->number($input['delay'] ?? null, 'delay') ?? $base['delay']),
            'distance' => (int) ($this->number($input['distance'] ?? null, 'distance') ?? $base['distance']),
            'sections' => [],
        ];

        foreach (self::sections() as $key => $meta) {
            $given = (array) ($input['sections'][$key] ?? []);
            $default = $base['sections'][$key];
            $elements = [];

            foreach ($meta['elements'] as $element) {
                $elements[$element] = (bool) ($given['elements'][$element] ?? true);
            }

            $out['sections'][$key] = [
                'enabled' => (bool) ($given['enabled'] ?? $default['enabled']),
                'type' => $this->pick($given['type'] ?? null, self::TYPES),
                'direction' => $this->pick($given['direction'] ?? null, self::DIRECTIONS),
                'speed' => $this->number($given['speed'] ?? null, 'speed'),
                'delay' => ($d = $this->number($given['delay'] ?? null, 'delay')) === null ? null : (int) $d,
                'distance' => ($d = $this->number($given['distance'] ?? null, 'distance')) === null ? null : (int) $d,
                'elements' => $elements,
            ];
        }

        $ticker = (array) ($input['ticker'] ?? []);
        $out['ticker'] = [
            'enabled' => (bool) ($ticker['enabled'] ?? $base['ticker']['enabled']),
            'position' => $this->pick($ticker['position'] ?? null, ['top', 'bottom']) ?? 'top',
            'direction' => $this->pick($ticker['direction'] ?? null, ['left_to_right', 'right_to_left']) ?? 'right_to_left',
            'speed' => max(20, min(200, (int) ($ticker['speed'] ?? 60))),
            'pause_on_hover' => (bool) ($ticker['pause_on_hover'] ?? true),
            'label' => mb_substr(trim((string) ($ticker['label'] ?? $base['ticker']['label'])), 0, 30),
        ];

        return $out;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function save(array $input): void
    {
        $this->settings->set(self::KEY, $this->clean($input), public: false);
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE);
    }

    /**
     * Ticker messages for the dashboard, in order.
     *
     * @return list<array{id: int, text: string, url: string, is_active: bool}>
     */
    public function messages(): array
    {
        return array_values(TickerMessage::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (TickerMessage $m) => [
            'id' => $m->id,
            'text' => $m->text,
            'url' => $m->url ?? '',
            'is_active' => $m->is_active,
        ])->all());
    }

    /**
     * What the public website receives: the settings plus the active ticker
     * messages. The ticker is left out entirely while it is off or empty.
     *
     * @return array<string, mixed>
     */
    public function forFrontend(): array
    {
        $cached = Cache::get(self::CACHE);

        if (is_array($cached)) {
            return $cached;
        }

        $config = $this->config();

        // Between a deploy and its migration the ticker table can be missing:
        // serve the animations without a ticker (and don't cache that) rather
        // than break every page.
        if (! Schema::hasTable('ticker_messages')) {
            $config['ticker']['messages'] = [];
            $config['ticker']['enabled'] = false;

            return $config;
        }

        $messages = TickerMessage::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['text', 'url'])
            ->map(fn (TickerMessage $m) => ['text' => $m->text, 'url' => $m->url])->all();

        $config['ticker']['messages'] = $messages;
        $config['ticker']['enabled'] = $config['ticker']['enabled'] && $messages !== [];
        Cache::forever(self::CACHE, $config);

        return $config;
    }

    /**
     * @param  list<string>  $allowed
     */
    private function pick(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    private function number(mixed $value, string $limit): float|int|null
    {
        if (! is_numeric($value)) {
            return null;
        }

        [$min, $max] = self::LIMITS[$limit];

        return max($min, min($max, $value + 0));
    }
}
