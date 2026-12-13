<?php

use App\Models\Page;
use App\Support\Cms\SectionTypes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * A video section directly under the homepage banner and its search box.
 * It stays hidden until a YouTube link or a video file is added to it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('system_key', 'home')->first();

        if ($page === null || collect($page->sections)->contains('type', 'video_player')) {
            return;
        }

        $sections = array_values($page->sections);
        $banners = array_keys(array_filter($sections, fn (array $s) => in_array($s['type'], ['hero', 'hero_cover'], true)));

        array_splice($sections, $banners === [] ? 0 : max($banners) + 1, 0, [[
            'id' => (string) Str::uuid(),
            'type' => 'video_player',
            'enabled' => true,
            'data' => SectionTypes::defaults('video_player'),
            'settings' => ['background' => 'white', 'spacing' => 'default', 'anchor' => '', 'hide_on_mobile' => false],
        ]]);

        $page->forceFill(['sections' => $sections])->save();
    }

    public function down(): void {}
};
