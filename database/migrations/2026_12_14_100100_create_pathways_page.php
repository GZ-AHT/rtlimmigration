<?php

use App\Enums\PublishStatus;
use App\Models\Page;
use App\Support\Cms\SectionTypes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * The Pathways page, where the homepage finder sends people. Its banner reuses
 * the photo of the homepage banner until someone picks another.
 */
return new class extends Migration
{
    public function up(): void
    {
        $home = Page::query()->where('system_key', 'home')->first();

        // Fresh installs get the page from WebsiteContentSeeder; this is for sites that already run.
        if ($home === null || Page::withTrashed()->where('slug', 'pathways')->exists()) {
            return;
        }

        $image = null;

        foreach ($home->sections as $section) {
            if (in_array($section['type'], ['hero_cover', 'hero'], true) && ! empty($section['data']['image'])) {
                $image = (int) $section['data']['image'];

                break;
            }
        }

        Page::create([
            'title' => 'Pathways',
            'slug' => 'pathways',
            'status' => PublishStatus::Published,
            'visibility' => 'public',
            'published_at' => now(),
            'sections' => [[
                'id' => (string) Str::uuid(),
                'type' => 'pathway_posts',
                'enabled' => true,
                'data' => array_replace(SectionTypes::defaults('pathway_posts'), [
                    'eyebrow' => 'FIND YOUR PATHWAY',
                    'title' => 'Pathways',
                    'description' => 'Study, schooling, visitor and skilled migration routes explained, so you can choose your next step with confidence.',
                    'image' => $image,
                    'overlay_opacity' => 55,
                    'empty_text' => 'No pathway articles match yet. Try another category or destination.',
                ]),
                'settings' => ['background' => 'white', 'spacing' => 'none', 'anchor' => '', 'hide_on_mobile' => false],
            ]],
        ]);
    }

    public function down(): void {}
};
