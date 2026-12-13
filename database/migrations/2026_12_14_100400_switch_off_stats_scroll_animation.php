<?php

use App\Support\Cms\ScrollAnimation;
use App\Support\Settings\SettingsRepository;
use Illuminate\Database\Migrations\Migration;

/**
 * The homepage figure cards no longer slide in from the left and right (they
 * still count up). Off by default now; this also switches it off where the
 * settings were already saved. It can be turned on again in Website CMS →
 * Scroll animation.
 */
return new class extends Migration
{
    public function up(): void
    {
        $settings = app(SettingsRepository::class);
        $saved = (array) $settings->get('scroll_animation.config', []);

        if (isset($saved['sections']['stats'])) {
            $saved['sections']['stats']['enabled'] = false;
            $settings->set('scroll_animation.config', $saved, public: false);
        }

        app(ScrollAnimation::class)->flush();
    }

    public function down(): void {}
};
